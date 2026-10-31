<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Admin\Slider\StoreSliderRequest;
use App\Http\Requests\Admin\Slider\UpdateSliderRequest;
use App\Models\Slider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SliderController extends ApiController
{
    use SerializesAdminData;

    private const int IMAGE_QUALITY = 85;

    public function index(): JsonResponse
    {
        $sliders = Slider::query()
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return $this->ok($sliders->map(fn (Slider $slider): array => $this->sliderData($slider))->values()->all());
    }

    public function store(StoreSliderRequest $request): JsonResponse
    {
        $banner = $this->storeBanner($request->file('image'));
        $mobile = null;

        try {
            $mobile = $this->storeMobile($request->file('image_mobile'));

            $slider = Slider::query()->create([
                'image_path' => $banner,
                'mobile_path' => $mobile,
                'link' => $request->input('link'),
                'status' => $request->input('status'),
                'position' => $request->integer('position'),
            ]);
        } catch (\Throwable $exception) {
            $this->deleteFiles($banner);
            $this->deleteFiles($mobile);

            throw $exception;
        }

        return $this->ok($this->sliderData($slider), ['created' => true]);
    }

    public function update(UpdateSliderRequest $request, Slider $slider): JsonResponse
    {
        $attributes = [
            'link' => $request->input('link'),
            'status' => $request->input('status'),
            'position' => $request->integer('position'),
        ];

        $oldBanner = $slider->image_path;
        $oldMobile = $slider->mobile_path;
        $newBanner = null;
        $newMobile = null;

        try {
            if ($request->hasFile('image')) {
                $newBanner = $this->storeBanner($request->file('image'));
                $attributes['image_path'] = $newBanner;
            }

            if ($request->hasFile('image_mobile')) {
                $newMobile = $this->storeMobile($request->file('image_mobile'));
                $attributes['mobile_path'] = $newMobile;
            }
        } catch (\Throwable $exception) {
            $this->deleteFiles($newBanner);
            $this->deleteFiles($newMobile);

            throw $exception;
        }

        $slider->update($attributes);

        if ($newBanner !== null) {
            $this->deleteFiles($oldBanner);
        }

        if ($newMobile !== null) {
            $this->deleteFiles($oldMobile);
        }

        return $this->ok($this->sliderData($slider->refresh()));
    }

    public function updateDetails(Request $request, Slider $slider): JsonResponse
    {
        $data = $request->validate([
            'link' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'status' => ['sometimes', Rule::in([Slider::STATUS_ACTIVE, Slider::STATUS_INACTIVE])],
            'position' => ['sometimes', 'integer', 'min:0', 'max:999'],
        ]);

        $slider->update($data);

        return $this->ok($this->sliderData($slider->refresh()));
    }

    public function toggle(Slider $slider): JsonResponse
    {
        $slider->update([
            'status' => $slider->status === Slider::STATUS_ACTIVE ? Slider::STATUS_INACTIVE : Slider::STATUS_ACTIVE,
        ]);

        return $this->ok($this->sliderData($slider->refresh()));
    }

    public function destroy(Slider $slider): JsonResponse
    {
        $this->deleteFiles($slider->image_path);
        $this->deleteFiles($slider->mobile_path);

        $slider->delete();

        return $this->message(__('Slide deleted.'));
    }

    private function storeBanner(mixed $file): string
    {
        $name = Str::random(40);

        try {
            $upload = Image::fromUpload($file)->orient();

            $path = $upload->cover(Slider::BANNER_WIDTH, Slider::BANNER_HEIGHT)
                ->toWebp()
                ->quality(self::IMAGE_QUALITY)
                ->storePubliclyAs(Slider::IMAGE_DIRECTORY, "{$name}.webp", 'public');

            $upload->cover(Slider::THUMB_WIDTH, Slider::THUMB_HEIGHT)
                ->toWebp()
                ->quality(self::IMAGE_QUALITY)
                ->storePubliclyAs(Slider::IMAGE_DIRECTORY, "{$name}-thumb.webp", 'public');
        } catch (ImageException) {
            throw ValidationException::withMessages([
                'image' => __('That file could not be read as an image. Upload a JPG, PNG or WebP file.'),
            ]);
        }

        if ($path === false) {
            throw ValidationException::withMessages([
                'image' => __('The banner could not be saved. Check that the storage folder is writable.'),
            ]);
        }

        return $path;
    }

    private function storeMobile(mixed $file): string
    {
        $name = Str::random(40);

        try {
            $path = Image::fromUpload($file)->orient()
                ->cover(Slider::MOBILE_WIDTH, Slider::MOBILE_HEIGHT)
                ->toWebp()
                ->quality(self::IMAGE_QUALITY)
                ->storePubliclyAs(Slider::IMAGE_DIRECTORY, "{$name}-mobile.webp", 'public');
        } catch (ImageException) {
            throw ValidationException::withMessages([
                'image_mobile' => __('That file could not be read as an image. Upload a JPG, PNG or WebP file.'),
            ]);
        }

        if ($path === false) {
            throw ValidationException::withMessages([
                'image_mobile' => __('The mobile banner could not be saved. Check that the storage folder is writable.'),
            ]);
        }

        return $path;
    }

    private function deleteFiles(?string $path): void
    {
        if ($path === null) {
            return;
        }

        Storage::disk('public')->delete([
            $path,
            Slider::thumbPathFor($path),
        ]);
    }
}

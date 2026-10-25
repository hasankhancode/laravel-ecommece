<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Slider\StoreSliderRequest;
use App\Http\Requests\Admin\Slider\UpdateSliderRequest;
use App\Models\Slider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SliderController extends Controller
{
    /**
     * How many slides the list shows at a time.
     */
    private const int SLIDERS_PER_PAGE = 20;

    /**
     * WebP quality for a stored banner.
     */
    private const int IMAGE_QUALITY = 80;

    /**
     * The run, in the order the shop chose. Equal positions still list deterministically.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $sliders = Slider::query()
            ->when($search !== '', fn (Builder $query) => $query->where('link', 'like', "%{$search}%"))
            ->orderBy('position')
            ->orderBy('id')
            ->paginate(self::SLIDERS_PER_PAGE)
            ->withQueryString();

        return view('admin.sliders.index', [
            'sliders' => $sliders,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for a new slide.
     */
    public function create(): View
    {
        return view('admin.sliders.create', [
            'slider' => null,
            'action' => route('admin.sliders.store'),
            'method' => 'POST',
            'submitLabel' => __('Create slide'),
        ]);
    }

    /**
     * Store a new slide. Both banners are cropped and stored before the row is written,
     * so a row can never point at a file that was never made.
     */
    public function store(StoreSliderRequest $request): RedirectResponse
    {
        $imagePath = $this->storeBanner($request->file('image'));

        try {
            $mobilePath = $this->storeMobile($request->file('image_mobile'));
        } catch (\Throwable $exception) {
            $this->deleteBannerFiles($imagePath);

            throw $exception;
        }

        Slider::query()->create([
            'image_path' => $imagePath,
            'mobile_path' => $mobilePath,
            'link' => $request->input('link'),
            'status' => $request->input('status'),
            'position' => $this->resolvePosition($request->input('position')),
        ]);

        return redirect()
            ->route('admin.sliders.index')
            ->with('status', __('Slide created.'));
    }

    /**
     * Show the form for an existing slide.
     */
    public function edit(Slider $slider): View
    {
        return view('admin.sliders.edit', [
            'slider' => $slider,
            'action' => route('admin.sliders.update', $slider),
            'method' => 'PUT',
            'submitLabel' => __('Save slide'),
        ]);
    }

    /**
     * Update an existing slide. A new banner replaces the old one in place; without one
     * the slide keeps the image it has, and its place in the run stays put.
     */
    public function update(UpdateSliderRequest $request, Slider $slider): RedirectResponse
    {
        $attributes = [
            'link' => $request->input('link'),
            'status' => $request->input('status'),
            'position' => $this->resolvePosition($request->input('position')),
        ];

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
            $this->deleteBannerFiles($newBanner);
            $this->deleteMobileFile($newMobile);

            throw $exception;
        }

        $oldBanner = $slider->image_path;
        $oldMobile = $slider->mobile_path;

        $slider->update($attributes);

        if ($newBanner !== null) {
            $this->deleteBannerFiles($oldBanner);
        }

        if ($newMobile !== null) {
            $this->deleteMobileFile($oldMobile);
        }

        return redirect()
            ->route('admin.sliders.index')
            ->with('status', __('Slide updated.'));
    }

    /**
     * Flip a slide in or out of the run, from the list, without opening its form.
     */
    public function toggle(Slider $slider): RedirectResponse
    {
        $slider->update([
            'status' => $slider->isActive() ? Slider::STATUS_INACTIVE : Slider::STATUS_ACTIVE,
        ]);

        return back()->with('status', $slider->isActive()
            ? __('Slide is in the run.')
            : __('Slide is held back.'));
    }

    /**
     * Delete a slide. Its banners and the thumbnail beside the wide one go with it.
     */
    public function destroy(Slider $slider): RedirectResponse
    {
        $this->deleteBannerFiles($slider->image_path);
        $this->deleteMobileFile($slider->mobile_path);

        $slider->delete();

        return redirect()
            ->route('admin.sliders.index')
            ->with('status', __('Slide deleted.'));
    }

    /**
     * A blank position appends the slide to the end of the run.
     */
    private function resolvePosition(mixed $position): int
    {
        $value = filter_var($position, FILTER_VALIDATE_INT);

        return $value === false
            ? (int) Slider::query()->max('position') + 1
            : max($value, 0);
    }

    /**
     * Crop a desktop upload to the wide banner and write the list thumbnail beside it.
     */
    private function storeBanner(UploadedFile $file): string
    {
        $name = Str::random(40);

        try {
            $upload = Image::fromUpload($file)->orient();

            $path = $upload->cover(Slider::BANNER_WIDTH, Slider::BANNER_HEIGHT)
                ->toWebp()
                ->quality(self::IMAGE_QUALITY)
                ->storePubliclyAs(Slider::IMAGE_DIRECTORY, "{$name}.webp", 'public');

            $thumb = $upload->cover(Slider::THUMB_WIDTH, Slider::THUMB_HEIGHT)
                ->toWebp()
                ->quality(self::IMAGE_QUALITY)
                ->storePubliclyAs(Slider::IMAGE_DIRECTORY, "{$name}-thumb.webp", 'public');
        } catch (ImageException) {
            throw ValidationException::withMessages([
                'image' => __('That file could not be read as an image. Upload a JPG, PNG or WebP file.'),
            ]);
        }

        if ($path === false || $thumb === false) {
            if ($path !== false) {
                Storage::disk('public')->delete([$path, Slider::thumbPathFor($path)]);
            }

            if ($thumb !== false) {
                Storage::disk('public')->delete($thumb);
            }

            throw ValidationException::withMessages([
                'image' => __('The banner could not be saved. Check that the storage folder is writable.'),
            ]);
        }

        return $path;
    }

    /**
     * Crop a phone upload to the square banner. No thumbnail: only the desktop banner
     * is listed in the console.
     */
    private function storeMobile(UploadedFile $file): string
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

    /**
     * Remove a wide banner and the thumbnail written beside it.
     */
    private function deleteBannerFiles(?string $path): void
    {
        if ($path === null) {
            return;
        }

        Storage::disk('public')->delete([$path, Slider::thumbPathFor($path)]);
    }

    /**
     * Remove a phone banner.
     */
    private function deleteMobileFile(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }
}

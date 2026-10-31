<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Models\Slider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SliderController extends ApiController
{
    use SerializesAdminData;

    public function index(): JsonResponse
    {
        $sliders = Slider::query()
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return $this->ok($sliders->map(fn (Slider $slider): array => $this->sliderData($slider))->values()->all());
    }

    public function update(Request $request, Slider $slider): JsonResponse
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
        foreach ([$slider->image_path, $slider->mobile_path, Slider::thumbPathFor($slider->image_path)] as $path) {
            if (filled($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $slider->delete();

        return $this->message(__('Slide deleted.'));
    }
}

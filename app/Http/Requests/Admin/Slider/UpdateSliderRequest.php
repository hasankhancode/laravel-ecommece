<?php

namespace App\Http\Requests\Admin\Slider;

use App\Models\Slider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSliderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * A new banner is optional: leaving the field alone keeps the image the slide has.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                'dimensions:max_width=6000,max_height=6000',
            ],
            'image_mobile' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                'dimensions:max_width=6000,max_height=6000',
            ],
            'link' => ['nullable', 'string', 'max:2048'],
            'status' => ['required', Rule::in(Slider::statuses())],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.dimensions' => __('That image is larger than :width by :height pixels. Resize it before uploading.', [
                'width' => 6000,
                'height' => 6000,
            ]),
            'image_mobile.dimensions' => __('That image is larger than :width by :height pixels. Resize it before uploading.', [
                'width' => 6000,
                'height' => 6000,
            ]),
        ];
    }
}

<?php

namespace App\Http\Requests\Api\V1\Admin\Slider;

use App\Models\Admin;
use App\Models\Slider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSliderDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof Admin && $this->user()->hasPermission('sliders.update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'link' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'status' => ['sometimes', Rule::in([Slider::STATUS_ACTIVE, Slider::STATUS_INACTIVE])],
            'position' => ['sometimes', 'integer', 'min:0', 'max:999'],
        ];
    }
}

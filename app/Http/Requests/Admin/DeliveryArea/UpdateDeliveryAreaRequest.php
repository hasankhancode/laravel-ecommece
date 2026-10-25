<?php

namespace App\Http\Requests\Admin\DeliveryArea;

use App\Models\DeliveryArea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliveryAreaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * An empty sort order means the first of the run, not a missing value.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('sort_order')) {
            $this->merge(['sort_order' => 0]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('delivery_areas', 'name')->ignore($this->route('delivery_area')),
            ],
            'charge' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', Rule::in(DeliveryArea::statuses())],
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
            'name.unique' => __(':name is already charging delivery. Edit that area instead.', [
                'name' => (string) $this->input('name'),
            ]),
            'charge.required' => __('A delivery charge needs an amount.'),
        ];
    }
}

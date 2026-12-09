<?php

namespace App\Http\Requests\Frontend;

use Illuminate\Foundation\Http\FormRequest;

class TrackOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'invoice' => trim((string) $this->input('invoice', '')),
            'phone' => trim((string) $this->input('phone', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'invoice' => ['required', 'string', 'max:32'],
            'phone' => ['required', 'string', 'max:32'],
        ];
    }
}

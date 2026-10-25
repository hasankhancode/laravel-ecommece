<?php

namespace App\Http\Requests\Frontend\Account;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password:customer'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => __('That is not your current password.'),
            'password.confirmed' => __('The two passwords do not match.'),
            'password.min' => __('Use at least :min characters.', ['min' => 8]),
        ];
    }
}

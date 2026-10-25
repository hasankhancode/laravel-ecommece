<?php

namespace App\Http\Requests\Admin\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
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
     * There is no `email` rule: the address is read from the session, which took it from
     * the link. A form that names an account of its own choosing simply has no effect.
     *
     * The length and the confirmation match the rule a new staff account is held to, so a
     * password that could not be set on the form cannot be set around it.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
            'password.min' => __('Use at least :min characters.', ['min' => 8]),
            'password.confirmed' => __('The two passwords do not match.'),
        ];
    }
}

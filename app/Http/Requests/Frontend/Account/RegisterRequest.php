<?php

namespace App\Http\Requests\Frontend\Account;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => Customer::normalizePhone($this->input('phone')),
        ]);
    }

    /**
     * Whether the phone is already taken is answered by the controller, which knows
     * whether the row is an unclaimed guest or an account with a password.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.confirmed' => __('The two passwords do not match.'),
            'password.min' => __('Use at least :min characters.', ['min' => 8]),
        ];
    }
}

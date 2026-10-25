<?php

namespace App\Http\Requests\Admin\Courier;

use App\Models\Courier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CourierConfigurationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * What a static courier needs to talk to its API. The two drivers ask for different
     * things: Pathao wants a merchant login and a store, Steadfast wants two keys. Secrets
     * are write-only: the form says whether one exists, not what it is, so blank means keep.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'api_base_url' => ['required', 'url', 'max:255'],
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:1000'],
            'active' => ['nullable', 'boolean'],
            'remove_client_secret' => ['nullable', 'boolean'],
        ];

        if ($this->courier()?->isSteadfast()) {
            return $rules;
        }

        return $rules + [
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:1000'],
            'store_id' => ['required', 'integer', 'min:1'],
            'default_weight' => ['required', 'numeric', 'min:0.5', 'max:10'],
            'remove_password' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Checks that need the stored row, not just the payload: a secret that is neither typed
     * nor held cannot be saved, and a courier cannot come on without what it needs.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $courier = $this->courier();

                if ($courier === null) {
                    return;
                }

                foreach ($courier->isSteadfast() ? ['client_secret'] : ['client_secret', 'password'] as $field) {
                    if ($this->boolean('remove_'.$field)) {
                        continue;
                    }

                    if (! $this->present($courier, $field)) {
                        $validator->errors()->add($field, __('This is needed before the courier can be used.'));
                    }
                }

                if ($this->boolean('active') && ! $this->complete($courier)) {
                    $validator->errors()->add('active', __('A courier cannot be switched on without its credentials.'));
                }
            },
        ];
    }

    /**
     * The static courier this form belongs to.
     */
    private function courier(): ?Courier
    {
        $courier = $this->route('courier');

        return $courier instanceof Courier ? $courier : null;
    }

    /**
     * Whether the field will hold a secret after this save.
     */
    private function present(Courier $courier, string $field): bool
    {
        if ($this->boolean('remove_'.$field)) {
            return false;
        }

        return filled($this->input($field)) || filled($courier->{$field});
    }

    /**
     * Whether the row will be usable after this save.
     */
    private function complete(Courier $courier): bool
    {
        if (
            ! filled($this->input('api_base_url'))
            || ! filled($this->input('client_id'))
            || ! $this->present($courier, 'client_secret')
        ) {
            return false;
        }

        if ($courier->isSteadfast()) {
            return true;
        }

        return filled($this->input('username'))
            && filled($this->input('store_id'))
            && $this->present($courier, 'password');
    }
}

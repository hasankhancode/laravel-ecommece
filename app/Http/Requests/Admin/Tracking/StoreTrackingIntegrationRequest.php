<?php

namespace App\Http\Requests\Admin\Tracking;

use App\Models\TrackingIntegration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrackingIntegrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The credential is never flashed back. A refusal would otherwise put the token in the
     * session and render it into the field, which is the one thing this module promises
     * not to do; the reader retypes it instead.
     *
     * @var list<string>
     */
    protected $dontFlash = [
        'access_token',
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Read the two fields the reader typed around, so what is checked is what is stored.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'identifier' => trim((string) $this->input('identifier')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The identifier is unique within its platform, not across the console: two Facebook
     * pixels are two pixels, and two rows holding one pixel are the same pixel twice.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'platform' => ['required', Rule::in(TrackingIntegration::platforms())],
            'name' => ['required', 'string', 'max:255'],
            'identifier' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tracking_integrations')->where('platform', $this->input('platform')),
            ],
            'access_token' => ['nullable', 'string', 'max:1000'],
            'test_event_code' => ['nullable', 'string', 'max:255'],
            'server_side' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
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
            'identifier.unique' => __('This platform already has an integration with that ID.'),
        ];
    }
}

<?php

namespace App\Http\Requests\Admin\Tracking;

use Illuminate\Validation\Rule;

/**
 * Editing an integration asks the same questions as creating one, with a single difference:
 * the identifier it already holds is not a clash with itself. Everything else — the
 * trimming, the credential that is never flashed, the messages — is inherited rather than
 * written twice.
 */
class UpdateTrackingIntegrationRequest extends StoreTrackingIntegrationRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'identifier' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tracking_integrations')
                    ->where('platform', $this->input('platform'))
                    ->ignore($this->route('tracking_integration')),
            ],
        ];
    }
}

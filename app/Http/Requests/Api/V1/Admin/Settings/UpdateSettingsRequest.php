<?php

namespace App\Http\Requests\Api\V1\Admin\Settings;

use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof Admin && $this->user()->hasPermission('settings.update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'site_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'site_description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'contact_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'contact_phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'whatsapp_number' => ['sometimes', 'nullable', 'string', 'max:32'],
            'business_address' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'social_facebook' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'social_instagram' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'social_youtube' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'primary_color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'default_language' => ['sometimes', 'nullable', Rule::in(array_keys(Setting::LANGUAGES))],
            'meta_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'meta_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'meta_keywords' => ['sometimes', 'nullable', 'string', 'max:500'],
            'meta_author' => ['sometimes', 'nullable', 'string', 'max:255'],
            'revisit_after' => ['sometimes', 'nullable', 'string', 'max:64'],
            'sitemap_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'recaptcha_enabled' => ['sometimes', 'boolean'],
            'recaptcha_site_key' => ['sometimes', 'nullable', 'string', 'max:255'],
            'recaptcha_min_score' => ['sometimes', 'nullable', 'numeric', 'between:0,1'],
        ];
    }
}

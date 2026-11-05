<?php

namespace App\Http\Requests\Admin\Setting;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGeneralSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Every field is optional. The four panels are one form, so a panel that was not on
     * screen still submits, and a required field there could block the save with an error
     * the user cannot see.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Which panel was open when Save was pressed; the redirect returns to it.
            'tab' => ['nullable', Rule::in(Setting::TABS)],

            // Website Info.
            'site_name' => ['nullable', 'string', 'max:255'],
            'site_description' => ['nullable', 'string', 'max:1000'],
            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                'dimensions:max_width=6000,max_height=6000',
            ],
            'favicon' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:max_width=4000,max_height=4000',
            ],

            // Contact Info.
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:32'],
            'whatsapp_number' => ['nullable', 'string', 'max:32'],
            'business_address' => ['nullable', 'string', 'max:1000'],
            'social_facebook' => ['nullable', 'url', 'max:2048'],
            'social_instagram' => ['nullable', 'url', 'max:2048'],
            'social_youtube' => ['nullable', 'url', 'max:2048'],

            // Theme.
            'primary_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'default_language' => ['nullable', Rule::in(array_keys(Setting::LANGUAGES))],

            // SEO.
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'meta_author' => ['nullable', 'string', 'max:255'],
            'revisit_after' => ['nullable', 'string', 'max:64'],
            'sitemap_url' => ['nullable', 'url', 'max:2048'],

            // Security.
            'recaptcha_enabled' => ['nullable', 'boolean'],
            'recaptcha_site_key' => ['nullable', 'string', 'max:255'],
            'recaptcha_secret_key' => ['nullable', 'string', 'max:255'],
            'recaptcha_min_score' => ['nullable', 'numeric', 'between:0,1'],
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
            'primary_color.regex' => __('A colour is a HEX code, like #0e6b63.'),
            'secondary_color.regex' => __('A colour is a HEX code, like #0e6b63.'),
            'logo.dimensions' => __('That logo is larger than :width by :height pixels. Resize it before uploading.', [
                'width' => 6000,
                'height' => 6000,
            ]),
            'favicon.dimensions' => __('That favicon is larger than :width by :height pixels. Resize it before uploading.', [
                'width' => 4000,
                'height' => 4000,
            ]),
        ];
    }
}

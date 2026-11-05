<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends ApiController
{
    public function show(): JsonResponse
    {
        $settings = Setting::current();

        return $this->ok([
            'site_name' => $settings->site_name,
            'site_description' => $settings->site_description,
            'logo_url' => $settings->logoUrl(),
            'favicon_url' => $settings->faviconUrl(),
            'contact_email' => $settings->contact_email,
            'contact_phone' => $settings->contact_phone,
            'whatsapp_number' => $settings->whatsapp_number,
            'business_address' => $settings->business_address,
            'social_facebook' => $settings->social_facebook,
            'social_instagram' => $settings->social_instagram,
            'social_youtube' => $settings->social_youtube,
            'primary_color' => $settings->primary_color,
            'secondary_color' => $settings->secondary_color,
            'default_language' => $settings->default_language,
            'meta_title' => $settings->meta_title,
            'meta_description' => $settings->meta_description,
            'meta_keywords' => $settings->meta_keywords,
            'meta_author' => $settings->meta_author,
            'revisit_after' => $settings->revisit_after,
            'sitemap_url' => $settings->sitemap_url,
            'recaptcha_enabled' => (bool) $settings->recaptcha_enabled,
            'recaptcha_site_key' => $settings->recaptcha_site_key,
            'recaptcha_min_score' => $settings->recaptcha_min_score,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $settings = Setting::current();

        $data = $request->validate([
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
        ]);

        $settings->update($data);

        return $this->show();
    }
}

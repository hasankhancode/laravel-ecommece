<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Requests\Api\V1\Admin\Settings\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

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

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $settings = Setting::current();

        $settings->update($request->validated());

        return $this->show();
    }
}

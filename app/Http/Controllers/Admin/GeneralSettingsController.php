<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\UpdateGeneralSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GeneralSettingsController extends Controller
{
    use StoresImages;

    /**
     * WebP quality for a stored logo or favicon.
     */
    private const int IMAGE_QUALITY = 85;

    /**
     * The shop's identity, contacts, colours and SEO, on one page in four panels. The row
     * is made on first read, so the page opens on a database that has never held one.
     */
    public function edit(): View
    {
        return view('admin.settings.general', [
            'setting' => Setting::current(),
        ]);
    }

    /**
     * Save every panel at once: one form carries all four, so one request writes them.
     * A panel that was not on screen still submits, which is why no field is required.
     */
    public function update(UpdateGeneralSettingsRequest $request): RedirectResponse
    {
        $setting = Setting::current();

        $attributes = $request->safe()->only([
            'site_name',
            'site_description',
            'contact_email',
            'contact_phone',
            'whatsapp_number',
            'business_address',
            'social_facebook',
            'social_instagram',
            'social_youtube',
            'primary_color',
            'secondary_color',
            'default_language',
            'meta_title',
            'meta_description',
            'meta_keywords',
            'meta_author',
            'revisit_after',
            'sitemap_url',
            'recaptcha_site_key',
            'recaptcha_min_score',
        ]);

        $attributes['recaptcha_enabled'] = $request->boolean('recaptcha_enabled');
        $attributes['recaptcha_min_score'] ??= 0.50;

        $secret = trim((string) $request->input('recaptcha_secret_key', ''));

        if ($secret !== '') {
            $attributes['recaptcha_secret_key'] = $secret;
        }

        if ($request->hasFile('logo')) {
            $attributes['logo_path'] = $this->storeImage(
                $request->file('logo'),
                'logo',
                Setting::DIRECTORY,
                fn ($image) => $image->scale(Setting::LOGO_MAX_WIDTH, Setting::LOGO_MAX_HEIGHT),
                $setting->logo_path,
                pngTwin: true,
                quality: self::IMAGE_QUALITY,
            );
        }

        if ($request->hasFile('favicon')) {
            $attributes['favicon_path'] = $this->storeImage(
                $request->file('favicon'),
                'favicon',
                Setting::DIRECTORY,
                fn ($image) => $image->cover(Setting::FAVICON_SIZE, Setting::FAVICON_SIZE),
                $setting->favicon_path,
                quality: self::IMAGE_QUALITY,
            );
        }

        $setting->update($attributes);

        $tab = (string) $request->input('tab', '');

        return redirect()
            ->route('admin.settings.general', in_array($tab, Setting::TABS, true) ? ['tab' => $tab] : [])
            ->with('status', __('Settings saved.'));
    }
}

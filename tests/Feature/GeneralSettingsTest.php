<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GeneralSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::factory()->create(['name' => 'Ayesha Rahman']);

        $this->admin->roles()->attach(Role::factory()->create([
            'slug' => config('admin.super_admin_role'),
        ]));

        $this->actingAs($this->admin, 'admin');
    }

    public function test_the_page_opens_and_keeps_one_row(): void
    {
        $this->assertSame(0, Setting::query()->count());

        $this->get(route('admin.settings.general'))->assertOk();
        $this->get(route('admin.settings.general'))->assertOk();

        $this->assertSame(1, Setting::query()->count());
    }

    public function test_one_save_writes_every_panel(): void
    {
        $this->put(route('admin.settings.general'), [
            'tab' => 'seo',
            'site_name' => 'Rupshika',
            'site_description' => 'Towels and home goods.',
            'contact_email' => 'hello@rupshika.com',
            'contact_phone' => '01992222098',
            'whatsapp_number' => '01992222098',
            'business_address' => '12 Mirpur Road, Dhaka',
            'social_facebook' => 'https://facebook.com/rupshika',
            'social_instagram' => 'https://instagram.com/rupshika',
            'social_youtube' => 'https://youtube.com/@rupshika',
            'primary_color' => '#123456',
            'secondary_color' => '#abcdef',
            'default_language' => 'en',
            'meta_title' => 'Rupshika',
            'meta_description' => 'Soft towels.',
            'meta_keywords' => 'towel, home',
            'meta_author' => 'Rupshika',
            'revisit_after' => '7 days',
            'sitemap_url' => 'https://rupshika.com/sitemap.xml',
        ])->assertRedirect(route('admin.settings.general', ['tab' => 'seo']));

        $setting = Setting::query()->firstOrFail();

        // Website Info, Contact, Theme and SEO all landed in the one request.
        $this->assertSame('Rupshika', $setting->site_name);
        $this->assertSame('hello@rupshika.com', $setting->contact_email);
        $this->assertSame('01992222098', $setting->whatsapp_number);
        $this->assertSame('https://facebook.com/rupshika', $setting->social_facebook);
        $this->assertSame('https://instagram.com/rupshika', $setting->social_instagram);
        $this->assertSame('https://youtube.com/@rupshika', $setting->social_youtube);
        $this->assertSame('#123456', $setting->primary_color);
        $this->assertSame('#abcdef', $setting->secondary_color);
        $this->assertSame('en', $setting->default_language);
        $this->assertSame('7 days', $setting->revisit_after);
        $this->assertSame('https://rupshika.com/sitemap.xml', $setting->sitemap_url);
    }

    public function test_security_settings_save_and_a_blank_secret_keeps_the_saved_one(): void
    {
        $this->put(route('admin.settings.general'), [
            'tab' => 'security',
            'recaptcha_enabled' => '1',
            'recaptcha_site_key' => 'site-key',
            'recaptcha_secret_key' => 'secret-key',
            'recaptcha_min_score' => '0.70',
        ])->assertRedirect(route('admin.settings.general', ['tab' => 'security']));

        $setting = Setting::query()->firstOrFail();

        $this->assertTrue($setting->recaptcha_enabled);
        $this->assertSame('site-key', $setting->recaptcha_site_key);
        $this->assertSame('secret-key', $setting->recaptcha_secret_key);
        $this->assertSame('0.70', $setting->recaptcha_min_score);

        $this->put(route('admin.settings.general'), [
            'tab' => 'security',
            'recaptcha_site_key' => 'site-key',
            'recaptcha_secret_key' => '',
            'recaptcha_min_score' => '0.50',
        ])->assertRedirect(route('admin.settings.general', ['tab' => 'security']));

        $setting->refresh();

        $this->assertFalse($setting->recaptcha_enabled);
        $this->assertSame('secret-key', $setting->recaptcha_secret_key);
    }

    public function test_a_logo_keeps_its_shape_and_a_favicon_is_squared(): void
    {
        Storage::fake('public');

        $this->put(route('admin.settings.general'), [
            'logo' => UploadedFile::fake()->image('logo.png', 1200, 300),
            'favicon' => UploadedFile::fake()->image('favicon.png', 500, 500),
        ])->assertRedirect(route('admin.settings.general'));

        $setting = Setting::query()->firstOrFail();

        Storage::disk('public')->assertExists($setting->logo_path);
        Storage::disk('public')->assertExists($setting->favicon_path);

        $logo = getimagesize(Storage::disk('public')->path($setting->logo_path));
        $favicon = getimagesize(Storage::disk('public')->path($setting->favicon_path));

        // 1200x300 is 4:1, so fitting 800x400 keeps that shape; the favicon is squared.
        $this->assertSame([800, 200], [$logo[0], $logo[1]]);
        $this->assertSame([Setting::FAVICON_SIZE, Setting::FAVICON_SIZE], [$favicon[0], $favicon[1]]);
    }

    public function test_a_logo_also_gets_a_png_twin_for_mail(): void
    {
        Storage::fake('public');

        $this->put(route('admin.settings.general'), [
            'logo' => UploadedFile::fake()->image('logo.png', 800, 200),
        ])->assertRedirect(route('admin.settings.general'));

        $setting = Setting::query()->firstOrFail();
        $png = (string) preg_replace('/\.webp$/', '.png', $setting->logo_path);

        Storage::disk('public')->assertExists($png);

        // The console draws the WebP; only mail asks for the PNG, so only mail gets its URL.
        $this->assertSame('image/png', getimagesize(Storage::disk('public')->path($png))['mime']);
        $this->assertStringEndsWith($png, (string) $setting->mailLogoUrl());
    }

    public function test_a_second_save_without_files_keeps_the_uploads(): void
    {
        Storage::fake('public');

        $this->put(route('admin.settings.general'), [
            'logo' => UploadedFile::fake()->image('logo.png', 800, 200),
            'favicon' => UploadedFile::fake()->image('favicon.png', 512, 512),
        ])->assertRedirect();

        $setting = Setting::query()->firstOrFail();
        $logo = $setting->logo_path;
        $favicon = $setting->favicon_path;

        $this->put(route('admin.settings.general'), ['site_name' => 'Rupshika'])
            ->assertRedirect(route('admin.settings.general'));

        $setting->refresh();

        $this->assertSame($logo, $setting->logo_path);
        $this->assertSame($favicon, $setting->favicon_path);
        Storage::disk('public')->assertExists($logo);
    }

    public function test_a_colour_that_is_not_a_hex_is_refused(): void
    {
        $this->from(route('admin.settings.general'))
            ->put(route('admin.settings.general'), ['primary_color' => 'nothex'])
            ->assertSessionHasErrors('primary_color');
    }

    public function test_a_staff_member_without_the_permission_is_refused(): void
    {
        $staff = Admin::factory()->create();

        $this->actingAs($staff, 'admin');

        $this->get(route('admin.settings.general'))->assertForbidden();
    }
}

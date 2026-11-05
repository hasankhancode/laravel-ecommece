<?php

namespace App\Models;

use App\Frontend\StoreCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'site_name',
    'site_description',
    'logo_path',
    'favicon_path',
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
    'recaptcha_enabled',
    'recaptcha_site_key',
    'recaptcha_secret_key',
    'recaptcha_min_score',
])]
class Setting extends Model
{
    /**
     * Where an uploaded logo or favicon is stored. Cropped before it is written, so the
     * original upload is never kept.
     */
    public const string DIRECTORY = 'settings';

    /**
     * The box a logo is scaled to fit, its aspect kept: a wordmark stays a wordmark.
     */
    public const int LOGO_MAX_WIDTH = 800;

    public const int LOGO_MAX_HEIGHT = 400;

    /**
     * A favicon is squared, because every browser wants it square.
     */
    public const int FAVICON_SIZE = 512;

    /**
     * The languages the shop can be set to. The console ships English only; this is the
     * storefront's default, stored now and read when it is built.
     *
     * @var array<string, string>
     */
    public const array LANGUAGES = [
        'en' => 'English',
        'bn' => 'বাংলা',
    ];

    /**
     * The settings panels, in the order the page shows them. The key is the URL's `tab`,
     * and it is also the tab a save returns to.
     *
     * @var list<string>
     */
    public const array TABS = ['website', 'contact', 'theme', 'seo', 'security'];

    protected function casts(): array
    {
        return [
            'recaptcha_enabled' => 'boolean',
            'recaptcha_secret_key' => 'encrypted',
            'recaptcha_min_score' => 'decimal:2',
        ];
    }

    /**
     * The one settings row. It is made on first read, so the page works on a database
     * that has never had one.
     */
    public static function current(): self
    {
        return StoreCache::remember(
            'settings.current',
            now()->addHour(),
            fn (): self => static::query()->firstOr(fn (): self => static::query()->create([])),
        );
    }

    /**
     * What the shop is called: its own name when it has one, the application's otherwise.
     * The title, the rail's wordmark and the printed sheet all read this one answer, so a
     * shop that has named itself is never called by the framework's name anywhere.
     */
    public function shopName(): string
    {
        return filled($this->site_name) ? $this->site_name : (string) config('app.name');
    }

    /**
     * The shop's public profiles, keyed by network, with empty fields left out.
     *
     * @return array<string, string>
     */
    public function socialLinks(): array
    {
        return array_filter([
            'facebook' => (string) $this->social_facebook,
            'instagram' => (string) $this->social_instagram,
            'youtube' => (string) $this->social_youtube,
        ], fn (string $url): bool => trim($url) !== '');
    }

    /**
     * The stored logo, at the shape it was uploaded in.
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path === null
            ? null
            : Storage::disk('public')->url($this->logo_path);
    }

    /**
     * The stored favicon, squared.
     */
    public function faviconUrl(): ?string
    {
        return $this->favicon_path === null
            ? null
            : Storage::disk('public')->url($this->favicon_path);
    }

    /**
     * The logo as mail draws it: the PNG twin of the stored WebP. An inbox is the one
     * place the format is still an argument, so a mark with no twin is left to the name.
     */
    public function mailLogoUrl(): ?string
    {
        if ($this->logo_path === null) {
            return null;
        }

        $png = (string) preg_replace('/\.webp$/i', '.png', $this->logo_path);

        return Storage::disk('public')->exists($png)
            ? Storage::disk('public')->url($png)
            : null;
    }
}

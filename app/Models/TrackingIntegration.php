<?php

namespace App\Models;

use Database\Factories\TrackingIntegrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'platform',
    'name',
    'identifier',
    'access_token',
    'test_event_code',
    'server_side',
    'active',
])]
class TrackingIntegration extends Model
{
    /** @use HasFactory<TrackingIntegrationFactory> */
    use HasFactory;

    /**
     * The platforms the console can hold an integration for.
     */
    public const string PLATFORM_FACEBOOK = 'facebook';

    public const string PLATFORM_TIKTOK = 'tiktok';

    public const string PLATFORM_GOOGLE_ANALYTICS = 'google_analytics';

    public const string PLATFORM_GOOGLE_TAG_MANAGER = 'google_tag_manager';

    /**
     * Get the attributes that should be cast.
     *
     * The token is encrypted at rest and never sent back to the browser: what the form
     * holds is whether a token exists, not the token.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'server_side' => 'boolean',
            'active' => 'boolean',
        ];
    }

    /**
     * The platforms an integration can be for, in the order the form offers them.
     *
     * @return list<string>
     */
    public static function platforms(): array
    {
        return [
            self::PLATFORM_FACEBOOK,
            self::PLATFORM_TIKTOK,
            self::PLATFORM_GOOGLE_ANALYTICS,
            self::PLATFORM_GOOGLE_TAG_MANAGER,
        ];
    }

    /**
     * The platforms that carry a server-side credential and a test event code. The two
     * Google platforms do not: their tags run in the browser.
     *
     * @return list<string>
     */
    public static function serverSidePlatforms(): array
    {
        return [self::PLATFORM_FACEBOOK, self::PLATFORM_TIKTOK];
    }

    /**
     * What each platform is called on screen, in the order the form offers them. One map,
     * so the list, the form and the counters cannot drift apart.
     *
     * @return array<string, string>
     */
    public static function platformLabels(): array
    {
        return [
            self::PLATFORM_FACEBOOK => __('Facebook'),
            self::PLATFORM_TIKTOK => __('TikTok'),
            self::PLATFORM_GOOGLE_ANALYTICS => __('Google Analytics'),
            self::PLATFORM_GOOGLE_TAG_MANAGER => __('Google Tag Manager'),
        ];
    }

    /**
     * What the identity the platform hands the shop is called, per platform.
     *
     * @return array<string, string>
     */
    public static function identifierLabels(): array
    {
        return [
            self::PLATFORM_FACEBOOK => __('Pixel ID'),
            self::PLATFORM_TIKTOK => __('Pixel ID'),
            self::PLATFORM_GOOGLE_ANALYTICS => __('Measurement ID'),
            self::PLATFORM_GOOGLE_TAG_MANAGER => __('Container ID'),
        ];
    }

    /**
     * What the credential is called, for the platforms that hold one: Meta's Conversions
     * API, TikTok's Events API.
     *
     * @return array<string, string>
     */
    public static function tokenLabels(): array
    {
        return [
            self::PLATFORM_FACEBOOK => __('Access Token (CAPI)'),
            self::PLATFORM_TIKTOK => __('Events API Token'),
        ];
    }

    /**
     * The integrations switched on.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * The integrations for one platform.
     */
    public function scopeOfPlatform(Builder $query, string $platform): void
    {
        $query->where('platform', $platform);
    }

    /**
     * What the platform is called on screen.
     */
    public function platformLabel(): string
    {
        return self::platformLabels()[$this->platform] ?? $this->platform;
    }

    /**
     * What the identifier is called for this platform. One column, three names: the field
     * is the pixel, the measurement or the container, and the row says which.
     */
    public function identifierLabel(): string
    {
        return self::identifierLabels()[$this->platform] ?? __('ID');
    }

    /**
     * What the credential is called for this platform.
     */
    public function tokenLabel(): string
    {
        return self::tokenLabels()[$this->platform] ?? __('Access Token');
    }

    /**
     * Whether this platform can track from the server at all.
     */
    public function supportsServerSide(): bool
    {
        return in_array($this->platform, self::serverSidePlatforms(), true);
    }

    /**
     * Whether the switch is on.
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * Whether a credential is stored. The token itself never leaves the server.
     */
    public function hasToken(): bool
    {
        return filled($this->access_token);
    }

    /**
     * The token as the list may show it: the four characters that tell one credential from
     * another, and nothing that would let anyone use it.
     */
    public function maskedToken(): ?string
    {
        $token = (string) $this->access_token;

        return strlen($token) > 4 ? '•••• '.substr($token, -4) : ($token === '' ? null : '••••');
    }
}

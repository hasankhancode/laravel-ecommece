<?php

namespace App\Models;

use Database\Factories\CourierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name',
    'slug',
    'driver',
    'logo_path',
    'active',
    'is_static',
    'api_base_url',
    'client_id',
    'client_secret',
    'username',
    'password',
    'store_id',
    'default_weight',
    'access_token',
    'refresh_token',
    'token_expires_at',
])]
class Courier extends Model
{
    /** @use HasFactory<CourierFactory> */
    use HasFactory;

    /**
     * A courier the application knows how to talk to. Pathao is the first; another static
     * courier is another driver and another seeded row.
     */
    public const string DRIVER_PATHAO = 'pathao';

    /**
     * The second built-in courier. It takes the keys as headers, books from the address
     * alone, and answers with a tracking code beside its consignment.
     */
    public const string DRIVER_STEADFAST = 'steadfast';

    /**
     * A courier the shop booked by hand. It carries a name, a logo and a status, and the
     * tracking id is typed in by staff.
     */
    public const string DRIVER_MANUAL = 'manual';

    /**
     * Get the attributes that should be cast.
     *
     * Every secret in this table is encrypted at rest and never sent back to the browser.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'is_static' => 'boolean',
            'client_secret' => 'encrypted',
            'password' => 'encrypted',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'default_weight' => 'decimal:2',
        ];
    }

    /**
     * The couriers that may be picked on an order.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * The couriers the application ships, as opposed to the ones the shop added.
     */
    public function scopeStatic(Builder $query): void
    {
        $query->where('is_static', true);
    }

    /**
     * The parcels booked with this courier.
     *
     * @return HasMany<OrderShipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(OrderShipment::class);
    }

    /**
     * Whether this row is the courier the application talks to.
     */
    public function isPathao(): bool
    {
        return $this->driver === self::DRIVER_PATHAO;
    }

    /**
     * Whether this row is one the shop books by hand.
     */
    public function isManual(): bool
    {
        return $this->driver === self::DRIVER_MANUAL;
    }

    /**
     * Whether this row is the courier that books from keys and an address.
     */
    public function isSteadfast(): bool
    {
        return $this->driver === self::DRIVER_STEADFAST;
    }

    /**
     * Whether the row is one the application can book through, rather than one the shop
     * books by hand.
     */
    public function isIntegrated(): bool
    {
        return $this->isPathao() || $this->isSteadfast();
    }

    /**
     * The uploaded mark, at the shape it was uploaded in.
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path === null
            ? null
            : Storage::disk('public')->url($this->logo_path);
    }

    /**
     * The first letter of the name, for a courier with no logo: the same monogram the
     * console draws for anything that has no mark of its own.
     */
    public function monogram(): string
    {
        return mb_strtoupper(mb_substr(trim($this->name), 0, 1));
    }

    /**
     * Whether the row holds enough to talk to its courier at all. A static courier is
     * seeded without credentials, so this is false until somebody fills them in.
     *
     * The two drivers ask for different things: Pathao wants a merchant login and a store
     * to pick up from, Steadfast wants nothing but its two keys.
     */
    public function isConfigured(): bool
    {
        if (! $this->isIntegrated()) {
            return false;
        }

        if (! filled($this->api_base_url) || ! filled($this->client_id) || ! filled($this->client_secret)) {
            return false;
        }

        if ($this->isSteadfast()) {
            return true;
        }

        return filled($this->username) && filled($this->password) && filled($this->store_id);
    }

    /**
     * Whether the stored access token can still be spent, with the margin the client keeps
     * so a token never lapses between the check and the call.
     */
    public function hasUsableToken(): bool
    {
        return filled($this->access_token)
            && $this->token_expires_at !== null
            && $this->token_expires_at->isAfter(now()->addSeconds(60));
    }
}

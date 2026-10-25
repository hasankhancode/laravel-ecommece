<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

#[Fillable(['name', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * How many past addresses the order form offers before it falls back to the field.
     */
    public const int ADDRESS_HISTORY = 5;

    /**
     * One phone number is one customer. The number is written several ways and all of
     * them are the same person, so it is reduced to its digits before it is stored or
     * looked up: `+8801712345678`, `8801712345678` and `01712345678` are one row.
     */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 3);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    /**
     * The stored number is always the normalised one, whichever way it was typed.
     */
    protected function phone(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => self::normalizePhone($value),
        );
    }

    /**
     * The orders this person has placed, newest first.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->orderByDesc('id');
    }

    /**
     * The customer holding the given number, whatever shape the number was typed in.
     */
    public static function findByPhone(?string $phone): ?self
    {
        $normalized = self::normalizePhone($phone);

        return $normalized === ''
            ? null
            : static::query()->where('phone', $normalized)->first();
    }

    /**
     * The addresses this customer's orders were delivered to, newest first without
     * repeats. The console keeps no address book of its own: the order history is it.
     *
     * @return Collection<int, string>
     */
    public function previousAddresses(int $limit = self::ADDRESS_HISTORY): Collection
    {
        return $this->orders()
            ->pluck('address')
            ->filter(fn (?string $address): bool => filled($address))
            ->unique()
            ->take($limit)
            ->values();
    }

    /**
     * How many orders this customer has placed. Counted over every order, the binned
     * ones included: it is a fact about the person, not about the current list.
     */
    public function orderCount(): int
    {
        return $this->orders()->withTrashed()->count();
    }

    /**
     * When this customer last ordered, or null when they never have.
     */
    public function lastOrderAt(): ?Carbon
    {
        $placed = $this->orders()->withTrashed()->max('created_at');

        return $placed === null ? null : Carbon::parse($placed);
    }

    /**
     * The number in the shape a chat link expects: the country code first, no plus and
     * no spaces. The stored number is local (`01…`), so the country code replaces the
     * leading zero rather than sitting beside it.
     */
    public function whatsAppUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', $this->phone) ?? '';

        return $digits === '' ? null : 'https://wa.me/88'.$digits;
    }
}

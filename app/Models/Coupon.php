<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'code',
    'name',
    'description',
    'discount_type',
    'discount_value',
    'max_discount',
    'min_order_value',
    'scope',
    'usage_limit',
    'per_user_limit',
    'used_count',
    'starts_at',
    'ends_at',
    'status',
])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    /**
     * What the coupon takes off.
     */
    public const string DISCOUNT_FLAT = 'flat';

    public const string DISCOUNT_PERCENTAGE = 'percentage';

    public const string DISCOUNT_FREE_DELIVERY = 'free_delivery';

    /**
     * Where it applies. `scope` says which pivot is in play.
     */
    public const string SCOPE_ALL = 'all';

    public const string SCOPE_PRODUCTS = 'products';

    public const string SCOPE_CATEGORIES = 'categories';

    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_INACTIVE = 'inactive';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'min_order_value' => 'decimal:2',
            'used_count' => 'integer',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * The coupons a checkout could use right now: switch on, inside the window, and under
     * the total limit. The list counts these as active, and it is the query twin of
     * isUsable().
     */
    public function scopeUsable(Builder $query): void
    {
        $query
            ->where('status', self::STATUS_ACTIVE)
            ->where(fn (Builder $inner) => $inner->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $inner) => $inner->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->where(fn (Builder $inner) => $inner->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }

    /**
     * The coupons whose window has closed.
     */
    public function scopeExpired(Builder $query): void
    {
        $query->whereNotNull('ends_at')->where('ends_at', '<', now());
    }

    /**
     * The products this coupon is limited to. Only read when `scope` is `products`.
     *
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    /**
     * The categories this coupon is limited to. Only read when `scope` is `categories`.
     * The table is named for the coupon first, so it is spelled out here.
     *
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'coupon_category');
    }

    /**
     * The discount kinds a coupon can hold.
     *
     * @return list<string>
     */
    public static function discountTypes(): array
    {
        return [self::DISCOUNT_FLAT, self::DISCOUNT_PERCENTAGE, self::DISCOUNT_FREE_DELIVERY];
    }

    /**
     * The scopes a coupon can hold.
     *
     * @return list<string>
     */
    public static function scopes(): array
    {
        return [self::SCOPE_ALL, self::SCOPE_PRODUCTS, self::SCOPE_CATEGORIES];
    }

    /**
     * The statuses a coupon can hold.
     *
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [self::STATUS_ACTIVE, self::STATUS_INACTIVE];
    }

    /**
     * Whether the switch is on.
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Whether the coupon is a percentage, the only kind that reads a maximum.
     */
    public function isPercentage(): bool
    {
        return $this->discount_type === self::DISCOUNT_PERCENTAGE;
    }

    /**
     * Whether the window has closed.
     */
    public function hasEnded(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    /**
     * Whether the coupon is usable right now: switch on, inside the window, and under its
     * total limit. The list counts this as active; anything ended is expired.
     */
    public function isUsable(): bool
    {
        if (! $this->isActive() || $this->hasEnded()) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        return $this->usage_limit === null || $this->used_count < $this->usage_limit;
    }

    /**
     * What the discount reads as, in one line.
     */
    public function discountLabel(): string
    {
        return match ($this->discount_type) {
            self::DISCOUNT_FLAT => __(':amount off', ['amount' => $this->discount_value]),
            self::DISCOUNT_PERCENTAGE => $this->max_discount === null
                ? __(':percent%', ['percent' => rtrim(rtrim((string) $this->discount_value, '0'), '.')])
                : __(':percent% up to :max', [
                    'percent' => rtrim(rtrim((string) $this->discount_value, '0'), '.'),
                    'max' => $this->max_discount,
                ]),
            default => __('Free delivery'),
        };
    }

    /**
     * What the coupon is limited to, in a word.
     */
    public function scopeLabel(): string
    {
        return match ($this->scope) {
            self::SCOPE_PRODUCTS => __('Specific products'),
            self::SCOPE_CATEGORIES => __('Specific categories'),
            default => __('All products'),
        };
    }

    /**
     * The conditions a checkout would enforce, as a short readable line. Empty when the
     * coupon has no conditions beyond its discount.
     */
    public function conditionsSummary(): string
    {
        $parts = [];

        if ($this->min_order_value !== null && (float) $this->min_order_value > 0) {
            $parts[] = __('min :amount', ['amount' => $this->min_order_value]);
        }

        if ($this->scope !== self::SCOPE_ALL) {
            $parts[] = $this->scopeLabel();
        }

        if ($this->per_user_limit !== null) {
            $parts[] = __(':count per customer', ['count' => $this->per_user_limit]);
        }

        return implode(' · ', $parts);
    }

    /**
     * How the usage stands, as the list reads it: used against the limit when one is set.
     */
    public function usageLabel(): string
    {
        return $this->usage_limit === null
            ? (string) $this->used_count
            : $this->used_count.' / '.$this->usage_limit;
    }

    /**
     * The window in one line: a range, one open end, or open always.
     */
    public function validityLabel(): string
    {
        if ($this->starts_at === null && $this->ends_at === null) {
            return __('Always');
        }

        if ($this->starts_at !== null && $this->ends_at !== null) {
            return $this->starts_at->format('d M Y').' → '.$this->ends_at->format('d M Y');
        }

        return $this->ends_at !== null
            ? __('Until :date', ['date' => $this->ends_at->format('d M Y')])
            : __('From :date', ['date' => $this->starts_at->format('d M Y')]);
    }
}

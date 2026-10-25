<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'customer_id',
    'coupon_id',
    'admin_id',
    'name',
    'phone',
    'address',
    'status',
    'payment_method',
    'delivery_charge',
    'discount_type',
    'discount_value',
    'paid',
    'printed',
    'note',
    'comments',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The statuses an order moves through.
     */
    public const string STATUS_NEW = 'new';

    public const string STATUS_CONFIRMED = 'confirmed';

    public const string STATUS_SHIPPED = 'shipped';

    public const string STATUS_DELIVERED = 'delivered';

    public const string STATUS_CANCELLED = 'cancelled';

    public const string STATUS_RETURNED = 'returned';

    public const string DISCOUNT_NONE = 'none';

    public const string DISCOUNT_PERCENT = 'percent';

    public const string DISCOUNT_AMOUNT = 'amount';

    /**
     * How many lines one order may hold.
     */
    public const int MAX_ITEMS = 50;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'total' => 'decimal:2',
            'paid' => 'decimal:2',
            'printed' => 'boolean',
        ];
    }

    /**
     * The money is derived, so it is recomputed on every save. A listing, a total or a
     * report should never have to join the items back to find out what an order was
     * worth, and a product repriced later must not change an order already taken.
     */
    protected static function booted(): void
    {
        static::saving(function (Order $order): void {
            $order->applyTotals();
        });
    }

    /**
     * The statuses an order can hold, in the order the shop moves through them.
     *
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_NEW,
            self::STATUS_CONFIRMED,
            self::STATUS_SHIPPED,
            self::STATUS_DELIVERED,
            self::STATUS_CANCELLED,
            self::STATUS_RETURNED,
        ];
    }

    /**
     * The statuses a sale is still counted as one. Revenue, average order value and the two
     * rankings all read this single list, so the dashboard cannot disagree with itself about
     * what the shop sold.
     *
     * @return list<string>
     */
    public static function earnedStatuses(): array
    {
        return [
            self::STATUS_NEW,
            self::STATUS_CONFIRMED,
            self::STATUS_SHIPPED,
            self::STATUS_DELIVERED,
        ];
    }

    /**
     * The orders the shop earned something on: everything but a cancelled or returned one.
     */
    public function scopeEarned(Builder $query): void
    {
        $query->whereIn('status', self::earnedStatuses());
    }

    /**
     * The discount kinds an order can carry.
     *
     * @return list<string>
     */
    public static function discountTypes(): array
    {
        return [self::DISCOUNT_NONE, self::DISCOUNT_PERCENT, self::DISCOUNT_AMOUNT];
    }

    /**
     * Who the order is for.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The coupon this order was placed with, while it still exists.
     *
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * The parcel at the courier, if one was booked. One order holds at most one: the
     * table's unique index is what enforces it.
     *
     * @return HasOne<OrderShipment, $this>
     */
    public function shipment(): HasOne
    {
        return $this->hasOne(OrderShipment::class);
    }

    /**
     * The member of staff who took the order down.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /**
     * What the order holds. The line keeps its own name, sku and price, so removing a
     * product later does not rewrite what was sold.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /**
     * Every status the order has been in, oldest first.
     *
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    /**
     * Work the money out in minor units so no float drift creeps in, and store it. The
     * items are summed from the database rather than from a loaded relation, because a
     * save that follows a change to the items must see the change.
     */
    public function applyTotals(): void
    {
        $subtotal = (int) round((float) $this->items()->sum('total') * 100);

        $discount = match ($this->discount_type) {
            self::DISCOUNT_PERCENT => (int) round(
                $subtotal * min(max((float) $this->discount_value, 0), 100) / 100
            ),
            self::DISCOUNT_AMOUNT => (int) round((float) $this->discount_value * 100),
            default => 0,
        };

        $delivery = (int) round((float) $this->delivery_charge * 100);

        $this->subtotal = number_format($subtotal / 100, 2, '.', '');
        $this->total = number_format(max($subtotal + $delivery - $discount, 0) / 100, 2, '.', '');
    }

    /**
     * Recalculate and store the money. Called after the order's items have changed, so
     * the stored totals describe the order as it now stands.
     */
    public function refreshTotals(): void
    {
        $this->save();
    }

    /**
     * What the status is called on screen.
     */
    public function statusLabel(): string
    {
        return Str::headline($this->status);
    }

    /**
     * The last line written into the comment, which is the one the list shows: the field
     * is a running record, so the newest line says what happened most recently.
     */
    public function latestComment(): ?string
    {
        $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->comments) ?: []));

        return $lines === [] ? null : (string) end($lines);
    }

    /**
     * What a printed sheet calls the note: the note kept on the order, or the newest line
     * of the comment log when nobody filled the field. A note jotted through the comment
     * action is the note in force, so it prints the same way one typed into the form does.
     */
    public function printNote(): ?string
    {
        $note = trim((string) $this->note);

        return $note !== '' ? $note : $this->latestComment();
    }
}

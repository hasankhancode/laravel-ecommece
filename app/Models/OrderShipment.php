<?php

namespace App\Models;

use Database\Factories\OrderShipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'courier_id',
    'external_id',
    'city_id',
    'zone_id',
    'area_id',
    'tracking_id',
    'courier_status',
    'delivery_fee',
    'state',
    'last_error',
    'submitted_at',
])]
class OrderShipment extends Model
{
    /** @use HasFactory<OrderShipmentFactory> */
    use HasFactory;

    /**
     * Claimed, and the request is in flight. A row in this state that nobody is working on
     * is a crash to be reconciled, not a booking to repeat.
     */
    public const string STATE_PENDING = 'pending';

    /**
     * The courier accepted the parcel and gave a consignment.
     */
    public const string STATE_CREATED = 'created';

    /**
     * Nothing was booked upstream; the tracking id was typed in from the courier's own
     * paperwork.
     */
    public const string STATE_MANUAL = 'manual';

    /**
     * The courier refused, and nothing was created. Safe to try again.
     */
    public const string STATE_FAILED = 'failed';

    /**
     * The request timed out or the answer could not be read. There may be a parcel.
     */
    public const string STATE_UNKNOWN = 'unknown';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_fee' => 'decimal:2',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * The order this parcel belongs to.
     *
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The courier it was booked with.
     *
     * @return BelongsTo<Courier, $this>
     */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    /**
     * Whether a parcel exists upstream, whichever way it got there.
     */
    public function isBooked(): bool
    {
        return in_array($this->state, [self::STATE_CREATED, self::STATE_MANUAL], true);
    }

    /**
     * Whether the booking did not land, and somebody has to look at it.
     */
    public function needsAction(): bool
    {
        return in_array($this->state, [self::STATE_FAILED, self::STATE_UNKNOWN], true);
    }
}

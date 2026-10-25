<?php

namespace App\Couriers;

use App\Couriers\Pathao\PathaoClient;
use App\Couriers\Steadfast\SteadfastClient;
use App\Models\Courier;
use App\Models\Order;
use App\Models\OrderShipment;

class ShipmentBooker
{
    public function __construct(
        private readonly PathaoClient $pathao,
        private readonly SteadfastClient $steadfast,
    ) {}

    /**
     * Book the order with its courier, once.
     *
     * A row that already holds a parcel is returned untouched: the unique order id is the
     * real guard, and this is the polite refusal in front of it. The row is claimed as
     * `pending` before the request goes out, so a crash leaves a state that says "look at
     * this" rather than one that says "book it again".
     *
     * @param  array{city: int|null, zone: int|null, area: int|null}  $location
     */
    public function book(Order $order, Courier $courier, array $location = [], ?string $manualTracking = null): OrderShipment
    {
        $shipment = $order->shipment()->firstOrNew();

        $shipment->forceFill([
            'order_id' => $order->getKey(),
            'courier_id' => $courier->getKey(),
            'city_id' => $location['city'] ?? null,
            'zone_id' => $location['zone'] ?? null,
            'area_id' => $location['area'] ?? null,
        ]);

        if ($shipment->exists && $shipment->isBooked()) {
            return $shipment;
        }

        if ($courier->isManual()) {
            return $this->save($shipment, [
                'state' => OrderShipment::STATE_MANUAL,
                'tracking_id' => filled($manualTracking) ? $manualTracking : $shipment->tracking_id,
                'last_error' => null,
                'submitted_at' => now(),
            ]);
        }

        if (! $courier->isConfigured()) {
            return $this->save($shipment, [
                'state' => OrderShipment::STATE_FAILED,
                'last_error' => __('The courier has no API credentials yet.'),
            ]);
        }

        $this->save($shipment, [
            'state' => OrderShipment::STATE_PENDING,
            'last_error' => null,
            'submitted_at' => now(),
        ]);

        try {
            // Each driver maps its own payload. Nothing of one courier's contract reaches
            // another: Pathao wants a store, a weight and two location ids, Steadfast wants
            // the address and the amount to collect and nothing else.
            $result = $courier->isSteadfast()
                ? $this->steadfast->createOrder($courier, $this->steadfastPayload($order))
                : $this->pathaoResult($this->pathao->createOrder($courier, $this->pathaoPayload($order, $courier, $shipment)));
        } catch (CourierException $exception) {
            return $this->save($shipment, [
                'state' => $exception->ambiguous ? OrderShipment::STATE_UNKNOWN : OrderShipment::STATE_FAILED,
                'last_error' => $exception->getMessage(),
            ]);
        }

        return $this->save($shipment, [
            'state' => OrderShipment::STATE_CREATED,
            'external_id' => $result['external_id'],
            'tracking_id' => $result['tracking_id'],
            'courier_status' => $result['status'],
            'delivery_fee' => $result['fee'],
            'last_error' => null,
            'submitted_at' => now(),
        ]);
    }

    /**
     * Steadfast: the address does the work, and the amount is what the courier collects.
     *
     * @return array<string, mixed>
     */
    private function steadfastPayload(Order $order): array
    {
        $payload = [
            // The order id is the invoice, and it does not change between attempts: the
            // courier refuses a second booking under one it has already seen.
            'invoice' => (string) $order->getKey(),
            'recipient_name' => (string) $order->name,
            'recipient_phone' => (string) $order->phone,
            'recipient_address' => (string) $order->address,
            'cod_amount' => $this->due($order),
            'note' => filled($order->note) ? (string) $order->note : null,
        ];

        return array_filter($payload, fn (mixed $value): bool => $value !== null);
    }

    /**
     * Pathao's answer, in the shape every driver shares.
     *
     * @param  array{consignment_id: string, order_status: string|null, delivery_fee: float|null}  $booked
     * @return array{external_id: string, tracking_id: string, status: string|null, fee: float|null}
     */
    private function pathaoResult(array $booked): array
    {
        return [
            'external_id' => $booked['consignment_id'],
            'tracking_id' => $booked['consignment_id'],
            'status' => $booked['order_status'],
            'fee' => $booked['delivery_fee'],
        ];
    }

    /**
     * The body the courier reads. A null optional field is left out; a zero is not, because
     * `amount_to_collect: 0` means the customer pays nothing, not that nobody said.
     *
     * @return array<string, mixed>
     */
    private function pathaoPayload(Order $order, Courier $courier, OrderShipment $shipment): array
    {
        $payload = [
            'store_id' => (int) $courier->store_id,
            'merchant_order_id' => (string) $order->getKey(),
            'recipient_name' => $order->name,
            'recipient_phone' => $order->phone,
            'recipient_address' => $order->address,
            'recipient_city' => $shipment->city_id,
            'recipient_zone' => $shipment->zone_id,
            'recipient_area' => $shipment->area_id,
            'delivery_type' => 48,
            'item_type' => 2,
            'item_quantity' => 1,
            'item_weight' => (float) $courier->default_weight,
            'amount_to_collect' => $this->due($order),
            'item_description' => $this->description($order),
            'special_instruction' => filled($order->note) ? $order->note : null,
        ];

        return array_filter($payload, fn (mixed $value): bool => $value !== null);
    }

    /**
     * What the courier collects: the money still owed, never a negative.
     */
    private function due(Order $order): int
    {
        return (int) round(max(0.0, (float) $order->total - (float) $order->paid));
    }

    /**
     * What is in the parcel, for the courier's own paperwork.
     */
    private function description(Order $order): ?string
    {
        $names = $order->items->pluck('name')->filter()->unique()->take(5)->implode(', ');

        return $names === '' ? null : mb_substr($names, 0, 200);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function save(OrderShipment $shipment, array $attributes): OrderShipment
    {
        $shipment->forceFill($attributes)->save();

        return $shipment;
    }
}

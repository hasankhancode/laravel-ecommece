<?php

namespace App\Tracking;

/**
 * One commerce event, already shaped for the browser and for the server-side APIs.
 *
 * The same event id is handed to both sides so Meta and TikTok can deduplicate the
 * pixel hit and the Conversions/Events API hit.
 */
final class EventData
{
    public const string CURRENCY = 'BDT';

    /**
     * @param  list<array{id: string, name: string, quantity: int, item_price: float}>  $contents
     */
    public function __construct(
        public readonly string $name,
        public readonly string $eventId,
        public readonly string $url,
        public readonly array $contents,
        public readonly float $value,
        public readonly ?string $phone = null,
        public readonly ?string $email = null,
        public readonly ?string $firstName = null,
        public readonly ?string $lastName = null,
        public readonly ?string $externalId = null,
        public readonly ?string $orderId = null,
        public readonly ?string $search = null,
        public readonly ?string $ip = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $fbp = null,
        public readonly ?string $fbc = null,
        public readonly ?string $ttclid = null,
    ) {}

    /**
     * The payload the browser pixels and the dataLayer receive. Server credentials and
     * customer hashes never leave this side.
     *
     * @return array<string, mixed>
     */
    public function toBrowser(): array
    {
        return array_filter([
            'name' => $this->name,
            'event_id' => $this->eventId,
            'currency' => self::CURRENCY,
            'value' => $this->value,
            'contents' => $this->contents,
            'order_id' => $this->orderId,
            'search' => $this->search,
        ], fn ($value): bool => $value !== null);
    }

    /**
     * @return list<string>
     */
    public function contentIds(): array
    {
        return array_map(fn (array $line): string => (string) $line['id'], $this->contents);
    }

    /**
     * The quantity total, which Meta calls num_items.
     */
    public function itemCount(): int
    {
        return array_sum(array_map(fn (array $line): int => (int) $line['quantity'], $this->contents));
    }
}

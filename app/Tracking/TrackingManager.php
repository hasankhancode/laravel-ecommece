<?php

namespace App\Tracking;

use App\Frontend\StoreCache;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TrackingIntegration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The one place storefront tracking is assembled.
 *
 * The browser receives only public identifiers and the event payload. Server side, active
 * Facebook and TikTok integrations with a credential receive the same event id, so their
 * APIs can deduplicate the pixel hit. A tracking failure is logged and never breaks a
 * page, a cart change or an order.
 */
final class TrackingManager
{
    /**
     * @var Collection<int, TrackingIntegration>|null
     */
    private ?Collection $integrations = null;

    /**
     * Everything the browser needs: public ids only, never a token.
     *
     * @return array{facebook: list<string>, tiktok: list<string>, ga4: list<string>, gtm: list<string>}
     */
    public function clientConfig(): array
    {
        return StoreCache::remember('tracking.client', now()->addMinutes(5), function (): array {
            $active = $this->integrations();

            return [
                'facebook' => $active->where('platform', TrackingIntegration::PLATFORM_FACEBOOK)->pluck('identifier')->unique()->values()->all(),
                'tiktok' => $active->where('platform', TrackingIntegration::PLATFORM_TIKTOK)->pluck('identifier')->unique()->values()->all(),
                'ga4' => $active->where('platform', TrackingIntegration::PLATFORM_GOOGLE_ANALYTICS)->pluck('identifier')->unique()->values()->all(),
                'gtm' => $active->where('platform', TrackingIntegration::PLATFORM_GOOGLE_TAG_MANAGER)->pluck('identifier')->unique()->values()->all(),
            ];
        });
    }

    public function hasBrowserTags(): bool
    {
        return collect($this->clientConfig())->contains(fn (array $ids): bool => $ids !== []);
    }

    /**
     * Send the same event to every server-side platform that is switched on and holds a
     * credential. Runs after the response has gone to the customer.
     */
    public function queue(EventData $event): void
    {
        app()->terminating(function () use ($event): void {
            $this->deliver($event);
        });
    }

    /**
     * Deliver now. Public so a console command or a retry can resend an event without
     * waiting for the next response.
     */
    public function deliver(EventData $event): void
    {
        $this->integrations()
            ->filter(fn (TrackingIntegration $integration): bool => $integration->isActive()
                && $integration->server_side
                && $integration->supportsServerSide()
                && $integration->hasToken())
            ->each(function (TrackingIntegration $integration) use ($event): void {
                match ($integration->platform) {
                    TrackingIntegration::PLATFORM_FACEBOOK => $this->sendMeta($integration, $event),
                    TrackingIntegration::PLATFORM_TIKTOK => $this->sendTikTok($integration, $event),
                    default => null,
                };
            });
    }

    public function viewContent(Product $product, ?Customer $customer = null): EventData
    {
        return $this->make(
            name: 'ViewContent',
            eventId: $this->eventId('view'),
            contents: [[
                'id' => (string) $product->getKey(),
                'name' => $product->name,
                'quantity' => 1,
                'item_price' => (float) $product->price,
            ]],
            value: (float) $product->price,
            customer: $customer,
            orderId: null,
        );
    }

    public function addToCart(
        Product $product,
        int $quantity,
        ?ProductVariant $variant = null,
        ?Customer $customer = null,
    ): EventData {
        $unitPrice = (float) ($variant?->sellingPrice() ?? $product->price);
        $label = $variant === null ? $product->name : $product->name.' — '.$variant->label();
        $id = $variant === null
            ? (string) $product->getKey()
            : $product->getKey().':'.$variant->getKey();

        return $this->make(
            name: 'AddToCart',
            eventId: $this->eventId('cart'),
            contents: [[
                'id' => $id,
                'name' => $label,
                'quantity' => $quantity,
                'item_price' => $unitPrice,
            ]],
            value: round($unitPrice * $quantity, 2),
            customer: $customer,
            orderId: null,
        );
    }

    /**
     * @param  Collection<int, array{product: Product, variant: ProductVariant|null, variant_name: string|null, unit_price: float, quantity: int, total: float}>  $lines
     */
    public function initiateCheckout(Collection $lines, ?Customer $customer = null): EventData
    {
        $contents = $lines->map(fn (array $line): array => [
            'id' => $line['variant'] === null
                ? (string) $line['product']->getKey()
                : $line['product']->getKey().':'.$line['variant']->getKey(),
            'name' => $line['variant_name'] === null
                ? $line['product']->name
                : $line['product']->name.' — '.$line['variant_name'],
            'quantity' => (int) $line['quantity'],
            'item_price' => (float) $line['unit_price'],
        ])->values()->all();

        return $this->make(
            name: 'InitiateCheckout',
            eventId: $this->eventId('checkout'),
            contents: $contents,
            value: round((float) $lines->sum('total'), 2),
            customer: $customer,
            orderId: null,
        );
    }

    public function purchase(Order $order): EventData
    {
        $order->loadMissing('items');

        $contents = $order->items->map(fn ($item): array => [
            'id' => $item->product_id === null ? 'line-'.$item->getKey() : (string) $item->product_id,
            'name' => $item->variant_name === null ? $item->name : $item->name.' — '.$item->variant_name,
            'quantity' => (int) $item->quantity,
            'item_price' => (float) $item->unit_price,
        ])->values()->all();

        [$firstName, $lastName] = $this->splitName($order->name);

        return $this->make(
            name: 'Purchase',
            eventId: 'purchase.'.$order->getKey(),
            contents: $contents,
            value: (float) $order->total,
            customer: null,
            orderId: str_pad((string) $order->getKey(), 6, '0', STR_PAD_LEFT),
            phone: $order->phone,
            firstName: $firstName,
            lastName: $lastName,
            externalId: $order->customer_id === null ? null : (string) $order->customer_id,
        );
    }

    public function search(string $term, int $results): EventData
    {
        return $this->make(
            name: 'Search',
            eventId: $this->eventId('search'),
            contents: [],
            value: 0.0,
            customer: null,
            orderId: null,
            search: $term,
        );
    }

    /**
     * @param  list<array{id: string, name: string, quantity: int, item_price: float}>  $contents
     */
    private function make(
        string $name,
        string $eventId,
        array $contents,
        float $value,
        ?Customer $customer,
        ?string $orderId,
        ?string $search = null,
        ?string $phone = null,
        ?string $firstName = null,
        ?string $lastName = null,
        ?string $externalId = null,
    ): EventData {
        $customerPhone = $phone ?? $customer?->phone;
        [$customerFirst, $customerLast] = $this->splitName($customer?->name);

        return new EventData(
            name: $name,
            eventId: $eventId,
            url: url()->current(),
            contents: $contents,
            value: $value,
            phone: $customerPhone,
            email: null,
            firstName: $firstName ?? $customerFirst,
            lastName: $lastName ?? $customerLast,
            externalId: $externalId ?? ($customer === null ? null : (string) $customer->getKey()),
            orderId: $orderId,
            search: $search,
            ip: request()->ip(),
            userAgent: request()->userAgent(),
            fbp: request()->cookie('_fbp'),
            fbc: request()->cookie('_fbc'),
            ttclid: request()->cookie('ttclid') ?? request()->query('ttclid'),
        );
    }

    private function eventId(string $prefix): string
    {
        return $prefix.'.'.Str::uuid();
    }

    private function sendMeta(TrackingIntegration $integration, EventData $event): void
    {
        $version = (string) config('services.meta.graph_version', 'v26.0');

        $customData = array_filter([
            'currency' => EventData::CURRENCY,
            'value' => $event->value,
            'content_ids' => $event->contentIds(),
            'content_type' => 'product',
            'contents' => array_map(fn (array $line): array => [
                'id' => (string) $line['id'],
                'quantity' => (int) $line['quantity'],
                'item_price' => (float) $line['item_price'],
            ], $event->contents),
            'num_items' => $event->itemCount(),
            'order_id' => $event->orderId,
            'search_string' => $event->search,
        ], fn ($value): bool => $value !== null && $value !== []);

        $userData = array_filter([
            'ph' => $this->hashList($this->e164($event->phone)),
            'fn' => $this->hashList($event->firstName),
            'ln' => $this->hashList($event->lastName),
            'external_id' => $this->hashList($event->externalId ?? $event->phone),
            'client_ip_address' => $event->ip,
            'client_user_agent' => $event->userAgent,
            'fbp' => $event->fbp,
            'fbc' => $event->fbc,
        ], fn ($value): bool => $value !== null && $value !== []);

        $payload = array_filter([
            'data' => [[
                'event_name' => $event->name,
                'event_time' => now()->timestamp,
                'event_id' => $event->eventId,
                'event_source_url' => $event->url,
                'action_source' => 'website',
                'user_data' => $userData,
                'custom_data' => $customData,
            ]],
            'test_event_code' => $integration->test_event_code,
        ], fn ($value): bool => $value !== null);

        try {
            $response = Http::timeout(4)
                ->connectTimeout(2)
                ->acceptJson()
                ->post(
                    "https://graph.facebook.com/{$version}/{$integration->identifier}/events?access_token=".urlencode((string) $integration->access_token),
                    $payload,
                );

            if (! $response->successful() || $response->json('error') !== null) {
                Log::warning('Meta Conversions API rejected an event.', [
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 300),
                ]);
            }
        } catch (\Throwable $exception) {
            Log::warning('Meta Conversions API request failed.', ['error' => $exception->getMessage()]);
        }
    }

    private function sendTikTok(TrackingIntegration $integration, EventData $event): void
    {
        $user = array_filter([
            'phone' => $this->hashValue($this->e164($event->phone)),
            'first_name' => $this->hashValue($event->firstName),
            'last_name' => $this->hashValue($event->lastName),
            'external_id' => $this->hashValue($event->externalId ?? $event->phone),
            'ip' => $event->ip,
            'user_agent' => $event->userAgent,
            'ttclid' => $event->ttclid,
        ], fn ($value): bool => $value !== null && $value !== '');

        $payload = array_filter([
            'pixel_code' => $integration->identifier,
            'event' => $this->tikTokEventName($event->name),
            'event_id' => $event->eventId,
            'timestamp' => now()->toIso8601String(),
            'context' => array_filter([
                'page' => ['url' => $event->url],
                'user' => $user,
            ]),
            'properties' => array_filter([
                'currency' => EventData::CURRENCY,
                'value' => $event->value,
                'contents' => array_map(fn (array $line): array => [
                    'content_id' => (string) $line['id'],
                    'content_type' => 'product',
                    'content_name' => $line['name'],
                    'quantity' => (int) $line['quantity'],
                    'price' => (float) $line['item_price'],
                ], $event->contents),
                'query' => $event->search,
                'order_id' => $event->orderId,
            ], fn ($value): bool => $value !== null && $value !== []),
            'test_event_code' => $integration->test_event_code,
        ], fn ($value): bool => $value !== null && $value !== []);

        try {
            $response = Http::timeout(4)
                ->connectTimeout(2)
                ->acceptJson()
                ->withHeaders(['Access-Token' => (string) $integration->access_token])
                ->post((string) config('services.tiktok.events_url'), $payload);

            if (! $response->successful() || (int) $response->json('code', 0) !== 0) {
                Log::warning('TikTok Events API rejected an event.', [
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 300),
                ]);
            }
        } catch (\Throwable $exception) {
            Log::warning('TikTok Events API request failed.', ['error' => $exception->getMessage()]);
        }
    }

    private function tikTokEventName(string $name): string
    {
        return match ($name) {
            'Purchase' => 'CompletePayment',
            'ViewContent', 'AddToCart', 'InitiateCheckout', 'Search' => $name,
            default => 'Pageview',
        };
    }

    /**
     * @return list<string>
     */
    private function hashList(?string $value): array
    {
        $hash = $this->hashValue($value);

        return $hash === null ? [] : [$hash];
    }

    private function hashValue(?string $value): ?string
    {
        $value = trim(mb_strtolower((string) $value));

        return $value === '' ? null : hash('sha256', $value);
    }

    /**
     * Meta and TikTok expect a country code; the shop stores local `01…` numbers.
     */
    private function e164(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '880')) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            return '880'.substr($digits, 1);
        }

        return strlen($digits) === 10 ? '880'.$digits : $digits;
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function splitName(?string $name): array
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $parts = array_values(array_filter($parts));

        return [$parts[0] ?? null, count($parts) > 1 ? end($parts) : null];
    }

    /**
     * @return Collection<int, TrackingIntegration>
     */
    private function integrations(): Collection
    {
        return $this->integrations ??= TrackingIntegration::query()->where('active', true)->get();
    }
}

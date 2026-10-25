<?php

namespace App\Couriers\Steadfast;

use App\Couriers\CourierException;
use App\Models\Courier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SteadfastClient
{
    private const int TIMEOUT = 30;

    private const int CONNECT_TIMEOUT = 10;

    private const string CREATE_PATH = '/create_order';

    /**
     * Book the parcel and read back what the courier gave it.
     *
     * The keys travel in headers, once: there is no login and no token to renew. A 200 is
     * not a booking by itself — the body carries its own status and the consignment — so
     * both are read before the console believes anything.
     *
     * @param  array<string, mixed>  $payload
     * @return array{external_id: string, tracking_id: string, status: string|null, fee: null}
     *
     * @throws CourierException
     */
    public function createOrder(Courier $courier, array $payload): array
    {
        try {
            $response = Http::baseUrl(rtrim((string) $courier->api_base_url, '/'))
                ->withHeaders([
                    'Api-Key' => (string) $courier->client_id,
                    'Secret-Key' => (string) $courier->client_secret,
                ])
                ->acceptJson()
                ->asJson()
                ->connectTimeout(self::CONNECT_TIMEOUT)
                ->timeout(self::TIMEOUT)
                ->post(self::CREATE_PATH, $payload);
        } catch (ConnectionException) {
            // No answer is not a refusal: the parcel may exist.
            throw new CourierException(__('The courier did not answer in time.'), ambiguous: true);
        }

        $body = $response->json();

        if ($response->failed()) {
            throw new CourierException(
                $this->message($response, $body),
                ambiguous: $response->serverError(),
                status: $response->status(),
            );
        }

        if (! is_array($body) || (int) ($body['status'] ?? 0) !== 200) {
            // A 200 whose body reports a failure is the case the guide warns about.
            throw new CourierException($this->message($response, $body), ambiguous: true);
        }

        $consignment = $body['consignment'] ?? null;

        if (! is_array($consignment) || blank($consignment['consignment_id'] ?? null)) {
            throw new CourierException(
                __('The courier accepted the request but gave no consignment number.'),
                ambiguous: true,
            );
        }

        return [
            'external_id' => (string) $consignment['consignment_id'],
            // The code the customer quotes; the long consignment id is the provider's handle.
            'tracking_id' => (string) ($consignment['tracking_code'] ?? $consignment['consignment_id']),
            'status' => isset($consignment['status']) ? (string) $consignment['status'] : null,
            'fee' => null,
        ];
    }

    /**
     * The shortest useful sentence out of a refusal: the courier's own words when it sent
     * them, and its body when it did not.
     */
    private function message(Response $response, mixed $body): string
    {
        if (is_array($body)) {
            $detail = $body['message'] ?? $body['errors'] ?? null;

            if (is_array($detail)) {
                $detail = implode(' ', array_map('strval', Arr::flatten($detail)));
            }

            if (filled($detail)) {
                return Str::limit((string) $detail, 200);
            }
        }

        $text = trim($response->body());

        return $text === ''
            ? __('The courier refused the request.')
            : Str::limit($text, 200);
    }
}

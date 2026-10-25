<?php

namespace App\Couriers\Pathao;

use App\Models\Courier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PathaoClient
{
    private const int TIMEOUT = 10;

    private const string ORDER_PATH = '/aladdin/api/v1/orders';

    private const string CITY_PATH = '/aladdin/api/v1/city-list';

    public function __construct(private readonly PathaoTokenManager $tokens) {}

    /**
     * Create the parcel and read back what the courier gave it.
     *
     * A 200 without a consignment is not a booking: the console says so rather than marking
     * the order shipped on an answer nobody can point at.
     *
     * @param  array<string, mixed>  $payload
     * @return array{consignment_id: string, order_status: string|null, delivery_fee: float|null}
     *
     * @throws PathaoException
     */
    public function createOrder(Courier $courier, array $payload): array
    {
        $json = $this->send($courier, 'post', self::ORDER_PATH, $payload);

        $data = is_array($json['data'] ?? null) ? $json['data'] : [];

        if (blank($data['consignment_id'] ?? null)) {
            throw new PathaoException(
                __('The courier accepted the request but gave no consignment number.'),
                ambiguous: true,
            );
        }

        return [
            'consignment_id' => (string) $data['consignment_id'],
            'order_status' => isset($data['order_status']) ? (string) $data['order_status'] : null,
            'delivery_fee' => isset($data['delivery_fee']) ? (float) $data['delivery_fee'] : null,
        ];
    }

    /**
     * The cities a parcel can be sent to.
     *
     * @return list<array{id: int, name: string}>
     *
     * @throws PathaoException
     */
    public function cities(Courier $courier): array
    {
        return $this->locations($courier, self::CITY_PATH, 'city_id', 'city_name');
    }

    /**
     * The zones inside a city.
     *
     * @return list<array{id: int, name: string}>
     *
     * @throws PathaoException
     */
    public function zones(Courier $courier, int $cityId): array
    {
        return $this->locations($courier, "/aladdin/api/v1/cities/{$cityId}/zone-list", 'zone_id', 'zone_name');
    }

    /**
     * The areas inside a zone. Optional where a zone is required.
     *
     * @return list<array{id: int, name: string}>
     *
     * @throws PathaoException
     */
    public function areas(Courier $courier, int $zoneId): array
    {
        return $this->locations($courier, "/aladdin/api/v1/zones/{$zoneId}/area-list", 'area_id', 'area_name');
    }

    /**
     * @return list<array{id: int, name: string}>
     *
     * @throws PathaoException
     */
    private function locations(Courier $courier, string $path, string $idKey, string $nameKey): array
    {
        $json = $this->send($courier, 'get', $path);

        $rows = $json['data']['data'] ?? null;

        if (! is_array($rows)) {
            throw new PathaoException(__('The courier answered with a list the console cannot read.'));
        }

        $locations = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row[$idKey], $row[$nameKey])) {
                continue;
            }

            $locations[] = [
                'id' => (int) $row[$idKey],
                'name' => trim((string) $row[$nameKey]),
            ];
        }

        return $locations;
    }

    /**
     * One request, with the token renewed once if the courier says it lapsed between the
     * check and the call. Never more than once: a loop on a dead credential is not a login.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws PathaoException
     */
    private function send(Courier $courier, string $method, string $path, array $body = []): array
    {
        $response = $this->request($courier, $method, $path, $this->tokens->token($courier), $body);

        if ($response->status() === 401) {
            $response = $this->request($courier, $method, $path, $this->tokens->token($courier, forceRefresh: true), $body);
        }

        if ($response->failed()) {
            throw new PathaoException(
                $this->message($response),
                ambiguous: $method === 'post' && $response->serverError(),
                status: $response->status(),
            );
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new PathaoException(
                __('The courier answered with something the console cannot read.'),
                ambiguous: $method === 'post',
            );
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>  $body
     *
     * @throws PathaoException
     */
    private function request(Courier $courier, string $method, string $path, string $token, array $body): Response
    {
        $pending = Http::baseUrl((string) $courier->api_base_url)
            ->withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout(self::TIMEOUT);

        try {
            return $method === 'post'
                ? $pending->post($path, $body)
                : $pending->get($path);
        } catch (ConnectionException) {
            throw new PathaoException(
                __('The courier did not answer in time.'),
                ambiguous: $method === 'post',
            );
        }
    }

    /**
     * The shortest useful sentence out of a refusal: the courier's own words when it sent
     * them, and its body when it did not.
     */
    private function message(Response $response): string
    {
        $json = $response->json();

        $detail = is_array($json) ? ($json['message'] ?? $json['errors'] ?? null) : null;

        if (is_array($detail)) {
            $detail = implode(' ', array_map('strval', Arr::flatten($detail)));
        }

        if (filled($detail)) {
            return Str::limit((string) $detail, 200);
        }

        $body = trim($response->body());

        return $body === ''
            ? __('The courier refused the request.')
            : Str::limit($body, 200);
    }
}

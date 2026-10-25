<?php

namespace App\Http\Controllers\Admin;

use App\Couriers\Pathao\PathaoClient;
use App\Couriers\Pathao\PathaoException;
use App\Http\Controllers\Controller;
use App\Models\Courier;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class PathaoLocationController extends Controller
{
    /**
     * Where a list lives, keyed to the courier and the parent it was asked under: a zone
     * list is meaningless without the city it came from.
     */
    private const string CACHE_PREFIX = 'pathao:locations';

    private const int CACHE_HOURS = 24;

    public function __construct(private readonly PathaoClient $client) {}

    /**
     * The cities a parcel can be sent to.
     */
    public function cities(): JsonResponse
    {
        return $this->list(fn (Courier $courier): array => $this->client->cities($courier), 'cities');
    }

    /**
     * The zones inside a city.
     */
    public function zones(int $city): JsonResponse
    {
        return $this->list(
            fn (Courier $courier): array => $this->client->zones($courier, $city),
            "cities:{$city}:zones",
        );
    }

    /**
     * The areas inside a zone, which are optional where a zone is not.
     */
    public function areas(int $zone): JsonResponse
    {
        return $this->list(
            fn (Courier $courier): array => $this->client->areas($courier, $zone),
            "zones:{$zone}:areas",
        );
    }

    /**
     * Read a list through the cache, and say plainly when the courier cannot be asked.
     *
     * @param  callable(Courier): list<array{id: int, name: string}>  $load
     */
    private function list(callable $load, string $key): JsonResponse
    {
        $courier = Courier::query()->where('driver', Courier::DRIVER_PATHAO)->first();

        if ($courier === null || ! $courier->isConfigured()) {
            return response()->json([
                'message' => __('The courier has no API credentials yet.'),
            ], 422);
        }

        try {
            $locations = Cache::remember(
                self::CACHE_PREFIX.':'.$courier->getKey().':'.$key,
                now()->addHours(self::CACHE_HOURS),
                fn (): array => $load($courier),
            );
        } catch (PathaoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        return response()->json(['data' => $locations]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

abstract class ApiController extends Controller
{
    /**
     * A stable envelope for every mobile response.
     *
     * @param  array<string, mixed>  $meta
     */
    protected function ok(mixed $data, array $meta = []): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }

    /**
     * @param  callable(mixed): array<string, mixed>  $map
     */
    protected function page(LengthAwarePaginator $paginator, callable $map): JsonResponse
    {
        return $this->ok(
            collect($paginator->items())->map($map)->values()->all(),
            [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        );
    }

    protected function message(string $message, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }
}

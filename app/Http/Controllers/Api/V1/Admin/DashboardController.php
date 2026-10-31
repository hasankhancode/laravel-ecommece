<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Admin\DashboardController as WebDashboardController;
use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends ApiController
{
    use SerializesAdminData;

    public function __invoke(Request $request): JsonResponse
    {
        $data = app(WebDashboardController::class)->data($request);

        return $this->ok([
            'from' => $data['from'],
            'to' => $data['to'],
            'days' => $data['days'],
            'cards' => $data['cards'],
            'states' => $data['states'],
            'success_rate' => $data['successRate'],
            'chart' => $data['chart'],
            'recent_orders' => collect($data['recentOrders'])->map(fn ($order): array => $this->orderData($order))->values()->all(),
            'best_sellers' => collect($data['bestSellers'])->map(fn (array $row): array => [
                'product' => $row['product'] !== null ? $this->productData($row['product']) : null,
                'sold' => $row['sold'],
            ])->values()->all(),
            'best_categories' => collect($data['bestCategories'])->map(fn (array $row): array => [
                'category' => $row['category'] !== null ? $this->categoryData($row['category']) : null,
                'sold' => $row['sold'],
                'share' => $row['share'],
            ])->values()->all(),
        ]);
    }
}

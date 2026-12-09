<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function __invoke(Request $request): View
    {
        return view('admin.dashboard', $this->data($request));
    }

    /**
     * @return array<string, mixed>
     */
    public function data(Request $request): array
    {
        return $this->dashboardService->buildData(
            (string) $request->query('from', ''),
            (string) $request->query('to', ''),
        );
    }
}

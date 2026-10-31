<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrandingController extends Controller
{
    /**
     * The shop's name and marks, for screens shown before a session exists.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $settings = Setting::current();
        $root = $request->getSchemeAndHttpHost();

        $mark = function (?string $url) use ($root): ?string {
            if ($url === null) {
                return null;
            }

            return $root.(parse_url($url, PHP_URL_PATH) ?: '');
        };

        return response()->json([
            'data' => [
                'site_name' => $settings->site_name,
                'logo_url' => $mark($settings->logoUrl()),
                'favicon_url' => $mark($settings->faviconUrl()),
            ],
        ]);
    }
}

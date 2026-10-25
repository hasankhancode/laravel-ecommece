<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class IndexNowController extends Controller
{
    /**
     * IndexNow proves domain ownership by serving the configured key from the root.
     */
    public function key(string $indexNowKey): Response
    {
        $configured = (string) config('services.indexnow.key');

        abort_if($configured === '' || ! hash_equals($configured, $indexNowKey), 404);

        return response($configured)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}

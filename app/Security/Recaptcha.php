<?php

namespace App\Security;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Google reCAPTCHA v3. It is invisible: the browser returns a score, and the server
 * decides whether the checkout is allowed to continue.
 */
final class Recaptcha
{
    public function enabled(): bool
    {
        $settings = Setting::current();

        return $settings->recaptcha_enabled
            && filled($settings->recaptcha_site_key)
            && filled($settings->recaptcha_secret_key);
    }

    public function siteKey(): ?string
    {
        return $this->enabled() ? Setting::current()->recaptcha_site_key : null;
    }

    public function verify(?string $token, ?string $ip, string $action): bool
    {
        $settings = Setting::current();

        if (! $this->enabled()) {
            return true;
        }

        if (! is_string($token) || trim($token) === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post((string) config('services.recaptcha.verify_url'), [
                    'secret' => $settings->recaptcha_secret_key,
                    'response' => $token,
                    'remoteip' => $ip,
                ]);
        } catch (Throwable $exception) {
            Log::warning('reCAPTCHA verification failed to reach Google.', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        }

        if (! $response->successful()) {
            return false;
        }

        $payload = $response->json();
        $score = (float) ($payload['score'] ?? 0);
        $returnedAction = (string) ($payload['action'] ?? '');

        return ($payload['success'] ?? false) === true
            && $score >= (float) $settings->recaptcha_min_score
            && ($returnedAction === '' || $returnedAction === $action);
    }
}

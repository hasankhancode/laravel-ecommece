<?php

namespace App\Couriers\Pathao;

use App\Models\Courier;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PathaoTokenManager
{
    /**
     * Both grants and the refresh are the same endpoint; only the body differs.
     */
    private const string TOKEN_PATH = '/aladdin/api/v1/issue-token';

    private const int TIMEOUT = 10;

    /**
     * The access token to spend, renewed when it is inside the safety margin.
     *
     * The lock is what keeps two workers from refreshing at once: whoever gets it re-reads
     * the row first, so the second one finds the token the first one just stored. A refresh
     * that is refused may mean the refresh token is dead, so the password grant follows
     * once — and only once.
     *
     * @throws PathaoException
     */
    public function token(Courier $courier, bool $forceRefresh = false): string
    {
        if (! $forceRefresh && $courier->hasUsableToken()) {
            return (string) $courier->access_token;
        }

        try {
            return Cache::lock('pathao-token:'.$courier->getKey(), 15)->block(10, function () use ($courier, $forceRefresh): string {
                $courier->refresh();

                if (! $forceRefresh && $courier->hasUsableToken()) {
                    return (string) $courier->access_token;
                }

                if (filled($courier->refresh_token)) {
                    try {
                        return $this->store($courier, $this->grant($courier, [
                            'grant_type' => 'refresh_token',
                            'refresh_token' => (string) $courier->refresh_token,
                        ]));
                    } catch (PathaoException $exception) {
                        if (! $exception->authFailure()) {
                            throw $exception;
                        }
                    }
                }

                return $this->store($courier, $this->grant($courier, [
                    'grant_type' => 'password',
                    'username' => (string) $courier->username,
                    'password' => (string) $courier->password,
                ]));
            });
        } catch (LockTimeoutException) {
            throw new PathaoException(__('Another request is renewing the courier token. Try again in a moment.'));
        }
    }

    /**
     * Ask for a token and read it defensively.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws PathaoException
     */
    private function grant(Courier $courier, array $body): array
    {
        $response = Http::baseUrl((string) $courier->api_base_url)
            ->acceptJson()
            ->asJson()
            ->timeout(self::TIMEOUT)
            ->post(self::TOKEN_PATH, $body + [
                'client_id' => (string) $courier->client_id,
                'client_secret' => (string) $courier->client_secret,
            ]);

        if ($response->failed()) {
            throw new PathaoException(
                __('The courier refused the credentials.'),
                status: $response->status(),
            );
        }

        $json = $response->json();

        if (! is_array($json) || blank($json['access_token'] ?? null)) {
            throw new PathaoException(__('The courier answered without a token.'));
        }

        return $json;
    }

    /**
     * Save the pair with the moment it lapses, and hand back the access token.
     *
     * @param  array<string, mixed>  $json
     */
    private function store(Courier $courier, array $json): string
    {
        $courier->forceFill([
            'access_token' => (string) $json['access_token'],
            // The courier may hand back a new refresh token; keep the returned one.
            'refresh_token' => (string) ($json['refresh_token'] ?? $courier->refresh_token),
            'token_expires_at' => now()->addSeconds((int) ($json['expires_in'] ?? 432000)),
        ])->save();

        return (string) $json['access_token'];
    }
}

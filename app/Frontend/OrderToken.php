<?php

namespace App\Frontend;

use App\Models\Order;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * The thank-you page's only key: an encrypted order id, made URL-safe so it can sit in
 * a slug. No account is needed, refresh works, and a guessed or edited token fails.
 */
final class OrderToken
{
    public static function for(Order $order): string
    {
        return rtrim(strtr(base64_encode(Crypt::encryptString((string) $order->getKey())), '+/', '-_'), '=');
    }

    public static function orderId(string $token): ?int
    {
        $payload = strtr($token, '-_', '+/');
        $padding = strlen($payload) % 4;

        if ($padding !== 0) {
            $payload .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($payload, true);

        if ($decoded === false) {
            return null;
        }

        try {
            $id = Crypt::decryptString($decoded);
        } catch (DecryptException) {
            return null;
        }

        return ctype_digit($id) ? (int) $id : null;
    }
}

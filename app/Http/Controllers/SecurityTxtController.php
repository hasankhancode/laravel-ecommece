<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Response;

class SecurityTxtController extends Controller
{
    /**
     * RFC 9116 contact details for anyone reporting a vulnerability.
     */
    public function __invoke(): Response
    {
        $email = Setting::current()->contact_email ?: config('mail.from.address');
        $contact = str_starts_with((string) $email, 'mailto:')
            ? (string) $email
            : 'mailto:'.$email;

        $lines = [
            'Contact: '.$contact,
            'Expires: '.now()->addYear()->toIso8601String(),
            'Preferred-Languages: en, bn',
            'Canonical: '.route('security.txt'),
        ];

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}

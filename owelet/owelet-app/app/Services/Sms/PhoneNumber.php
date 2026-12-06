<?php

namespace App\Services\Sms;

/** Turns what people type ("0917 123-4567", "+63 917 ...") into the 63XXXXXXXXXX form SMS gateways expect. */
class PhoneNumber
{
    /** @return string|null  e.g. "639171234567", or null if it is not a valid Philippine mobile number */
    public static function normalize(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);

        if (preg_match('/^09\d{9}$/', $digits)) {
            $digits = '63' . substr($digits, 1);
        } elseif (preg_match('/^9\d{9}$/', $digits)) {
            $digits = '63' . $digits;
        }

        return preg_match('/^639\d{9}$/', $digits) ? $digits : null;
    }
}

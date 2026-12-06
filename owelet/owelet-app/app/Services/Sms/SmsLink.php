<?php

namespace App\Services\Sms;

class SmsLink
{
    public static function url(string $normalizedPhone, string $message, string $device): string
    {
        $separator = $device === 'iphone' ? '&' : '?';

        return 'sms:+' . $normalizedPhone . $separator . 'body=' . rawurlencode($message);
    }

    /** 'iphone' or 'android'. The phone in the owner's hand wins; otherwise what the saved number says. */
    public static function device(?string $userAgent, ?string $profileDevice): string
    {
        $ua = (string) $userAgent;

        if (preg_match('/iPhone|iPad|iPod/i', $ua)) {
            return 'iphone';
        }
        if (stripos($ua, 'Android') !== false) {
            return 'android';
        }

        return $profileDevice === 'iphone' ? 'iphone' : 'android';
    }
}

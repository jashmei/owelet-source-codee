<?php

namespace App\Services\Sms;

class SmsLength
{
    /** Characters that count double even in a plain message. */
    private const DOUBLE = ['{', '}', '[', ']', '~', '^', '\\', '|', '€'];

    public static function isPlain(string $message): bool
    {
        // Printable ASCII, new lines, and the euro sign (which is in the GSM extension table).
        return (bool) preg_match('/^[\x20-\x7E\r\n€]*$/u', $message);
    }

    /** @return array{chars:int, segments:int, per_text:int, plain:bool} */
    public static function measure(string $message): array
    {
        $plain = self::isPlain($message);

        if ($plain) {
            $chars = mb_strlen($message);
            foreach (self::DOUBLE as $d) {
                $chars += mb_substr_count($message, $d);
            }
            $single = 160;
            $multi  = 153;
        } else {
            $chars  = mb_strlen($message);
            $single = 70;
            $multi  = 67;
        }

        $segments = $chars === 0 ? 1 : ($chars <= $single ? 1 : (int) ceil($chars / $multi));

        return ['chars' => $chars, 'segments' => $segments, 'per_text' => $chars <= $single ? $single : $multi, 'plain' => $plain];
    }

    public static function segments(string $message): int
    {
        return self::measure($message)['segments'];
    }
}

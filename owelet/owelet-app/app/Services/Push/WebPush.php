<?php

namespace App\Services\Push;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebPush
{
    private ?array $keys = null;

    public function supported(): bool
    {
        return function_exists('openssl_pkey_derive')
            && function_exists('hash_hkdf')
            && in_array('aes-128-gcm', openssl_get_cipher_methods(), true);
    }

    public static function b64u(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function unb64u(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/') . str_repeat('=', (4 - strlen($text) % 4) % 4));
    }

    /* ---------------- keys (made once, kept in the database) ---------------- */

    /** @return array{private:string, public:string}  private = PEM, public = base64url of the 65-byte point */
    public function keys(): array
    {
        if ($this->keys !== null) {
            return $this->keys;
        }

        $read = fn () => json_decode((string) DB::table('push_config')->where('name', 'vapid')->value('value'), true);
        $row = $read();

        if (!is_array($row) || empty($row['private']) || empty($row['public'])) {
            $key = $this->generateKey();
            DB::table('push_config')->insertOrIgnore([
                'name'  => 'vapid',
                'value' => json_encode(['private' => $key['pem'], 'public' => self::b64u($key['public'])]),
            ]);
            $row = $read();   // if two requests raced, everybody uses the one that was stored first
        }

        return $this->keys = ['private' => $row['private'], 'public' => $row['public']];
    }

    public function publicKey(): string
    {
        return $this->keys()['public'];
    }

    /** @return array{pem:string, public:string} */
    private function generateKey(): array
    {
        $res = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($res === false) {
            throw new \RuntimeException('OpenSSL could not create a push key.');
        }
        $details = openssl_pkey_get_details($res);
        openssl_pkey_export($res, $pem);

        return ['pem' => $pem, 'public' => $this->rawPublic($details)];
    }

    private function rawPublic(array $details): string
    {
        return "\x04"
            . str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT)
            . str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
    }

    /* ---------------- encryption (RFC 8291) ---------------- */

    private static function publicPem(string $raw65): string
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw65;

        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function privatePem(string $raw32, string $raw65): string
    {
        $der = hex2bin('30770201010420') . $raw32 . hex2bin('a00a06082a8648ce3d030107a144034200') . $raw65;

        return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
    }

    public function encrypt(string $payload, string $uaPublic, string $authSecret, ?array $fixed = null): string
    {
        if (strlen($uaPublic) !== 65 || $uaPublic[0] !== "\x04" || $authSecret === '') {
            throw new \InvalidArgumentException('Bad push subscription keys.');
        }

        if ($fixed !== null) {
            $local = openssl_pkey_get_private(self::privatePem($fixed['private'], $fixed['public']));
            $asPublic = $fixed['public'];
            $salt = $fixed['salt'];
        } else {
            $local = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
            $asPublic = $this->rawPublic(openssl_pkey_get_details($local));
            $salt = random_bytes(16);
        }

        $peer = openssl_pkey_get_public(self::publicPem($uaPublic));
        $secret = openssl_pkey_derive($peer, $local, 32);
        if ($secret === false) {
            throw new \RuntimeException('Could not agree on a push key.');
        }

        $ikm   = hash_hkdf('sha256', $secret, 32, "WebPush: info\0" . $uaPublic . $asPublic, $authSecret);
        $cek   = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

        $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($cipher === false) {
            throw new \RuntimeException('Could not encrypt the push message.');
        }

        return $salt . pack('N', 4096) . chr(65) . $asPublic . $cipher . $tag;
    }

    /** Runs the encryption on the public RFC 8291 example and compares it with the published answer. */
    public function selfTest(): bool
    {
        $body = $this->encrypt(
            'When I grow up, I want to be a watermelon',
            self::unb64u('BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4'),
            self::unb64u('BTBZMqHH6r4Tts7J_aSIgg'),
            [
                'private' => self::unb64u('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw'),
                'public'  => self::unb64u('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8'),
                'salt'    => self::unb64u('DGv6ra1nlYgDCS1FRnbzlw'),
            ]
        );

        return self::b64u($body) === 'DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN';
    }

    /* ---------------- VAPID (RFC 8292) ---------------- */

    private function subject(): string
    {
        $subject = (string) config('push.subject');
        if ($subject !== '') {
            return $subject;
        }
        $url = (string) config('app.url');

        return str_starts_with($url, 'https://') ? $url : 'mailto:admin@example.com';
    }

    private function authorization(string $endpoint): string
    {
        $parts = parse_url($endpoint);
        $aud = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');

        $head = self::b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64u(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => $this->subject()]));

        $keys = $this->keys();
        if (!openssl_sign("$head.$claims", $der, $keys['private'], OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Could not sign the push request.');
        }

        return 'vapid t=' . "$head.$claims." . self::b64u(self::derToRaw($der)) . ', k=' . $keys['public'];
    }

    /** OpenSSL gives an ASN.1 signature; JWT wants the plain 64 bytes r||s. */
    private static function derToRaw(string $der): string
    {
        $pos = 2;
        if ((ord($der[1]) & 0x80) !== 0) {
            $pos = 2 + (ord($der[1]) & 0x7f);
        }
        $pos++;                                   // 0x02
        $rLen = ord($der[$pos++]);
        $r = substr($der, $pos, $rLen);
        $pos += $rLen + 1;                        // skip r, then 0x02
        $sLen = ord($der[$pos++]);
        $s = substr($der, $pos, $sLen);

        return str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT) . str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    }

    /* ---------------- sending ---------------- */

    public function send(array $subscription, array $payload): array
    {
        try {
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $body = $this->encrypt($json, self::unb64u($subscription['p256dh']), self::unb64u($subscription['auth']));

            $response = Http::timeout(8)->connectTimeout(5)
                ->withHeaders([
                    'Authorization'    => $this->authorization($subscription['endpoint']),
                    'Content-Encoding' => 'aes128gcm',
                    'TTL'              => '86400',
                    'Urgency'          => 'high',
                ])
                ->withBody($body, 'application/octet-stream')
                ->post($subscription['endpoint']);

            $status = $response->status();
        } catch (\Throwable $e) {
            Log::warning('Web push failed: ' . $e->getMessage());

            return ['ok' => false, 'gone' => false, 'status' => 0];
        }

        if ($status >= 400 && !in_array($status, [404, 410], true)) {
            Log::warning("Web push refused with HTTP $status");
        }

        return ['ok' => $status >= 200 && $status < 300, 'gone' => in_array($status, [404, 410], true), 'status' => $status];
    }
}

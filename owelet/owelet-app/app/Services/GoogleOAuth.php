<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GoogleOAuth
{
    private const AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public function configured(): bool
    {
        return (string) config('services.google.client_id') !== '' && (string) config('services.google.client_secret') !== '';
    }

    public function redirectUri(): string
    {
        $custom = (string) config('services.google.redirect');

        return $custom !== '' ? $custom : route('auth.google.callback');
    }

    public function authUrl(string $state, string $nonce): string
    {
        return self::AUTH_URL . '?' . http_build_query([
            'client_id'     => config('services.google.client_id'),
            'redirect_uri'  => $this->redirectUri(),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'nonce'         => $nonce,
            'prompt'        => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** Trade the one-time code for the person's verified Google profile. */
    public function profileFromCode(string $code, string $nonce): array
    {
        try {
            $response = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
                'code'          => $code,
                'client_id'     => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri'  => $this->redirectUri(),
                'grant_type'    => 'authorization_code',
            ]);
        } catch (\Throwable $e) {
            report($e);
            throw new \RuntimeException('Could not reach Google. Please try again in a moment.');
        }

        if (!$response->successful() || !is_string($response->json('id_token'))) {
            report(new \RuntimeException('Google token exchange failed: ' . $response->status() . ' ' . $response->body()));
            throw new \RuntimeException('Google did not accept the sign-in. Please try again.');
        }

        $claims = $this->decode((string) $response->json('id_token'));

        $issuerOk = in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true);
        $audOk    = ($claims['aud'] ?? null) === config('services.google.client_id');
        $fresh    = (int) ($claims['exp'] ?? 0) > time();
        $nonceOk  = isset($claims['nonce']) && hash_equals($nonce, (string) $claims['nonce']);

        if (!$issuerOk || !$audOk || !$fresh || !$nonceOk) {
            throw new \RuntimeException('The Google sign-in could not be verified. Please try again.');
        }

        $verified = $claims['email_verified'] ?? false;
        if (empty($claims['sub']) || empty($claims['email']) || !($verified === true || $verified === 'true')) {
            throw new \RuntimeException('Your Google email is not verified, so it cannot be used to sign in.');
        }

        return [
            'sub'     => (string) $claims['sub'],
            'email'   => strtolower((string) $claims['email']),
            'name'    => trim((string) ($claims['name'] ?? '')),
            'picture' => (string) ($claims['picture'] ?? ''),
        ];
    }

    /** @return array<string, mixed> the payload of a JWT */
    private function decode(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new \RuntimeException('The Google sign-in could not be verified. Please try again.');
        }

        $json = base64_decode(strtr($parts[1], '-_', '+/'), true);
        $data = is_string($json) ? json_decode($json, true) : null;

        if (!is_array($data)) {
            throw new \RuntimeException('The Google sign-in could not be verified. Please try again.');
        }

        return $data;
    }
}

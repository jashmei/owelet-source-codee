<?php

namespace App\Services;

use App\Models\ClaudeAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Small wrapper around the Claude Messages API. Every real response goes through ClaudeTokenMonitor, so the
 * tracked usage is exactly what the API reported. Never throws; returns ['ok' => bool, ...].
 * The API key is only ever sent as the x-api-key header: never logged, never put in a returned message.
 */
class ClaudeApiClient
{
    public function __construct(private ClaudeTokenMonitor $monitor)
    {
    }

    public function message(ClaudeAccount $account, array $messages, ?string $system = null, ?int $maxTokens = null, ?string $model = null): array
    {
        if ($account->status === ClaudeAccount::STATUS_EXHAUSTED) {
            return $this->fail(null, 'This Claude account has used up its token quota.');
        }

        $payload = [
            'model'      => $model ?: (string) config('claude.model'),
            'max_tokens' => $maxTokens ?: (int) config('claude.max_tokens'),
            'messages'   => $messages,
        ];
        if ($system !== null && $system !== '') {
            $payload['system'] = $system;
        }

        try {
            $response = $this->http((string) $account->api_key)->post('/v1/messages', $payload);
        } catch (Throwable $e) {
            Log::warning('Claude API request failed to connect.', ['claude_account_id' => $account->id]);
            return $this->fail(null, 'Could not reach the Claude API.');
        }

        if (!$response->successful()) {
            return $this->fail($response->status(), $this->errorText($response->json('error.message'), (string) $account->api_key) ?? 'The Claude API returned an error.');
        }

        // Only what the API really reported is recorded; a reply with no usage block records nothing.
        $usage = $response->json('usage');
        $usage = is_array($usage) ? $usage : null;
        try {
            $this->monitor->record($account, $usage);
        } catch (Throwable $e) {
            // The reply is still returned, but say exactly what was not counted so it can be fixed by hand.
            Log::error('Claude usage could not be saved.', ['claude_account_id' => $account->id, 'usage' => $usage, 'error' => $e->getMessage()]);
        }

        $text = '';
        foreach ((array) $response->json('content', []) as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= (string) ($block['text'] ?? '');
            }
        }

        return ['ok' => true, 'text' => $text, 'usage' => $usage, 'status' => $response->status(), 'error' => null];
    }

    /**
     * Checks a key with a free request (list models), so no tokens are used.
     * valid = true (accepted), false (rejected), null (could not tell - network/server problem; do NOT activate).
     *
     * @return array{valid:?bool, reason:string}
     */
    public function validateKey(string $apiKey): array
    {
        try {
            $response = $this->http($apiKey)->get('/v1/models', ['limit' => 1]);
        } catch (Throwable $e) {
            return ['valid' => null, 'reason' => 'Could not reach the Claude API to check the key.'];
        }

        if ($response->successful()) {
            return ['valid' => true, 'reason' => 'Key accepted.'];
        }
        if (in_array($response->status(), [401, 403], true)) {
            return ['valid' => false, 'reason' => 'The Claude API rejected this key.'];
        }

        return ['valid' => null, 'reason' => 'The Claude API could not confirm the key right now (status ' . $response->status() . ').'];
    }

    private function http(string $apiKey)
    {
        return Http::baseUrl(rtrim((string) config('claude.api_base'), '/'))
            ->timeout((int) config('claude.timeout', 30))
            ->acceptJson()
            ->withHeaders([
                'x-api-key'         => $apiKey,
                'anthropic-version' => (string) config('claude.api_version'),
            ]);
    }

    private function errorText(mixed $message, string $apiKey): ?string
    {
        if (!is_string($message) || $message === '') {
            return null;
        }
        if ($apiKey !== '') {
            $message = str_replace($apiKey, '[redacted]', $message);
        }

        return mb_substr($message, 0, 200);
    }

    private function fail(?int $status, string $error): array
    {
        return ['ok' => false, 'text' => null, 'usage' => null, 'status' => $status, 'error' => $error];
    }
}

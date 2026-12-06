<?php

namespace App\Services\Sms;

use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;
use Throwable;

class SmsGateway
{
    public function driver(): string
    {
        return (string) config('sms.driver', 'log');
    }

    /** True when a real provider is chosen AND that provider's own key is present. */
    public function enabled(): bool
    {
        return match ($this->driver()) {
            'iprog'     => (string) config('sms.iprog.api_token') !== '',
            'semaphore' => (string) config('sms.semaphore.key') !== '',
            default     => false,
        };
    }

    /** Name written on a message as "sent from". */
    public function providerName(): string
    {
        return match ($this->driver()) {
            'iprog'     => 'IPROG SMS',
            'semaphore' => 'Semaphore',
            default     => 'SMS service',
        };
    }

    /** Cost of one text through the service, or null when the owner has not said. */
    public function costPerText(): ?string
    {
        $rate = config('sms.gateway_rate');

        return ($rate === null || $rate === '' || !is_numeric($rate)) ? null : number_format((float) $rate, 2, '.', '');
    }

    /** Sends one log row. Returns true on success. Never throws. */
    public function send(SmsLog $log): bool
    {
        if ($log->isSent()) {
            return true;   // never text the same row twice
        }
        if (!$log->canBeSent() || !$this->enabled()) {
            return false;  // skipped / cancelled rows are never sent; with no provider the row stays as it is
        }

        if ($why = $log->settledReason()) {
            $log->forceFill(['status' => SmsLog::SKIPPED, 'status_note' => $why, 'dedupe_key' => null])->save();
            return false;
        }

        $number = PhoneNumber::normalize($log->phone);
        if ($number === null) {
            return $this->fail($log, 'Invalid phone number: not a Philippine mobile number, so nothing was sent.', false);
        }

        try {
            $res = $this->driver() === 'iprog' ? $this->viaIprog($number, $log->message) : $this->viaSemaphore($number, $log->message);

            $body = mb_substr((string) $res->body(), 0, 1000);

            if ($res->successful() && $this->accepted($res->json())) {
                $log->forceFill([
                    'status'            => SmsLog::SENT,
                    'method'            => SmsLog::METHOD_GATEWAY,
                    'attempts'          => $log->attempts + 1,
                    'provider_response' => $body,
                    'failure_reason'    => null,
                    'sent_at'           => now(),
                    'confirmed_at'      => now(),
                    'sms_profile_id'    => null,
                    'sender_phone'      => null,
                    'sender_label'      => $this->providerName(),
                    'unit_cost'         => $log->unit_cost ?? $this->costPerText(),
                ])->save();

                return true;
            }

            $reason = $res->successful() ? 'The SMS service did not accept the message: ' . $body : 'HTTP ' . $res->status() . ': ' . $body;

            return $this->fail($log, $reason);
        } catch (Throwable $e) {
            $reason = 'Error: ' . mb_substr($e->getMessage(), 0, 500);

            return $this->fail($log, $reason);
        }
    }

    private function viaSemaphore(string $number, string $message)
    {
        $payload = ['apikey' => config('sms.semaphore.key'), 'number' => $number, 'message' => $message];
        if ($name = config('sms.semaphore.sender_name')) {
            $payload['sendername'] = $name;
        }

        return Http::asForm()->timeout((int) config('sms.semaphore.timeout', 15))
            ->post(config('sms.semaphore.url', 'https://api.semaphore.co/api/v4/messages'), $payload);
    }

    private function viaIprog(string $number, string $message)
    {
        return Http::timeout(15)->post(config('sms.iprog.endpoint', 'https://www.iprogsms.com/api/v1/sms_messages'), [
            'api_token'    => config('sms.iprog.api_token'),
            'phone_number' => $number,
            'message'      => $message,
        ]);
    }

    /** Did the provider really accept it? An empty or error reply is NOT a success. */
    private function accepted($json): bool
    {
        if (!is_array($json) || $json === []) {
            return false;
        }

        // Semaphore: a list of messages, each with a message_id. IPROG: one object.
        $first = array_is_list($json) ? ($json[0] ?? null) : $json;
        if (!is_array($first) || isset($first['error']) || isset($json['error'])) {
            return false;
        }
        if (in_array(strtolower((string) ($first['status'] ?? '')), ['failed', 'refused', 'error'], true)) {
            return false;
        }

        return isset($first['message_id']) || ($first['success'] ?? null) === true;
    }

    private function fail(SmsLog $log, string $reason, bool $countAttempt = true): bool
    {
        $log->forceFill([
            'status'            => SmsLog::FAILED,
            'failure_reason'    => mb_substr($reason, 0, 255),
            'provider_response' => mb_substr($reason, 0, 1000),
            'attempts'          => $log->attempts + ($countAttempt ? 1 : 0),
            'dedupe_key'        => null,   // gives the key back so a fresh reminder can be made
        ])->save();

        return false;
    }
}

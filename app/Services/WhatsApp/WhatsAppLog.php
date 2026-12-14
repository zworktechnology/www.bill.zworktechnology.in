<?php

namespace App\Services\WhatsApp;

use App\Models\User;
use App\Models\WhatsAppMessage;
use Throwable;

/**
 * Sends through the OtpSender and writes one row per attempt to the WhatsApp
 * log. Never stores the code or the link token.
 */
class WhatsAppLog
{
    /**
     * @template T
     *
     * @param  callable(): ?string  $send  returns the provider message id
     *
     * @throws WhatsAppDeliveryException
     */
    public function attempt(User $user, string $purpose, string $msisdn, ?string $ip, callable $send): ?string
    {
        $row = ['user_id' => $user->id, 'purpose' => $purpose, 'recipient' => $msisdn, 'driver' => (string) config('services.whatsapp.driver'), 'ip_address' => $ip];

        try {
            $messageId = $send();
        } catch (WhatsAppDeliveryException $e) {
            $this->write($row + ['status' => WhatsAppMessage::FAILED, 'http_status' => $e->httpStatus, 'error' => mb_substr(trim($e->getMessage().' '.$e->detail), 0, 500)]);

            throw $e;
        }

        $this->write($row + ['status' => WhatsAppMessage::SENT, 'provider_message_id' => $messageId]);

        return $messageId;
    }

    private function write(array $row): void
    {
        try {
            WhatsAppMessage::create($row);
        } catch (Throwable $e) {
            // The log must never stop a message from being delivered.
            report($e);
        }
    }
}

<?php

namespace App\Modules\Communication\Services\Channels;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Outbound WhatsApp — the phase-1 value channel.
 *
 * Deliverability rules live here (opt-out, missing phone), never in the business
 * layer. The "log" driver is the safe default (no external call); the "meta"
 * driver (Meta WhatsApp Cloud API) is wired once credentials are configured — at
 * which point the actual HTTP call should be dispatched to a queue job so a bulk
 * send never blocks the worker on a single slow request.
 */
class WhatsAppChannel implements NotificationChannel
{
    public function key(): string
    {
        return 'whatsapp';
    }

    public function isEnabled(): bool
    {
        return (bool) config('communication.whatsapp.enabled', false);
    }

    public function send(User $user, string $type, array $payload): void
    {
        // Deliverability gate — consent + reachability.
        if ($user->whatsapp_opt_out || empty($user->phone)) {
            return;
        }

        $message = trim(($payload['title'] ?? '') . "\n" . ($payload['body'] ?? ''));

        match (config('communication.whatsapp.driver', 'log')) {
            'meta'  => $this->sendViaMeta($user, $type, $message),
            default => Log::info('[whatsapp:log] outbound notification', [
                'to'      => $user->phone,
                'type'    => $type,
                'message' => $message,
            ]),
        };
    }

    /**
     * Meta WhatsApp Cloud API. Intentionally not implemented until real
     * credentials exist; logged as a warning so a misconfiguration is visible
     * rather than silently swallowed.
     */
    private function sendViaMeta(User $user, string $type, string $message): void
    {
        Log::warning('[whatsapp:meta] driver selected but not yet wired', [
            'to'   => $user->phone,
            'type' => $type,
        ]);
        // TODO(phase-1b): dispatch SendWhatsAppMessage job → Meta Cloud API
        // using config('communication.whatsapp.token' / '.phone_id').
    }
}

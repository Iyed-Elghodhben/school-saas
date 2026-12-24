<?php

namespace App\Modules\Communication\Services\Channels;

use App\Models\User;

/**
 * A delivery channel for a notification (in-app, WhatsApp, SMS, mail…).
 *
 * Implementations are listed in config/communication.php and resolved by
 * NotificationService. Each channel owns its own enablement and deliverability
 * rules (opt-out, missing phone…) so the business layer never deals with them.
 */
interface NotificationChannel
{
    /** Stable key, e.g. "in_app", "whatsapp". */
    public function key(): string;

    /** Whether this channel is active for the current environment/school. */
    public function isEnabled(): bool;

    /**
     * Deliver one notification to one user.
     *
     * @param array{title:string, body?:?string, data?:?array} $payload
     */
    public function send(User $user, string $type, array $payload): void;
}

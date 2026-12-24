<?php

namespace App\Modules\Communication\Services\Channels;

use App\Models\User;
use App\Modules\Communication\Models\AppNotification;

/**
 * Persists the notification in-app. Always enabled: even in the WhatsApp-first
 * phase it serves as the durable trace / fallback. The in-app inbox UI exposing
 * these records is a later phase, but the rows are written from day one.
 */
class InAppChannel implements NotificationChannel
{
    public function key(): string
    {
        return 'in_app';
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function send(User $user, string $type, array $payload): void
    {
        AppNotification::create([
            // Use the recipient's own school_id so this works off-request (queue).
            'school_id' => $user->school_id,
            'user_id'   => $user->id,
            'type'      => $type,
            'title'     => $payload['title'] ?? '',
            'body'      => $payload['body'] ?? null,
            'data'      => $payload['data'] ?? null,
        ]);
    }
}

<?php

namespace App\Modules\Communication\Services;

use App\Models\User;
use App\Modules\Communication\Models\AppNotification;
use App\Modules\Communication\Services\Channels\NotificationChannel;
use App\Modules\Enrollment\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Central notification entry point. Fans a notification out to every enabled
 * channel (config/communication.php) and owns the in-app read model.
 *
 * Callers decide async-ness: event listeners are ShouldQueue and announcement
 * fan-out is dispatched as a job, so notify() itself stays simple and runs in a
 * worker for bulk sends.
 */
class NotificationService
{
    /** @var array<int, NotificationChannel> */
    private array $channels;

    public function __construct()
    {
        $this->channels = array_map(
            fn (string $class): NotificationChannel => app($class),
            config('communication.channels', []),
        );
    }

    /**
     * Deliver a notification to one or many users across all enabled channels.
     *
     * @param User|Collection<int, User>                     $recipients
     * @param array{title:string, body?:?string, data?:?array} $payload
     */
    public function notify(User|Collection $recipients, string $type, array $payload): void
    {
        $users = $recipients instanceof User ? collect([$recipients]) : $recipients;

        foreach ($users as $user) {
            foreach ($this->channels as $channel) {
                if ($channel->isEnabled()) {
                    $channel->send($user, $type, $payload);
                }
            }
        }
    }

    /**
     * Convenience for event listeners: notify every parent linked to a student.
     * Tenant-safe without a bound school scope — parents are reached through the
     * student_parents pivot and each in-app row uses the parent's own school_id.
     *
     * @param array{title:string, body?:?string, data?:?array} $payload
     */
    public function notifyStudentParents(Student $student, string $type, array $payload): void
    {
        $parents = $student->parentUsers()->get();

        if ($parents->isNotEmpty()) {
            $this->notify($parents, $type, $payload);
        }
    }

    // ── In-app read model ──────────────────────────────────────────────────────

    public function listForUser(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return AppNotification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function unreadCount(User $user): int
    {
        return AppNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    public function markRead(int $id, User $user): void
    {
        AppNotification::where('user_id', $user->id)
            ->findOrFail($id)
            ->markRead();
    }

    public function markAllRead(User $user): void
    {
        AppNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}

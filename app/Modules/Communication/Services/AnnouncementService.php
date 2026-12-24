<?php

namespace App\Modules\Communication\Services;

use App\Models\User;
use App\Modules\Communication\Models\Announcement;
use App\Modules\Communication\Models\AnnouncementRecipient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AnnouncementService
{
    public function __construct(
        private readonly AudienceResolver $audience,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Publish an announcement: persist it + its recipient rows (atomic), then
     * fan out notifications. Recipients are resolved *before* the transaction
     * (read-only) and notified *after* it commits, so no external channel I/O
     * happens while the DB transaction is held open.
     */
    public function create(array $data): Announcement
    {
        $recipients = $this->audience->resolve(
            $data['audience_type'],
            $data['audience_ref'] ?? null,
        );

        $announcement = DB::transaction(function () use ($data, $recipients) {
            $announcement = Announcement::create([
                'school_id'     => app('current_school_id'),
                'author_id'     => auth()->id(),
                'title'         => $data['title'],
                'body'          => $data['body'],
                'audience_type' => $data['audience_type'],
                'audience_ref'  => $data['audience_ref'] ?? null,
                'published_at'  => now(),
            ]);

            if ($recipients->isNotEmpty()) {
                AnnouncementRecipient::insert(
                    $recipients->map(fn (User $u) => [
                        'announcement_id' => $announcement->id,
                        'user_id'         => $u->id,
                        'read_at'         => null,
                    ])->all(),
                );
            }

            return $announcement;
        });

        $this->notifications->notify($recipients, 'announcement', [
            'title' => $announcement->title,
            'body'  => $announcement->body,
            'data'  => ['announcement_id' => $announcement->id],
        ]);

        return $announcement->load('author:id,name');
    }

    public function listForAuthor(int $perPage = 15): LengthAwarePaginator
    {
        return Announcement::with('author:id,name')
            ->withCount('recipients')
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    public function find(int $id): Announcement
    {
        return Announcement::with('author:id,name')->findOrFail($id);
    }

    public function markRead(int $announcementId, User $user): void
    {
        AnnouncementRecipient::where('announcement_id', $announcementId)
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}

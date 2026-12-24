<?php

namespace App\Modules\Communication\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot between an announcement and each resolved recipient + read state.
 * No `school_id`: tenant isolation is inherited from the (scoped) parent
 * Announcement — reads always go through the announcement relation.
 */
class AnnouncementRecipient extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'announcement_id', 'user_id', 'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

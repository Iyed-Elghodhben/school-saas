<?php

namespace App\Modules\Academic\Models;

use App\Models\User;
use Database\Factories\RoomBookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomBooking extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): RoomBookingFactory
    {
        return RoomBookingFactory::new();
    }

    protected $fillable = [
        'school_id', 'room_id', 'booked_by',
        'title', 'date', 'start_time', 'end_time', 'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('school_id', app('current_school_id'));
            }
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }
}

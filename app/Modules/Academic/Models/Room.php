<?php

namespace App\Modules\Academic\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): RoomFactory
    {
        return RoomFactory::new();
    }

    protected $fillable = [
        'school_id', 'name', 'type', 'capacity', 'equipment', 'is_available',
    ];

    protected $casts = [
        'capacity'     => 'integer',
        'is_available' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('school_id', app('current_school_id'));
            }
        });
    }

    public function timetableSlots(): HasMany
    {
        return $this->hasMany(TimetableSlot::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class);
    }
}

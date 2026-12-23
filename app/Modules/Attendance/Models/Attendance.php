<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Academic\Models\TimetableSlot;
use App\Modules\Enrollment\Models\Student;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected static function newFactory(): AttendanceFactory
    {
        return AttendanceFactory::new();
    }

    protected $fillable = [
        'school_id', 'timetable_slot_id', 'student_id',
        'date', 'status', 'justified', 'reason', 'validated_by',
    ];

    protected $casts = [
        'date'      => 'date',
        'justified' => 'boolean',
    ];

    public const STATUSES = ['present', 'absent', 'late', 'early_departure'];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('attendances.school_id', app('current_school_id'));
            }
        });
    }

    public function timetableSlot(): BelongsTo
    {
        return $this->belongsTo(TimetableSlot::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}

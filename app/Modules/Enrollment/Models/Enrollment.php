<?php

namespace App\Modules\Enrollment\Models;

use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): EnrollmentFactory
    {
        return EnrollmentFactory::new();
    }

    protected $fillable = [
        'school_id', 'student_id', 'academic_year_id',
        'status', 'enrollment_date', 'notes',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('school_id', app('current_school_id'));
            }
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}

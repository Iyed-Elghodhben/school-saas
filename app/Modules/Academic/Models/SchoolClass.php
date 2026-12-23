<?php

namespace App\Modules\Academic\Models;

use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Student;
use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SchoolClass extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'school_classes';

    protected static function newFactory(): SchoolClassFactory
    {
        return SchoolClassFactory::new();
    }

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'level',
        'section',
        'name',
        'name_ar',
        'max_capacity',
    ];

    protected $casts = [
        'max_capacity' => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('school_id', app('current_school_id'));
            }
        });
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'class_students', 'school_class_id', 'student_id')
                    ->withPivot('academic_year_id', 'assigned_at')
                    ->withTimestamps();
    }

    public function studentCount(): int
    {
        return $this->students()->count();
    }
}

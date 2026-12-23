<?php

namespace App\Modules\Grades\Models;

use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Student;
use Database\Factories\ReportCardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCard extends Model
{
    use HasFactory;

    protected static function newFactory(): ReportCardFactory
    {
        return ReportCardFactory::new();
    }

    protected $fillable = [
        'school_id', 'academic_year_id', 'student_id', 'trimester',
        'grade_data', 'generated_at', 'published_at',
    ];

    protected $casts = [
        'trimester'    => 'integer',
        'grade_data'   => 'array',
        'generated_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('school_id', app('current_school_id'));
            }
        });
    }

    public function student(): BelongsTo      { return $this->belongsTo(Student::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
}

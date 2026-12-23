<?php

namespace App\Modules\Grades\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\School\Models\Subject;
use Database\Factories\ExamFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): ExamFactory
    {
        return ExamFactory::new();
    }

    protected $fillable = [
        'school_id', 'academic_year_id', 'school_class_id', 'subject_id',
        'exam_type_id', 'teacher_id', 'name', 'date', 'trimester',
        'coefficient', 'max_score',
    ];

    protected $casts = [
        'date'        => 'date',
        'trimester'   => 'integer',
        'coefficient' => 'float',
        'max_score'   => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('school_id', app('current_school_id'));
            }
        });
    }

    public function academicYear(): BelongsTo  { return $this->belongsTo(AcademicYear::class); }
    public function schoolClass(): BelongsTo   { return $this->belongsTo(SchoolClass::class); }
    public function subject(): BelongsTo       { return $this->belongsTo(Subject::class); }
    public function examType(): BelongsTo      { return $this->belongsTo(ExamType::class); }
    public function teacher(): BelongsTo       { return $this->belongsTo(User::class, 'teacher_id'); }
    public function grades(): HasMany          { return $this->hasMany(Grade::class); }
}

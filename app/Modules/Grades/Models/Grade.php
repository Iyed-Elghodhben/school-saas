<?php

namespace App\Modules\Grades\Models;

use App\Models\User;
use App\Modules\Enrollment\Models\Student;
use Database\Factories\GradeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    use HasFactory;

    protected static function newFactory(): GradeFactory
    {
        return GradeFactory::new();
    }

    protected $fillable = ['school_id', 'exam_id', 'student_id', 'score', 'comment', 'graded_by'];

    protected $casts = [
        'score' => 'float',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('grades.school_id', app('current_school_id'));
            }
        });
    }

    public function exam(): BelongsTo    { return $this->belongsTo(Exam::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function gradedBy(): BelongsTo{ return $this->belongsTo(User::class, 'graded_by'); }
}

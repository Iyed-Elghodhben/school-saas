<?php

namespace App\Modules\Grades\Models;

use Database\Factories\ExamTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamType extends Model
{
    use HasFactory;

    protected static function newFactory(): ExamTypeFactory
    {
        return ExamTypeFactory::new();
    }

    protected $fillable = ['school_id', 'name', 'name_ar', 'default_coefficient', 'max_score'];

    protected $casts = [
        'default_coefficient' => 'float',
        'max_score'           => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('school_id', app('current_school_id'));
            }
        });
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}

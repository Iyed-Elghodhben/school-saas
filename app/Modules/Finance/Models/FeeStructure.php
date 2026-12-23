<?php

namespace App\Modules\Finance\Models;

use Database\Factories\FeeStructureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Enrollment\Models\AcademicYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeStructure extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): FeeStructureFactory
    {
        return FeeStructureFactory::new();
    }

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'name',
        'name_ar',
        'amount',
        'frequency',
        'due_day',
        'description',
        'is_active',
    ];

    protected $casts = [
        'amount'    => 'decimal:3',
        'is_active' => 'boolean',
        'due_day'   => 'integer',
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

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}

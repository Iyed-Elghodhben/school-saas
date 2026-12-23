<?php

namespace App\Modules\Finance\Models;

use App\Modules\Enrollment\Models\Student;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): PaymentFactory
    {
        return PaymentFactory::new();
    }

    protected $fillable = [
        'school_id',
        'student_id',
        'enrollment_id',
        'fee_structure_id',
        'label',
        'amount_due',
        'amount_paid',
        'due_date',
        'paid_at',
        'status',
        'payment_method',
        'reference',
        'notes',
    ];

    protected $casts = [
        'amount_due'  => 'decimal:3',
        'amount_paid' => 'decimal:3',
        'due_date'    => 'date',
        'paid_at'     => 'datetime',
    ];

    protected $attributes = [
        'status'      => 'pending',
        'amount_paid' => 0,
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

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'paid' && $this->due_date->isPast();
    }
}

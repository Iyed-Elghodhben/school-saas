<?php

namespace App\Modules\Library\Models;

use App\Models\User;
use Database\Factories\BookLoanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookLoan extends Model
{
    use HasFactory;

    protected static function newFactory(): BookLoanFactory
    {
        return BookLoanFactory::new();
    }

    protected $fillable = [
        'school_id', 'book_id', 'borrower_id',
        'loaned_at', 'due_date', 'returned_at', 'status', 'notes',
    ];

    protected $casts = [
        'loaned_at'   => 'date',
        'due_date'    => 'date',
        'returned_at' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('book_loans.school_id', app('current_school_id'));
            }
        });
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function isOverdue(): bool
    {
        return $this->status === 'active' && $this->due_date->isPast();
    }
}

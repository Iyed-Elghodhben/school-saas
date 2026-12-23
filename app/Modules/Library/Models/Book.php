<?php

namespace App\Modules\Library\Models;

use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): BookFactory
    {
        return BookFactory::new();
    }

    protected $fillable = [
        'school_id', 'title', 'author', 'isbn', 'category',
        'published_year', 'language', 'total_copies', 'available_copies', 'description',
    ];

    protected $casts = [
        'total_copies'     => 'integer',
        'available_copies' => 'integer',
        'published_year'   => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('books.school_id', app('current_school_id'));
            }
        });
    }

    public function loans(): HasMany
    {
        return $this->hasMany(BookLoan::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class);
    }

    public function isAvailable(): bool
    {
        return $this->available_copies > 0;
    }
}

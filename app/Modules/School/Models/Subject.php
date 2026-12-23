<?php

namespace App\Modules\School\Models;

use App\Models\User;
use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Subject extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): SubjectFactory
    {
        return SubjectFactory::new();
    }

    protected $fillable = ['school_id', 'name', 'name_ar', 'code'];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function ($query) {
            if (app()->has('current_school_id')) {
                $query->where('school_id', app('current_school_id'));
            }
        });
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'staff_subject', 'subject_id', 'user_id')
                    ->withTimestamps();
    }
}

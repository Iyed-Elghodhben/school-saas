<?php

namespace App\Modules\School\Models;

use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class School extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): SchoolFactory
    {
        return SchoolFactory::new();
    }

    protected $fillable = [
        'name',
        'name_ar',
        'slug',
        'email',
        'phone',
        'address',
        'city',
        'logo',
        'plan',
        'status',
        'trial_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(\App\Models\User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' || $this->status === 'trial';
    }

    /**
     * Whether the subscription currently grants access. An expired trial or a
     * suspended ('inactive') school is not active.
     */
    public function isSubscriptionActive(): bool
    {
        if ($this->status === 'inactive') {
            return false;
        }

        if ($this->status === 'trial') {
            return $this->trial_ends_at === null || $this->trial_ends_at->isFuture();
        }

        return $this->status === 'active';
    }

    /** Student capacity of the current plan, or null if unknown. */
    public function studentLimit(): ?int
    {
        return config("platform.plans.{$this->plan}.max_students");
    }
}

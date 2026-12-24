<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Modules\School\Models\School;
use App\Modules\School\Models\StaffLeave;
use App\Modules\School\Models\StaffProfile;
use App\Modules\School\Models\Subject;
use App\Modules\Enrollment\Models\Student;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'school_id',
        'name',
        'email',
        'phone',
        'avatar',
        'role',
        'status',
        'password',
        'whatsapp_opt_out',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'whatsapp_opt_out'  => 'boolean',
        ];
    }

    // JWT required methods
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'school_id' => $this->school_id,
            'role'      => $this->role,
        ];
    }

    // Relationships
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'staff_subject', 'user_id', 'subject_id')
                    ->withTimestamps();
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(StaffLeave::class);
    }

    public function linkedStudents(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_parents', 'parent_user_id', 'student_id')
                    ->withPivot('relationship')
                    ->withTimestamps();
    }

    // Role helpers
    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }
    public function isDirector(): bool  { return $this->role === 'director'; }
    public function isTeacher(): bool   { return $this->role === 'teacher'; }
    public function isParent(): bool    { return $this->role === 'parent'; }
    public function isStudent(): bool   { return $this->role === 'student'; }
    public function isCashier(): bool   { return $this->role === 'cashier'; }
    public function isSecretary(): bool { return $this->role === 'secretary'; }
    public function isStaff(): bool     { return in_array($this->role, ['cashier', 'secretary', 'teacher']); }
}

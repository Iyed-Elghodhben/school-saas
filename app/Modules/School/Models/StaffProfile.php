<?php

namespace App\Modules\School\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffProfile extends Model
{
    protected $fillable = [
        'user_id', 'school_id',
        'phone', 'national_id', 'address',
        'date_of_birth', 'gender',
        'qualification', 'speciality',
        'contract_type', 'hire_date',
        'weekly_hours', 'notes',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'hire_date'     => 'date',
        'weekly_hours'  => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

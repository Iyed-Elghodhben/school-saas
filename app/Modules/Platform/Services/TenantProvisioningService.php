<?php

namespace App\Modules\Platform\Services;

use App\Models\User;
use App\Modules\School\Models\School;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Onboards a new tenant: creates the school and its first director account in a
 * single transaction. Runs in the super-admin (cross-tenant) context.
 */
class TenantProvisioningService
{
    /**
     * @param array{
     *   name:string, email?:?string, plan?:string,
     *   director_name:string, director_email:string, director_password:string
     * } $data
     * @return array{school: School, director: User}
     */
    public function onboard(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $school = School::create([
                'name'          => $data['name'],
                'email'         => $data['email'] ?? null,
                'slug'          => $this->uniqueSlug($data['name']),
                'plan'          => $data['plan'] ?? 'starter',
                'status'        => 'trial',
                'trial_ends_at' => now()->addDays((int) config('platform.trial_days', 30)),
            ]);

            $director = User::create([
                'school_id' => $school->id,
                'name'      => $data['director_name'],
                'email'     => $data['director_email'],
                'password'  => $data['director_password'],
                'role'      => 'director',
                'status'    => 'active',
            ]);

            return ['school' => $school, 'director' => $director];
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'school';
        $slug = $base;
        $i    = 1;

        while (School::where('slug', $slug)->exists()) {
            $slug = $base . '-' . (++$i);
        }

        return $slug;
    }
}

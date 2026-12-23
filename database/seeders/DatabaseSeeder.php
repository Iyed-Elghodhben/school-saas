<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\School\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::create([
            'name'    => 'École Privée Test',
            'name_ar' => 'مدرسة خاصة تجريبية',
            'slug'    => 'ecole-test',
            'email'   => 'contact@ecole-test.tn',
            'phone'   => '+21612345678',
            'city'    => 'Tunis',
            'plan'    => 'starter',
            'status'  => 'trial',
        ]);

        User::create([
            'school_id' => $school->id,
            'name'      => 'Directeur Test',
            'email'     => 'director@ecole-test.tn',
            'password'  => Hash::make('password123'),
            'role'      => 'director',
            'status'    => 'active',
        ]);

        AcademicYear::withoutGlobalScopes()->create([
            'school_id'  => $school->id,
            'name'       => '2025-2026',
            'start_date' => '2025-09-01',
            'end_date'   => '2026-06-30',
            'is_current' => true,
        ]);

        $this->command->info("School: {$school->name} (ID: {$school->id})");
        $this->command->info("Director: director@ecole-test.tn / password123");
        $this->command->info("Academic year: 2025-2026 created.");

        // Second test profile — no school attached (tests onboarding / new signup flow)
        User::create([
            'school_id' => null,
            'name'      => 'Nouveau Directeur',
            'email'     => 'new@test.tn',
            'password'  => Hash::make('password123'),
            'role'      => 'director',
            'status'    => 'active',
        ]);

        $this->command->info("New director (no school): new@test.tn / password123");
    }
}

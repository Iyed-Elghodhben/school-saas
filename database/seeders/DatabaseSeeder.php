<?php

namespace Database\Seeders;

use App\Models\User;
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

        $this->command->info("School ID: {$school->id} created.");
        $this->command->info("Director: director@ecole-test.tn / password123");
    }
}

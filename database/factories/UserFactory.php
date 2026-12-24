<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'school_id' => null,
            'name'      => fake()->name(),
            'email'     => fake()->unique()->safeEmail(),
            'password'  => static::$password ??= Hash::make('password'),
            'role'      => 'teacher',
            'status'    => 'active',
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(['role' => 'super_admin', 'school_id' => null]);
    }

    public function director(): static
    {
        return $this->state(['role' => 'director']);
    }

    public function teacher(): static
    {
        return $this->state(['role' => 'teacher']);
    }

    public function parent(): static
    {
        return $this->state(['role' => 'parent']);
    }

    public function cashier(): static
    {
        return $this->state(['role' => 'cashier']);
    }

    public function secretary(): static
    {
        return $this->state(['role' => 'secretary']);
    }

    public function inactive(): static
    {
        return $this->state(['status' => 'inactive']);
    }
}

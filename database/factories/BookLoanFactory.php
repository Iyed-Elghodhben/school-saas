<?php

namespace Database\Factories;

use App\Modules\Library\Models\BookLoan;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookLoanFactory extends Factory
{
    protected $model = BookLoan::class;

    public function definition(): array
    {
        $loaned = fake()->dateTimeBetween('-60 days', '-1 day');

        return [
            'school_id'   => null,
            'book_id'     => null,
            'borrower_id' => null,
            'loaned_at'   => $loaned->format('Y-m-d'),
            'due_date'    => (clone $loaned)->modify('+14 days')->format('Y-m-d'),
            'returned_at' => null,
            'status'      => 'active',
            'notes'       => null,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn($a) => [
            'status'      => 'returned',
            'returned_at' => now()->toDateString(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn($a) => [
            'status'    => 'overdue',
            'loaned_at' => now()->subDays(30)->toDateString(),
            'due_date'  => now()->subDays(16)->toDateString(),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Modules\Finance\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $amountDue = fake()->randomFloat(3, 100, 800);
        return [
            'school_id'        => 1,
            'student_id'       => 1,
            'enrollment_id'    => null,
            'fee_structure_id' => null,
            'label'            => 'Frais de scolarité ' . fake()->month(),
            'amount_due'       => $amountDue,
            'amount_paid'      => 0,
            'due_date'         => fake()->dateTimeBetween('-3 months', '+3 months')->format('Y-m-d'),
            'paid_at'          => null,
            'status'           => 'pending',
            'payment_method'   => null,
            'reference'        => null,
            'notes'            => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(function (array $attrs) {
            return [
                'amount_paid'    => $attrs['amount_due'],
                'paid_at'        => now(),
                'status'         => 'paid',
                'payment_method' => 'cash',
            ];
        });
    }

    public function overdue(): static
    {
        return $this->state([
            'due_date' => fake()->dateTimeBetween('-3 months', '-1 day')->format('Y-m-d'),
            'status'   => 'overdue',
        ]);
    }
}

<?php

namespace App\Modules\Finance\Services;

use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Finance\Events\PaymentOverdue;
use App\Modules\Finance\Models\FeeStructure;
use App\Modules\Finance\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PaymentService
{
    // ── Fee Structures ────────────────────────────────────────────────────────

    public function listFeeStructures(array $filters = []): LengthAwarePaginator
    {
        $query = FeeStructure::query();

        if (isset($filters['academic_year_id'])) {
            $query->where('academic_year_id', $filters['academic_year_id']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return $query->with('academicYear')->orderBy('name')->paginate(25);
    }

    public function createFeeStructure(array $data): FeeStructure
    {
        return FeeStructure::create(array_merge($data, [
            'school_id' => app('current_school_id'),
        ]));
    }

    public function findFeeStructure(int $id): FeeStructure
    {
        return FeeStructure::findOrFail($id);
    }

    public function updateFeeStructure(FeeStructure $feeStructure, array $data): FeeStructure
    {
        $feeStructure->update($data);
        return $feeStructure->fresh();
    }

    public function deleteFeeStructure(FeeStructure $feeStructure): void
    {
        $feeStructure->delete();
    }

    // ── Payments ──────────────────────────────────────────────────────────────

    public function listPayments(array $filters = []): LengthAwarePaginator
    {
        $query = Payment::with(['student', 'feeStructure']);

        if (!empty($filters['student_id'])) {
            $query->where('student_id', $filters['student_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['fee_structure_id'])) {
            $query->where('fee_structure_id', $filters['fee_structure_id']);
        }

        if (!empty($filters['student_name'])) {
            $search = '%' . $filters['student_name'] . '%';
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('first_name', 'like', $search)
                  ->orWhere('last_name', 'like', $search);
            });
        }

        return $query->orderByDesc('due_date')->paginate(25);
    }

    public function createPayment(array $data): Payment
    {
        return Payment::create(array_merge($data, [
            'school_id' => app('current_school_id'),
        ]));
    }

    public function findPayment(int $id): Payment
    {
        return Payment::with(['student', 'feeStructure'])->findOrFail($id);
    }

    public function recordPayment(Payment $payment, array $data): Payment
    {
        $amountPaid = (float) ($data['amount_paid'] ?? $payment->amount_paid);
        $amountDue  = (float) $payment->amount_due;

        $status = match(true) {
            $amountPaid >= $amountDue => 'paid',
            $amountPaid > 0           => 'partial',
            default                   => $payment->status,
        };

        $payment->update([
            'amount_paid'    => $amountPaid,
            'status'         => $status,
            'paid_at'        => $status === 'paid' ? now() : $payment->paid_at,
            'payment_method' => $data['payment_method'] ?? $payment->payment_method,
            'reference'      => $data['reference'] ?? $payment->reference,
            'notes'          => $data['notes'] ?? $payment->notes,
        ]);

        return $payment->fresh(['student', 'feeStructure']);
    }

    public function deletePayment(Payment $payment): void
    {
        $payment->delete();
    }

    public function bulkCreatePayments(int $feeStructureId, string $dueDate): int
    {
        $schoolId     = app('current_school_id');
        $feeStructure = FeeStructure::findOrFail($feeStructureId);

        $enrollments = Enrollment::where('academic_year_id', $feeStructure->academic_year_id)
            ->where('status', 'active')
            ->get();

        $created = 0;
        foreach ($enrollments as $enrollment) {
            $exists = Payment::withoutGlobalScope('school')
                ->where('school_id', $schoolId)
                ->where('student_id', $enrollment->student_id)
                ->where('fee_structure_id', $feeStructureId)
                ->where('due_date', $dueDate)
                ->exists();

            if (!$exists) {
                Payment::create([
                    'school_id'        => $schoolId,
                    'student_id'       => $enrollment->student_id,
                    'enrollment_id'    => $enrollment->id,
                    'fee_structure_id' => $feeStructureId,
                    'label'            => $feeStructure->name,
                    'amount_due'       => $feeStructure->amount,
                    'due_date'         => $dueDate,
                ]);
                $created++;
            }
        }

        return $created;
    }

    public function getMonthlyStats(): array
    {
        $schoolId = app('current_school_id');

        $rows = Payment::withoutGlobalScope('school')
            ->where('school_id', $schoolId)
            ->whereYear('due_date', now()->year)
            ->selectRaw("DATE_FORMAT(due_date, '%Y-%m') as month,
                SUM(amount_due) as total_due,
                SUM(amount_paid) as total_collected,
                COUNT(*) as count")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return $rows->map(fn ($r) => [
            'month'           => $r->month,
            'total_due'       => round((float) $r->total_due, 3),
            'total_collected' => round((float) $r->total_collected, 3),
            'count'           => (int) $r->count,
        ])->toArray();
    }

    // ── Overdue Logic ─────────────────────────────────────────────────────────

    public function markOverduePayments(): int
    {
        return $this->markOverdue(
            Payment::withoutGlobalScope('school')->where('school_id', app('current_school_id'))
        );
    }

    /**
     * Cross-tenant variant for the nightly scheduler (no bound school). Fires a
     * PaymentOverdue event per affected payment just like the per-tenant path,
     * so overdue notifications go out from the scheduled run too.
     */
    public function markOverduePaymentsForAllSchools(): int
    {
        return $this->markOverdue(Payment::withoutGlobalScope('school'));
    }

    /**
     * Flip the pending/partial, past-due payments matched by $query to overdue,
     * dispatching PaymentOverdue for each. Shared by the per-tenant and
     * cross-tenant entry points.
     *
     * @param \Illuminate\Database\Eloquent\Builder<Payment> $query
     */
    private function markOverdue($query): int
    {
        $payments = $query
            ->whereIn('status', ['pending', 'partial'])
            ->where('due_date', '<', now()->toDateString())
            ->get();

        foreach ($payments as $payment) {
            $payment->update(['status' => 'overdue']);
            PaymentOverdue::dispatch($payment);
        }

        return $payments->count();
    }

    public function listOverduePayments(): LengthAwarePaginator
    {
        return Payment::with(['student', 'feeStructure'])
            ->where('status', 'overdue')
            ->orderBy('due_date')
            ->paginate(25);
    }

    public function getOverdueSummary(): array
    {
        $schoolId = app('current_school_id');

        $overdue = Payment::withoutGlobalScope('school')
            ->where('school_id', $schoolId)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->where('due_date', '<', now()->toDateString())
            ->selectRaw('COUNT(*) as count, SUM(amount_due - amount_paid) as total_outstanding')
            ->first();

        return [
            'overdue_count'       => (int) ($overdue->count ?? 0),
            'total_outstanding'   => round((float) ($overdue->total_outstanding ?? 0), 3),
        ];
    }

    // ── Stats ─────────────────────────────────────────────────────────────────

    public function getPaymentStats(): array
    {
        $schoolId = app('current_school_id');

        $stats = Payment::withoutGlobalScope('school')
            ->where('school_id', $schoolId)
            ->selectRaw('
                COUNT(*) as total_payments,
                SUM(amount_due) as total_due,
                SUM(amount_paid) as total_collected,
                SUM(CASE WHEN status = "paid" THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN status = "overdue" THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_count
            ')
            ->first();

        return [
            'total_payments'   => (int) $stats->total_payments,
            'total_due'        => round((float) $stats->total_due, 3),
            'total_collected'  => round((float) $stats->total_collected, 3),
            'total_outstanding'=> round((float) ($stats->total_due - $stats->total_collected), 3),
            'paid_count'       => (int) $stats->paid_count,
            'overdue_count'    => (int) $stats->overdue_count,
            'pending_count'    => (int) $stats->pending_count,
        ];
    }
}

<?php

namespace App\Modules\Finance\Exports;

use App\Modules\Finance\Models\Payment;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PaymentsExport implements FromQuery, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        private int $schoolId,
        private array $filters = []
    ) {}

    public function query()
    {
        $query = Payment::withoutGlobalScope('school')
            ->with(['student', 'feeStructure'])
            ->where('school_id', $this->schoolId);

        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        if (!empty($this->filters['student_id'])) {
            $query->where('student_id', $this->filters['student_id']);
        }

        return $query->orderByDesc('due_date');
    }

    public function headings(): array
    {
        return [
            'ID',
            'Élève',
            'Libellé',
            'Montant dû (TND)',
            'Montant payé (TND)',
            'Reste (TND)',
            'Échéance',
            'Date paiement',
            'Statut',
            'Méthode',
            'Référence',
        ];
    }

    public function map($payment): array
    {
        $student = $payment->student;
        return [
            $payment->id,
            $student ? "{$student->first_name} {$student->last_name}" : '—',
            $payment->label,
            number_format((float) $payment->amount_due, 3),
            number_format((float) $payment->amount_paid, 3),
            number_format((float) $payment->amount_due - (float) $payment->amount_paid, 3),
            $payment->due_date?->format('d/m/Y'),
            $payment->paid_at?->format('d/m/Y H:i'),
            $payment->status,
            $payment->payment_method ?? '—',
            $payment->reference ?? '—',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

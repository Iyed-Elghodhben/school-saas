<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Exports\PaymentsExport;
use App\Modules\Finance\Http\Requests\BulkPaymentRequest;
use App\Modules\Finance\Http\Requests\RecordPaymentRequest;
use App\Modules\Finance\Http\Requests\StorePaymentRequest;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Services\PaymentService;
use App\Modules\School\Models\School;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $service) {}

    public function index(Request $request): JsonResponse
    {
        $payments = $this->service->listPayments(
            $request->only('student_id', 'status', 'fee_structure_id', 'student_name')
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $payments,
        ]);
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $payment = $this->service->createPayment($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => 'created'],
            'data'   => $payment->load(['student', 'feeStructure']),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $payment = $this->service->findPayment($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $payment,
        ]);
    }

    public function record(RecordPaymentRequest $request, int $id): JsonResponse
    {
        $payment = $this->service->findPayment($id);
        $payment = $this->service->recordPayment($payment, $request->validated());

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $payment,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $payment = $this->service->findPayment($id);
        $this->service->deletePayment($payment);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'deleted'],
            'data'   => null,
        ]);
    }

    public function overdue(Request $request): JsonResponse
    {
        $this->service->markOverduePayments();
        $payments = $this->service->listOverduePayments();

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $payments,
        ]);
    }

    public function overdueSummary(): JsonResponse
    {
        $summary = $this->service->getOverdueSummary();

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $summary,
        ]);
    }

    public function stats(): JsonResponse
    {
        $stats = $this->service->getPaymentStats();

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $stats,
        ]);
    }

    public function bulkCreate(BulkPaymentRequest $request): JsonResponse
    {
        $count = $this->service->bulkCreatePayments(
            $request->integer('fee_structure_id'),
            $request->string('due_date')->toString()
        );

        return response()->json([
            'status' => ['code' => 201, 'message' => 'created'],
            'data'   => ['created' => $count],
        ], 201);
    }

    public function monthly(): JsonResponse
    {
        $stats = $this->service->getMonthlyStats();

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $stats,
        ]);
    }

    public function receipt(int $id): Response
    {
        $payment = Payment::with(['student', 'feeStructure.academicYear'])->findOrFail($id);
        $school  = School::findOrFail(app('current_school_id'));

        $pdf      = Pdf::loadView('receipts.payment', compact('payment', 'school'));
        $filename = 'recu-' . str_pad($id, 6, '0', STR_PAD_LEFT) . '-' . str_replace(' ', '-', $payment->student->last_name) . '.pdf';

        return $pdf->download($filename);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $schoolId = app('current_school_id');
        $export   = new PaymentsExport($schoolId, $request->only('status', 'student_id'));

        return Excel::download($export, 'payments-' . now()->format('Y-m-d') . '.xlsx');
    }
}

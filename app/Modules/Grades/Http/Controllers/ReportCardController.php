<?php

namespace App\Modules\Grades\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Grades\Models\ReportCard;
use App\Modules\Grades\Services\GradesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportCardController extends Controller
{
    public function __construct(private readonly GradesService $service) {}

    /**
     * POST /report-cards/generate
     * Generate (or regenerate) a report card snapshot.
     */
    public function generate(Request $request): JsonResponse
    {
        $request->validate([
            'student_id'       => ['required', 'integer'],
            'academic_year_id' => ['required', 'integer'],
            'trimester'        => ['required', 'integer', 'min:1', 'max:3'],
        ]);

        $card = $this->service->generateReportCard(
            $request->integer('student_id'),
            $request->integer('academic_year_id'),
            $request->integer('trimester')
        );

        return response()->json([
            'status' => ['code' => 201, 'message' => __('Grades::grades.report_card_generated')],
            'data'   => $card->load('student', 'academicYear'),
        ], 201);
    }

    /**
     * PATCH /report-cards/{id}/publish
     * Mark a report card as published (visible to parents).
     */
    public function publish(int $id): JsonResponse
    {
        $card = ReportCard::findOrFail($id);
        $this->service->publishReportCard($card);
        return response()->json([
            'status' => ['code' => 200, 'message' => __('Grades::grades.report_card_published')],
            'data'   => $card->fresh('student', 'academicYear'),
        ]);
    }

    /**
     * GET /report-cards/{id}/pdf
     * Download report card as PDF.
     */
    public function pdf(int $id): Response
    {
        $card = ReportCard::findOrFail($id);
        $bytes = $this->service->exportReportCardPdf($card);

        $name = "bulletin_t{$card->trimester}_etudiant{$card->student_id}.pdf";

        return response($bytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$name}\"",
        ]);
    }

    /**
     * POST /report-cards/{id}/send-email
     * Send report card PDF to parent email.
     */
    public function sendEmail(int $id): JsonResponse
    {
        $card = ReportCard::findOrFail($id);
        $this->service->sendReportCardByEmail($card);
        return response()->json([
            'status' => ['code' => 200, 'message' => __('Grades::grades.report_card_sent')],
            'data'   => null,
        ]);
    }
}

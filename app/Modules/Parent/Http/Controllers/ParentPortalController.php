<?php

namespace App\Modules\Parent\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Grades\Services\GradesService;
use App\Modules\Parent\Services\ParentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ParentPortalController extends Controller
{
    public function __construct(private readonly ParentService $service) {}

    /** GET /parent/children */
    public function children(): JsonResponse
    {
        $parent = auth()->user();
        $kids   = $this->service->myChildren($parent);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $kids,
        ]);
    }

    /** GET /parent/children/{id} */
    public function childProfile(int $id): JsonResponse
    {
        $child = $this->service->resolveChild(auth()->user(), $id);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $child->load('enrollments.academicYear'),
        ]);
    }

    /** GET /parent/children/{id}/grades?academic_year_id= */
    public function childGrades(Request $request, int $id): JsonResponse
    {
        $request->validate(['academic_year_id' => ['required', 'integer']]);

        $child  = $this->service->resolveChild(auth()->user(), $id);
        $grades = $this->service->childGrades($child, $request->integer('academic_year_id'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $grades,
        ]);
    }

    /** GET /parent/children/{id}/attendance */
    public function childAttendance(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to'   => ['nullable', 'date_format:Y-m-d'],
        ]);

        $child   = $this->service->resolveChild(auth()->user(), $id);
        $records = $this->service->childAttendance($child, $request->only('from', 'to'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $records,
        ]);
    }

    /** GET /parent/children/{id}/timetable?academic_year_id= */
    public function childTimetable(Request $request, int $id): JsonResponse
    {
        $request->validate(['academic_year_id' => ['required', 'integer']]);

        $child    = $this->service->resolveChild(auth()->user(), $id);
        $schedule = $this->service->childTimetable($child, $request->integer('academic_year_id'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $schedule,
        ]);
    }

    /** GET /parent/children/{id}/payments */
    public function childPayments(int $id): JsonResponse
    {
        $child    = $this->service->resolveChild(auth()->user(), $id);
        $payments = $this->service->childPayments($child);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $payments,
        ]);
    }

    /** GET /parent/children/{id}/report-cards */
    public function childReportCards(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['nullable', 'integer'],
        ]);

        $child = $this->service->resolveChild(auth()->user(), $id);
        $cards = $this->service->childReportCards(
            $child,
            $request->integer('academic_year_id') ?: null
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $cards,
        ]);
    }

    /** GET /parent/children/{childId}/report-cards/{cardId}/pdf */
    public function childReportCardPdf(int $childId, int $cardId): Response
    {
        $child = $this->service->resolveChild(auth()->user(), $childId);

        // Delegate to GradesService — already handles PDF generation
        $card = \App\Modules\Grades\Models\ReportCard::where('id', $cardId)
            ->where('student_id', $child->id)
            ->whereNotNull('published_at')
            ->firstOrFail();

        $gradesService = app(GradesService::class);
        $pdf = $gradesService->exportReportCardPdf($card);

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"bulletin_t{$card->trimester}.pdf\"",
        ]);
    }
}

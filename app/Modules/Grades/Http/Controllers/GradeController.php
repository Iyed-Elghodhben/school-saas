<?php

namespace App\Modules\Grades\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Grades\Services\GradesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    public function __construct(private readonly GradesService $service) {}

    /**
     * GET /grades/students/{studentId}?academic_year_id=x
     * All grades for a student, grouped by trimester → subject.
     */
    public function studentGrades(Request $request, int $studentId): JsonResponse
    {
        $request->validate(['academic_year_id' => ['required', 'integer']]);
        $data = $this->service->studentGrades($studentId, $request->integer('academic_year_id'));
        return response()->json(['status' => ['code' => 200, 'message' => 'OK'], 'data' => $data]);
    }
}

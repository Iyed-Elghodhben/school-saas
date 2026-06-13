<?php

namespace App\Modules\Enrollment\Http\Controllers;

use App\Modules\Enrollment\Http\Requests\StoreEnrollmentRequest;
use App\Modules\Enrollment\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class EnrollmentController extends Controller
{
    public function __construct(private EnrollmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        $enrollments = $this->service->listEnrollments(
            $request->only('academic_year_id', 'status')
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $enrollments,
        ]);
    }

    public function store(StoreEnrollmentRequest $request): JsonResponse
    {
        try {
            $enrollment = $this->service->enroll($request->validated());
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'student_already_enrolled') {
                return response()->json([
                    'status' => ['code' => 422, 'message' => 'student_already_enrolled'],
                ], 422);
            }
            throw $e;
        }

        return response()->json([
            'status' => ['code' => 201, 'message' => 'enrolled'],
            'data'   => $enrollment->load(['student', 'academicYear']),
        ], 201);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:pending,active,rejected,transferred',
        ]);

        $enrollment = \App\Modules\Enrollment\Models\Enrollment::findOrFail($id);
        $enrollment = $this->service->updateEnrollmentStatus($enrollment, $request->status);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $enrollment,
        ]);
    }
}

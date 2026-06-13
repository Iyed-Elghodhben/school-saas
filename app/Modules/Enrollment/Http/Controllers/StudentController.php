<?php

namespace App\Modules\Enrollment\Http\Controllers;

use App\Modules\Enrollment\Http\Requests\StoreStudentRequest;
use App\Modules\Enrollment\Http\Requests\UpdateStudentRequest;
use App\Modules\Enrollment\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StudentController extends Controller
{
    public function __construct(private EnrollmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        $students = $this->service->listStudents($request->only('search', 'gender'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $students,
        ]);
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        $student = $this->service->createStudent($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => 'created'],
            'data'   => $student,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $student = $this->service->findStudent($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $student->load('enrollments.academicYear'),
        ]);
    }

    public function update(UpdateStudentRequest $request, int $id): JsonResponse
    {
        $student = $this->service->findStudent($id);
        $student = $this->service->updateStudent($student, $request->validated());

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $student,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $student = $this->service->findStudent($id);
        $this->service->deleteStudent($student);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'deleted'],
            'data'   => null,
        ]);
    }
}

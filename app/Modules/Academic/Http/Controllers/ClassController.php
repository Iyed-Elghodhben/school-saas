<?php

namespace App\Modules\Academic\Http\Controllers;

use App\Modules\Academic\Http\Requests\AssignStudentsRequest;
use App\Modules\Academic\Http\Requests\StoreClassRequest;
use App\Modules\Academic\Http\Requests\UpdateClassRequest;
use App\Modules\Academic\Services\ClassService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ClassController extends Controller
{
    public function __construct(private ClassService $service) {}

    public function index(Request $request): JsonResponse
    {
        $classes = $this->service->listClasses(
            $request->only('academic_year_id', 'level')
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $classes,
        ]);
    }

    public function store(StoreClassRequest $request): JsonResponse
    {
        $class = $this->service->createClass($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => 'created'],
            'data'   => $class,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $class = $this->service->findClass($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $class,
        ]);
    }

    public function update(UpdateClassRequest $request, int $id): JsonResponse
    {
        $class = $this->service->findClass($id);
        $class = $this->service->updateClass($class, $request->validated());

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $class,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $class = $this->service->findClass($id);
        $this->service->deleteClass($class);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'deleted'],
            'data'   => null,
        ]);
    }

    public function students(int $id): JsonResponse
    {
        $class    = $this->service->findClass($id);
        $students = $this->service->getStudentsInClass($class);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $students,
        ]);
    }

    public function assignStudents(AssignStudentsRequest $request, int $id): JsonResponse
    {
        $class = $this->service->findClass($id);
        $class = $this->service->assignStudents($class, $request->validated()['student_ids']);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'assigned'],
            'data'   => $class,
        ]);
    }

    public function removeStudent(int $id, int $studentId): JsonResponse
    {
        $class = $this->service->findClass($id);
        $this->service->removeStudent($class, $studentId);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'removed'],
            'data'   => null,
        ]);
    }

    public function unassignedStudents(Request $request): JsonResponse
    {
        $academicYearId = $request->query('academic_year_id');

        if (!$academicYearId) {
            return response()->json([
                'status' => ['code' => 422, 'message' => 'validation_error'],
                'errors' => ['academic_year_id' => [__('academic.academic_year_required')]],
            ], 422);
        }

        $students = $this->service->getUnassignedStudents((int) $academicYearId);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $students,
        ]);
    }
}

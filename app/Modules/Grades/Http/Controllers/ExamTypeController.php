<?php

namespace App\Modules\Grades\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Grades\Http\Requests\StoreExamTypeRequest;
use App\Modules\Grades\Models\ExamType;
use App\Modules\Grades\Services\GradesService;
use Illuminate\Http\JsonResponse;

class ExamTypeController extends Controller
{
    public function __construct(private readonly GradesService $service) {}

    public function index(): JsonResponse
    {
        return response()->json(['status' => ['code' => 200, 'message' => 'OK'], 'data' => $this->service->listExamTypes()]);
    }

    public function store(StoreExamTypeRequest $request): JsonResponse
    {
        $type = $this->service->createExamType($request->validated());
        return response()->json(['status' => ['code' => 201, 'message' => __('Grades::grades.exam_type_created')], 'data' => $type], 201);
    }

    public function update(StoreExamTypeRequest $request, int $id): JsonResponse
    {
        $type    = ExamType::findOrFail($id);
        $updated = $this->service->updateExamType($type, $request->validated());
        return response()->json(['status' => ['code' => 200, 'message' => __('Grades::grades.exam_type_updated')], 'data' => $updated]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->service->deleteExamType(ExamType::findOrFail($id));
        return response()->json(['status' => ['code' => 200, 'message' => __('Grades::grades.exam_type_deleted')], 'data' => null]);
    }
}

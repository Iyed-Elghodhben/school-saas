<?php

namespace App\Modules\Grades\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Grades\Http\Requests\BatchGradeRequest;
use App\Modules\Grades\Http\Requests\StoreExamRequest;
use App\Modules\Grades\Http\Requests\UpdateExamRequest;
use App\Modules\Grades\Services\GradesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function __construct(private readonly GradesService $service) {}

    public function index(Request $request): JsonResponse
    {
        $exams = $this->service->listExams($request->only(
            ['school_class_id', 'subject_id', 'trimester', 'academic_year_id']
        ));
        return response()->json(['status' => ['code' => 200, 'message' => 'OK'], 'data' => $exams]);
    }

    public function store(StoreExamRequest $request): JsonResponse
    {
        $exam = $this->service->createExam($request->validated());
        return response()->json(['status' => ['code' => 201, 'message' => __('Grades::grades.exam_created')], 'data' => $exam->load(['examType','subject','teacher','schoolClass'])], 201);
    }

    public function show(int $id): JsonResponse
    {
        $exam = $this->service->findExam($id);
        return response()->json(['status' => ['code' => 200, 'message' => 'OK'], 'data' => $exam]);
    }

    public function update(UpdateExamRequest $request, int $id): JsonResponse
    {
        $exam    = $this->service->findExam($id);
        $updated = $this->service->updateExam($exam, $request->validated());
        return response()->json(['status' => ['code' => 200, 'message' => __('Grades::grades.exam_updated')], 'data' => $updated]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->service->deleteExam($this->service->findExam($id));
        return response()->json(['status' => ['code' => 200, 'message' => __('Grades::grades.exam_deleted')], 'data' => null]);
    }

    public function batchGrade(BatchGradeRequest $request, int $examId): JsonResponse
    {
        $exam = $this->service->findExam($examId);
        $this->service->batchGrade($exam, $request->input('grades'), auth()->id());
        return response()->json(['status' => ['code' => 200, 'message' => __('Grades::grades.grades_saved')], 'data' => null]);
    }

    public function importGrades(Request $request, int $examId): JsonResponse
    {
        $request->validate(['file' => [
            'required',
            'file',
            'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]]);
        $exam   = $this->service->findExam($examId);
        $result = $this->service->importGrades($exam, $request->file('file'), auth()->id());
        return response()->json(['status' => ['code' => 200, 'message' => __('Grades::grades.grades_imported')], 'data' => $result]);
    }
}

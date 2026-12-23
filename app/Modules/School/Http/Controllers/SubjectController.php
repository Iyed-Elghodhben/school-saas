<?php

namespace App\Modules\School\Http\Controllers;

use App\Modules\School\Http\Requests\StoreSubjectRequest;
use App\Modules\School\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SubjectController extends Controller
{
    public function __construct(private StaffService $service) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $this->service->listSubjects(),
        ]);
    }

    public function store(StoreSubjectRequest $request): JsonResponse
    {
        $subject = $this->service->createSubject($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => 'created'],
            'data'   => $subject,
        ], 201);
    }

    public function update(StoreSubjectRequest $request, int $id): JsonResponse
    {
        $subject = $this->service->findSubject($id);
        $subject = $this->service->updateSubject($subject, $request->validated());

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $subject,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $subject = $this->service->findSubject($id);
        $this->service->deleteSubject($subject);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'deleted'],
            'data'   => null,
        ]);
    }
}

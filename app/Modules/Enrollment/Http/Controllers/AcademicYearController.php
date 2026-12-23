<?php

namespace App\Modules\Enrollment\Http\Controllers;

use App\Modules\Enrollment\Http\Requests\StoreAcademicYearRequest;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AcademicYearController extends Controller
{
    public function __construct(private EnrollmentService $service) {}

    public function index(): JsonResponse
    {
        $years = $this->service->listAcademicYears();

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $years,
        ]);
    }

    public function store(StoreAcademicYearRequest $request): JsonResponse
    {
        $year = $this->service->createAcademicYear($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => 'created'],
            'data'   => $year,
        ], 201);
    }

    public function setCurrent(int $id): JsonResponse
    {
        $year = $this->service->setCurrentAcademicYear($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $year,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $year = AcademicYear::findOrFail($id);
        $year->update($request->validate([
            'name'       => 'sometimes|string|max:191',
            'start_date' => 'sometimes|date',
            'end_date'   => 'sometimes|date|after:start_date',
        ]));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $year->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $year = AcademicYear::findOrFail($id);
        $year->delete();

        return response()->json([
            'status' => ['code' => 200, 'message' => 'deleted'],
            'data'   => null,
        ]);
    }
}

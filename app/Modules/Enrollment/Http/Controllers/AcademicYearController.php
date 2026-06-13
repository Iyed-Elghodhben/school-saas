<?php

namespace App\Modules\Enrollment\Http\Controllers;

use App\Modules\Enrollment\Http\Requests\StoreAcademicYearRequest;
use App\Modules\Enrollment\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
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
}

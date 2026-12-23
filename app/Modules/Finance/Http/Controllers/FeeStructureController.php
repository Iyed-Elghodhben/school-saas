<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Http\Requests\StoreFeeStructureRequest;
use App\Modules\Finance\Http\Requests\UpdateFeeStructureRequest;
use App\Modules\Finance\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FeeStructureController extends Controller
{
    public function __construct(private PaymentService $service) {}

    public function index(Request $request): JsonResponse
    {
        $feeStructures = $this->service->listFeeStructures(
            $request->only('academic_year_id', 'is_active')
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $feeStructures,
        ]);
    }

    public function store(StoreFeeStructureRequest $request): JsonResponse
    {
        $feeStructure = $this->service->createFeeStructure($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => 'created'],
            'data'   => $feeStructure,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $feeStructure = $this->service->findFeeStructure($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $feeStructure,
        ]);
    }

    public function update(UpdateFeeStructureRequest $request, int $id): JsonResponse
    {
        $feeStructure = $this->service->findFeeStructure($id);
        $feeStructure = $this->service->updateFeeStructure($feeStructure, $request->validated());

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $feeStructure,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $feeStructure = $this->service->findFeeStructure($id);
        $this->service->deleteFeeStructure($feeStructure);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'deleted'],
            'data'   => null,
        ]);
    }
}

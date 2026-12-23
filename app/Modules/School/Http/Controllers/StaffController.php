<?php

namespace App\Modules\School\Http\Controllers;

use App\Modules\School\Http\Requests\StoreStaffRequest;
use App\Modules\School\Http\Requests\UpdateStaffRequest;
use App\Modules\School\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StaffController extends Controller
{
    public function __construct(private StaffService $service) {}

    public function index(Request $request): JsonResponse
    {
        $staff = $this->service->listStaff($request->only('role'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $staff,
        ]);
    }

    public function store(StoreStaffRequest $request): JsonResponse
    {
        $user = $this->service->createStaff($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => 'created'],
            'data'   => $user,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $user = $this->service->findStaff($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $user,
        ]);
    }

    public function update(UpdateStaffRequest $request, int $id): JsonResponse
    {
        $user = $this->service->findStaff($id);
        $user = $this->service->updateStaff($user, $request->validated());

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $user,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $user = $this->service->findStaff($id);
        $this->service->deleteStaff($user);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'deleted'],
            'data'   => null,
        ]);
    }
}

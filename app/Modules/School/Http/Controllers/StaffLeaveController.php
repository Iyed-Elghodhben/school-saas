<?php

namespace App\Modules\School\Http\Controllers;

use App\Modules\School\Http\Requests\StoreLeaveRequest;
use App\Modules\School\Models\StaffLeave;
use App\Modules\School\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StaffLeaveController extends Controller
{
    public function __construct(private StaffService $service) {}

    public function index(Request $request, int $staffId): JsonResponse
    {
        $staff  = $this->service->findStaff($staffId);
        $leaves = $this->service->listLeaves($staff, $request->only('status'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $leaves,
        ]);
    }

    public function store(StoreLeaveRequest $request, int $staffId): JsonResponse
    {
        $staff = $this->service->findStaff($staffId);
        $leave = $this->service->createLeave($staff, $request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => 'created'],
            'data'   => $leave,
        ], 201);
    }

    public function review(Request $request, int $staffId, int $leaveId): JsonResponse
    {
        $request->validate(['status' => ['required', 'in:approved,rejected']]);

        $this->service->findStaff($staffId);
        $leave = StaffLeave::where('user_id', $staffId)->findOrFail($leaveId);
        $leave = $this->service->reviewLeave($leave, $request->status, auth()->id());

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $leave,
        ]);
    }

    public function destroy(int $staffId, int $leaveId): JsonResponse
    {
        $this->service->findStaff($staffId);
        $leave = StaffLeave::where('user_id', $staffId)->findOrFail($leaveId);
        $this->service->deleteLeave($leave);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'deleted'],
            'data'   => null,
        ]);
    }
}

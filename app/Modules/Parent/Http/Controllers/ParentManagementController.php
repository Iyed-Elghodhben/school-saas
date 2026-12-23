<?php

namespace App\Modules\Parent\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Enrollment\Models\Student;
use App\Modules\Parent\Services\ParentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentManagementController extends Controller
{
    public function __construct(private readonly ParentService $service) {}

    /** GET /students/{studentId}/parents */
    public function index(int $studentId): JsonResponse
    {
        $student = Student::findOrFail($studentId);
        $parents = $this->service->listStudentParents($student);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $parents,
        ]);
    }

    /** POST /students/{studentId}/parents */
    public function store(Request $request, int $studentId): JsonResponse
    {
        $request->validate([
            'parent_user_id' => ['required', 'integer', 'exists:users,id'],
            'relationship'   => ['nullable', 'string', 'max:50'],
        ]);

        $student = Student::findOrFail($studentId);
        $this->service->linkParent(
            $student,
            $request->integer('parent_user_id'),
            $request->input('relationship', 'parent')
        );

        return response()->json([
            'status' => ['code' => 201, 'message' => __('Parent::parent.linked')],
            'data'   => null,
        ], 201);
    }

    /** DELETE /students/{studentId}/parents/{parentId} */
    public function destroy(int $studentId, int $parentId): JsonResponse
    {
        $student = Student::findOrFail($studentId);
        $this->service->unlinkParent($student, $parentId);

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Parent::parent.unlinked')],
            'data'   => null,
        ]);
    }

    /** GET /parents — list all parent-role users for this school */
    public function listParentUsers(): JsonResponse
    {
        $parents = User::where('school_id', app('current_school_id'))
                       ->where('role', 'parent')
                       ->where('status', 'active')
                       ->orderBy('name')
                       ->get(['id', 'name', 'email', 'phone']);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $parents,
        ]);
    }
}

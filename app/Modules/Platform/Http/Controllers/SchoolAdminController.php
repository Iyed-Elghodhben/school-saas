<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Platform\Http\Requests\ChangePlanRequest;
use App\Modules\Platform\Http\Requests\StoreSchoolRequest;
use App\Modules\Platform\Services\SubscriptionService;
use App\Modules\Platform\Services\TenantProvisioningService;
use App\Modules\School\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolAdminController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly TenantProvisioningService $provisioning,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $this->subscriptions->list(
                $request->only('status', 'plan', 'search'),
                (int) $request->input('per_page', 20),
            ),
        ]);
    }

    public function store(StoreSchoolRequest $request): JsonResponse
    {
        $result = $this->provisioning->onboard($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => __('Platform::platform.school_onboarded')],
            'data'   => [
                'school'   => $result['school'],
                'director' => $result['director'],
            ],
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $school = School::withCount('users')->findOrFail($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => [
                'school'               => $school,
                'subscription_active'  => $school->isSubscriptionActive(),
                'student_limit'        => $school->studentLimit(),
            ],
        ]);
    }

    public function suspend(int $id): JsonResponse
    {
        $school = School::findOrFail($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Platform::platform.school_suspended')],
            'data'   => $this->subscriptions->suspend($school),
        ]);
    }

    public function activate(int $id): JsonResponse
    {
        $school = School::findOrFail($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Platform::platform.school_activated')],
            'data'   => $this->subscriptions->activate($school),
        ]);
    }

    public function changePlan(ChangePlanRequest $request, int $id): JsonResponse
    {
        $school = School::findOrFail($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Platform::platform.plan_changed')],
            'data'   => $this->subscriptions->changePlan($school, $request->validated()['plan']),
        ]);
    }
}

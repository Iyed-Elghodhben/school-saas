<?php

namespace App\Modules\Platform\Services;

use App\Modules\School\Models\School;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Platform-level (cross-tenant) subscription control. Only reachable through the
 * super-admin API, which runs outside SchoolTenantMiddleware — School has no
 * global scope, so these operations legitimately span all tenants.
 */
class SubscriptionService
{
    public function list(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = School::query()->withCount('users');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['plan'])) {
            $query->where('plan', $filters['plan']);
        }
        if (!empty($filters['search'])) {
            $query->where('name', 'like', "%{$filters['search']}%");
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function suspend(School $school): School
    {
        $school->update(['status' => 'inactive']);

        return $school->refresh();
    }

    public function activate(School $school): School
    {
        $school->update(['status' => 'active', 'trial_ends_at' => null]);

        return $school->refresh();
    }

    public function changePlan(School $school, string $plan): School
    {
        $school->update(['plan' => $plan]);

        return $school->refresh();
    }

    /**
     * Flip every trial whose window has elapsed to inactive. Intended to be run
     * by the scheduler. Returns the number of schools affected.
     */
    public function expireTrials(): int
    {
        return School::where('status', 'trial')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<', now())
            ->update(['status' => 'inactive']);
    }

    /**
     * Business snapshot: counts by status/plan and estimated monthly recurring
     * revenue (paying = active schools only; trials are not billed).
     */
    public function metrics(): array
    {
        $plans  = config('platform.plans', []);
        $byPlan = School::where('status', 'active')
            ->selectRaw('plan, count(*) as count')
            ->groupBy('plan')
            ->pluck('count', 'plan');

        $mrr = 0;
        foreach ($byPlan as $plan => $count) {
            $mrr += ($plans[$plan]['price'] ?? 0) * $count;
        }

        return [
            'total_schools' => School::count(),
            'by_status'     => School::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status'),
            'by_plan'       => School::selectRaw('plan, count(*) as count')->groupBy('plan')->pluck('count', 'plan'),
            'active_schools' => (int) $byPlan->sum(),
            'mrr'           => $mrr,
        ];
    }
}

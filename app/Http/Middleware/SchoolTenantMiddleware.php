<?php

namespace App\Http\Middleware;

use App\Modules\School\Models\School;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SchoolTenantMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (!$user || !$user->school_id) {
            return response()->json([
                'status' => ['code' => 403, 'message' => 'school_not_configured'],
            ], 403);
        }

        $school = School::find($user->school_id);

        if (!$school || !$school->isSubscriptionActive()) {
            return response()->json([
                'status' => ['code' => 403, 'message' => 'school_suspended'],
            ], 403);
        }

        app()->instance('current_school_id', $user->school_id);

        return $next($request);
    }
}

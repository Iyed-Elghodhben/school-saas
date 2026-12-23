<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!auth()->check()) {
            return response()->json([
                'status' => ['code' => 401, 'message' => 'unauthenticated'],
            ], 401);
        }

        if (!empty($roles) && !in_array(auth()->user()->role, $roles)) {
            return response()->json([
                'status' => ['code' => 403, 'message' => 'forbidden'],
            ], 403);
        }

        return $next($request);
    }
}

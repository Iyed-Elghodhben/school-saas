<?php

namespace App\Modules\School\Http\Controllers;

use App\Modules\School\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SchoolController extends Controller
{
    public function show(): JsonResponse
    {
        $school = School::findOrFail(app('current_school_id'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $school,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $school = School::findOrFail(app('current_school_id'));

        $school->update($request->validate([
            'name'    => 'sometimes|string|max:191',
            'name_ar' => 'nullable|string|max:191',
            'email'   => 'nullable|email|max:191',
            'phone'   => 'nullable|string|max:30',
            'address' => 'nullable|string|max:255',
            'city'    => 'nullable|string|max:100',
        ]));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'updated'],
            'data'   => $school->fresh(),
        ]);
    }
}

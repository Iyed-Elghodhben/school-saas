<?php

namespace App\Modules\Common\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => ['code' => 422, 'message' => 'validation_error'],
                'errors' => $validator->errors(),
            ], 422);
        }

        $token = auth('api')->attempt($request->only('email', 'password'));

        if (!$token) {
            return response()->json([
                'status' => ['code' => 401, 'message' => 'invalid_credentials'],
            ], 401);
        }

        return $this->respondWithToken($token);
    }

    public function me(): JsonResponse
    {
        $user = auth('api')->user()->load('school');

        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => $user,
        ]);
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json([
            'status' => ['code' => 200, 'message' => 'logged_out'],
        ]);
    }

    public function refresh(): JsonResponse
    {
        return $this->respondWithToken(auth('api')->refresh());
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = auth('api')->user();

        $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
        ]);

        $user->update($request->only('name', 'email'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'profile_updated'],
            'data'   => $user->fresh(),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|different:current_password',
        ]);

        $user = auth('api')->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status' => ['code' => 422, 'message' => 'wrong_current_password'],
                'errors' => ['current_password' => ['Mot de passe actuel incorrect']],
            ], 422);
        }

        $user->update(['password' => $request->new_password]);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'password_changed'],
            'data'   => null,
        ]);
    }

    private function respondWithToken(string $token): JsonResponse
    {
        return response()->json([
            'status' => ['code' => 200, 'message' => 'success'],
            'data'   => [
                'access_token' => $token,
                'token_type'   => 'bearer',
                'expires_in'   => auth('api')->factory()->getTTL() * 60,
                'user'         => auth('api')->user(),
            ],
        ]);
    }
}

<?php

namespace App\Modules\Communication\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Communication\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $service) {}

    public function index(Request $request): JsonResponse
    {
        $notifications = $this->service->listForUser(
            $request->user(),
            (int) $request->input('per_page', 15),
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $notifications,
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => ['unread' => $this->service->unreadCount($request->user())],
        ]);
    }

    public function markRead(int $id, Request $request): JsonResponse
    {
        $this->service->markRead($id, $request->user());

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => null,
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $this->service->markAllRead($request->user());

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => null,
        ]);
    }
}

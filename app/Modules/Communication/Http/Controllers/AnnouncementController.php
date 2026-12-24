<?php

namespace App\Modules\Communication\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Communication\Http\Requests\StoreAnnouncementRequest;
use App\Modules\Communication\Services\AnnouncementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function __construct(private readonly AnnouncementService $service) {}

    public function index(Request $request): JsonResponse
    {
        $announcements = $this->service->listForAuthor(
            (int) $request->input('per_page', 15),
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $announcements,
        ]);
    }

    public function store(StoreAnnouncementRequest $request): JsonResponse
    {
        $announcement = $this->service->create($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => __('Communication::communication.announcement_created')],
            'data'   => $announcement,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $this->service->find($id),
        ]);
    }

    public function markRead(int $id, Request $request): JsonResponse
    {
        $this->service->markRead($id, $request->user());

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Communication::communication.announcement_marked_read')],
            'data'   => null,
        ]);
    }
}

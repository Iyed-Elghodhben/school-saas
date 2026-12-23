<?php

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Http\Requests\StoreRoomRequest;
use App\Modules\Academic\Http\Requests\StoreBookingRequest;
use App\Modules\Academic\Http\Requests\UpdateRoomRequest;
use App\Modules\Academic\Models\Room;
use App\Modules\Academic\Models\RoomBooking;
use App\Modules\Academic\Services\TimetableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function __construct(private readonly TimetableService $service) {}

    public function index(): JsonResponse
    {
        $rooms = $this->service->listRooms();
        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $rooms,
        ]);
    }

    public function store(StoreRoomRequest $request): JsonResponse
    {
        $room = $this->service->createRoom($request->validated());
        return response()->json([
            'status' => ['code' => 201, 'message' => __('academic::timetable.room_created')],
            'data'   => $room,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $room = $this->service->findRoom($id);
        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $room,
        ]);
    }

    public function update(UpdateRoomRequest $request, int $id): JsonResponse
    {
        $room    = $this->service->findRoom($id);
        $updated = $this->service->updateRoom($room, $request->validated());
        return response()->json([
            'status' => ['code' => 200, 'message' => __('academic::timetable.room_updated')],
            'data'   => $updated,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $room = $this->service->findRoom($id);
        $this->service->deleteRoom($room);
        return response()->json([
            'status' => ['code' => 200, 'message' => __('academic::timetable.room_deleted')],
            'data'   => null,
        ]);
    }

    // ── Bookings ──────────────────────────────────────────────────────────────

    public function bookings(Request $request, int $roomId): JsonResponse
    {
        $room     = $this->service->findRoom($roomId);
        $bookings = $this->service->listBookings($room, $request->only('date'));
        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $bookings,
        ]);
    }

    public function storeBooking(StoreBookingRequest $request, int $roomId): JsonResponse
    {
        $room    = $this->service->findRoom($roomId);
        $booking = $this->service->createBooking($room, $request->validated(), auth()->id());
        return response()->json([
            'status' => ['code' => 201, 'message' => __('academic::timetable.booking_created')],
            'data'   => $booking->load('bookedBy'),
        ], 201);
    }

    public function destroyBooking(int $roomId, int $bookingId): JsonResponse
    {
        $booking = RoomBooking::findOrFail($bookingId);
        $this->service->deleteBooking($booking);
        return response()->json([
            'status' => ['code' => 200, 'message' => __('academic::timetable.booking_deleted')],
            'data'   => null,
        ]);
    }
}

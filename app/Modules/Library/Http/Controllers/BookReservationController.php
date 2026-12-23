<?php

namespace App\Modules\Library\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Library\Models\BookReservation;
use App\Modules\Library\Services\LibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookReservationController extends Controller
{
    public function __construct(private readonly LibraryService $service) {}

    public function index(Request $request): JsonResponse
    {
        $reservations = $this->service->listReservations(
            $request->only('status', 'book_id')
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $reservations,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'book_id'     => ['required', 'integer', 'exists:books,id'],
            'borrower_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $reservation = $this->service->createReservation(
            $request->integer('book_id'),
            $request->integer('borrower_id')
        );

        return response()->json([
            'status' => ['code' => 201, 'message' => __('Library::library.reservation_created')],
            'data'   => $reservation,
        ], 201);
    }

    public function cancel(int $id): JsonResponse
    {
        $reservation = BookReservation::findOrFail($id);
        $updated     = $this->service->cancelReservation($reservation);

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Library::library.reservation_cancelled')],
            'data'   => $updated,
        ]);
    }
}

<?php

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Http\Requests\StoreSlotRequest;
use App\Modules\Academic\Http\Requests\UpdateSlotRequest;
use App\Modules\Academic\Services\TimetableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TimetableController extends Controller
{
    public function __construct(private readonly TimetableService $service) {}

    public function index(Request $request): JsonResponse
    {
        $slots = $this->service->listSlots($request->only([
            'academic_year_id', 'class_id', 'teacher_id', 'day_of_week',
        ]));
        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $slots,
        ]);
    }

    public function store(StoreSlotRequest $request): JsonResponse
    {
        $slot = $this->service->createSlot($request->validated());
        return response()->json([
            'status' => ['code' => 201, 'message' => __('academic::timetable.slot_created')],
            'data'   => $slot,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $slot = $this->service->findSlot($id);
        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $slot,
        ]);
    }

    public function update(UpdateSlotRequest $request, int $id): JsonResponse
    {
        $slot    = $this->service->findSlot($id);
        $updated = $this->service->updateSlot($slot, $request->validated());
        return response()->json([
            'status' => ['code' => 200, 'message' => __('academic::timetable.slot_updated')],
            'data'   => $updated,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $slot = $this->service->findSlot($id);
        $this->service->deleteSlot($slot);
        return response()->json([
            'status' => ['code' => 200, 'message' => __('academic::timetable.slot_deleted')],
            'data'   => null,
        ]);
    }

    public function checkConflicts(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'integer'],
            'day_of_week'      => ['required', 'integer', 'min:1', 'max:6'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['required', 'date_format:H:i', 'after:start_time'],
            'teacher_id'       => ['nullable', 'integer'],
            'room_id'          => ['nullable', 'integer'],
            'school_class_id'  => ['nullable', 'integer'],
            'exclude_slot_id'  => ['nullable', 'integer'],
        ]);

        $conflicts = $this->service->checkConflicts(
            $request->only(['academic_year_id', 'day_of_week', 'start_time', 'end_time', 'teacher_id', 'room_id', 'school_class_id']),
            $request->integer('exclude_slot_id') ?: null
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => ['conflicts' => $conflicts, 'has_conflict' => !empty($conflicts)],
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $request->validate([
            'academic_year_id' => ['nullable', 'integer'],
            'class_id'         => ['nullable', 'integer'],
            'teacher_id'       => ['nullable', 'integer'],
            'day_of_week'      => ['nullable', 'integer', 'min:1', 'max:6'],
        ]);

        $pdf = $this->service->exportTimetablePdf($request->only([
            'academic_year_id', 'class_id', 'teacher_id', 'day_of_week',
        ]));

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="timetable.pdf"',
        ]);
    }
}

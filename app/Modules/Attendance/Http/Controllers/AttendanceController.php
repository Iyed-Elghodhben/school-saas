<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\TimetableSlot;
use App\Modules\Attendance\Http\Requests\JustifyRequest;
use App\Modules\Attendance\Http\Requests\RollCallRequest;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $service) {}

    /**
     * POST /attendance/slots/{slotId}/roll-call
     * Batch upsert attendance for a slot on a date.
     */
    public function rollCall(RollCallRequest $request, int $slotId): JsonResponse
    {
        $slot = TimetableSlot::findOrFail($slotId);
        $data = $request->validated();

        $this->service->rollCall($slot, $data['date'], $data['records']);

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Attendance::attendance.roll_call_saved')],
            'data'   => null,
        ]);
    }

    /**
     * GET /attendance/slots/{slotId}?date=Y-m-d
     * Attendance list for a slot on a date.
     */
    public function slotAttendance(Request $request, int $slotId): JsonResponse
    {
        $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $slot    = TimetableSlot::findOrFail($slotId);
        $records = $this->service->slotAttendance($slot, $request->input('date'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $records,
        ]);
    }

    /**
     * GET /attendance/students/{studentId}
     * Attendance history for a student.
     */
    public function studentAttendance(Request $request, int $studentId): JsonResponse
    {
        $request->validate([
            'from'               => ['nullable', 'date_format:Y-m-d'],
            'to'                 => ['nullable', 'date_format:Y-m-d'],
            'timetable_slot_id'  => ['nullable', 'integer'],
        ]);

        $records = $this->service->studentAttendance($studentId, $request->only('from', 'to', 'timetable_slot_id'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $records,
        ]);
    }

    /**
     * PATCH /attendance/{id}/justify
     * Justify an absence.
     */
    public function justify(JustifyRequest $request, int $id): JsonResponse
    {
        $attendance = Attendance::findOrFail($id);
        $record     = $this->service->justify($attendance, $request->input('reason'), auth()->id());

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Attendance::attendance.justified')],
            'data'   => $record,
        ]);
    }

    /**
     * GET /attendance/reports
     * Absenteeism report with optional filters.
     */
    public function report(Request $request): JsonResponse
    {
        $request->validate([
            'from'             => ['nullable', 'date_format:Y-m-d'],
            'to'               => ['nullable', 'date_format:Y-m-d'],
            'school_class_id'  => ['nullable', 'integer'],
            'timetable_slot_id'=> ['nullable', 'integer'],
        ]);

        $report = $this->service->report($request->only('from', 'to', 'school_class_id', 'timetable_slot_id'));

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $report->values(),
        ]);
    }

    /**
     * GET /attendance/at-risk
     * Students with absence rate above threshold.
     */
    public function atRisk(Request $request): JsonResponse
    {
        $request->validate([
            'from'      => ['nullable', 'date_format:Y-m-d'],
            'to'        => ['nullable', 'date_format:Y-m-d'],
            'threshold' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $threshold = (float) $request->input('threshold', 20);
        $students  = $this->service->atRiskStudents(
            $request->only('from', 'to'),
            $threshold
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $students,
        ]);
    }
}

<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Events\StudentMarkedAbsent;
use App\Modules\Academic\Models\TimetableSlot;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Batch upsert attendance records for a slot.
     * $records = [['student_id' => x, 'status' => 'present', 'reason' => null], ...]
     */
    public function rollCall(TimetableSlot $slot, string $date, array $records): void
    {
        $schoolId = app('current_school_id');
        $now      = now();

        $rows = array_map(fn($r) => [
            'school_id'        => $schoolId,
            'timetable_slot_id'=> $slot->id,
            'student_id'       => $r['student_id'],
            'date'             => $date,
            'status'           => $r['status'],
            'justified'        => $r['justified'] ?? false,
            'reason'           => $r['reason'] ?? null,
            'validated_by'     => null,
            'created_at'       => $now,
            'updated_at'       => $now,
        ], $records);

        DB::table('attendances')->upsert(
            $rows,
            ['timetable_slot_id', 'student_id', 'date'],
            ['status', 'justified', 'reason', 'updated_at']
        );

        foreach ($records as $r) {
            if (($r['status'] ?? null) === 'absent') {
                StudentMarkedAbsent::dispatch($schoolId, (int) $r['student_id'], $date);
            }
        }
    }

    /**
     * List attendance for a student, optionally filtered by date range.
     */
    public function studentAttendance(int $studentId, array $filters = []): Collection
    {
        $query = Attendance::with('timetableSlot.subject', 'timetableSlot.schoolClass')
            ->where('student_id', $studentId);

        if (!empty($filters['from'])) {
            $query->whereDate('date', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('date', '<=', $filters['to']);
        }
        if (!empty($filters['timetable_slot_id'])) {
            $query->where('timetable_slot_id', $filters['timetable_slot_id']);
        }

        return $query->orderBy('date')->get();
    }

    /**
     * List attendance for a slot on a date.
     */
    public function slotAttendance(TimetableSlot $slot, string $date): Collection
    {
        return Attendance::with('student')
            ->where('timetable_slot_id', $slot->id)
            ->whereDate('date', $date)
            ->get();
    }

    /**
     * Justify an absence.
     */
    public function justify(Attendance $attendance, string $reason, int $validatorId): Attendance
    {
        $attendance->update([
            'justified'    => true,
            'reason'       => $reason,
            'validated_by' => $validatorId,
        ]);
        return $attendance->fresh();
    }

    /**
     * Absenteeism report — aggregated stats per student, class, or subject.
     * Returns grouped counts: total, present, absent, late, early_departure, rate.
     */
    public function report(array $filters = []): BaseCollection
    {
        $query = Attendance::query()
            ->select(
                'student_id',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count"),
                DB::raw("SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count"),
                DB::raw("SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count"),
                DB::raw("SUM(CASE WHEN status = 'early_departure' THEN 1 ELSE 0 END) as early_departure_count"),
                DB::raw("SUM(CASE WHEN justified = 1 THEN 1 ELSE 0 END) as justified_count")
            )
            ->groupBy('student_id');

        if (!empty($filters['from'])) {
            $query->whereDate('date', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('date', '<=', $filters['to']);
        }
        if (!empty($filters['timetable_slot_id'])) {
            $query->where('timetable_slot_id', $filters['timetable_slot_id']);
        }
        if (!empty($filters['school_class_id'])) {
            $query->whereHas('timetableSlot', fn($q) =>
                $q->where('school_class_id', $filters['school_class_id'])
            );
        }

        $rows = $query->with('student:id,first_name,last_name')->get();

        return $rows->map(function ($row) {
            $total = (int) $row->total;
            $row->absence_rate = $total > 0
                ? round((($row->absent_count + $row->late_count) / $total) * 100, 1)
                : 0;
            return $row;
        });
    }

    /**
     * Students with absence rate above threshold (default 20%).
     */
    public function atRiskStudents(array $filters = [], float $threshold = 20.0): BaseCollection
    {
        return $this->report($filters)->filter(fn($r) => $r->absence_rate >= $threshold)->values();
    }
}

<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Room;
use App\Modules\Academic\Models\RoomBooking;
use App\Modules\Academic\Models\TimetableSlot;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TimetableService
{
    // ── Timetable slots ───────────────────────────────────────────────────────

    public function listSlots(array $filters = []): Collection
    {
        $query = TimetableSlot::with(['schoolClass', 'subject', 'teacher', 'room']);

        if (!empty($filters['academic_year_id'])) {
            $query->where('academic_year_id', $filters['academic_year_id']);
        }
        if (!empty($filters['class_id'])) {
            $query->where('school_class_id', $filters['class_id']);
        }
        if (!empty($filters['teacher_id'])) {
            $query->where('teacher_id', $filters['teacher_id']);
        }
        if (!empty($filters['day_of_week'])) {
            $query->where('day_of_week', $filters['day_of_week']);
        }

        return $query->orderBy('day_of_week')->orderBy('start_time')->get();
    }

    public function createSlot(array $data): TimetableSlot
    {
        $conflicts = $this->detectConflicts($data);
        if (!empty($conflicts)) {
            throw ValidationException::withMessages(['conflicts' => $conflicts]);
        }

        $slot = TimetableSlot::create(array_merge($data, [
            'school_id' => app('current_school_id'),
        ]));

        return $slot->load(['schoolClass', 'subject', 'teacher', 'room']);
    }

    public function findSlot(int $id): TimetableSlot
    {
        return TimetableSlot::with(['schoolClass', 'subject', 'teacher', 'room'])->findOrFail($id);
    }

    public function updateSlot(TimetableSlot $slot, array $data): TimetableSlot
    {
        $merged   = array_merge($slot->only([
            'academic_year_id', 'school_class_id', 'subject_id',
            'teacher_id', 'room_id', 'day_of_week', 'start_time', 'end_time',
        ]), $data);

        $conflicts = $this->detectConflicts($merged, $slot->id);
        if (!empty($conflicts)) {
            throw ValidationException::withMessages(['conflicts' => $conflicts]);
        }

        $slot->update($data);
        return $slot->fresh(['schoolClass', 'subject', 'teacher', 'room']);
    }

    public function deleteSlot(TimetableSlot $slot): void
    {
        $slot->delete();
    }

    /**
     * Check for conflicts without saving — dry-run for frontend validation.
     */
    public function checkConflicts(array $data, ?int $excludeSlotId = null): array
    {
        return $this->detectConflicts($data, $excludeSlotId);
    }

    /**
     * Core conflict detection.
     * Returns array of conflict descriptions. Empty = no conflicts.
     */
    private function detectConflicts(array $data, ?int $excludeSlotId = null): array
    {
        $conflicts = [];
        $yearId    = $data['academic_year_id'];
        $day       = $data['day_of_week'];
        $start     = $data['start_time'];
        $end       = $data['end_time'];

        $base = TimetableSlot::where('academic_year_id', $yearId)
                             ->where('day_of_week', $day)
                             ->where('start_time', '<', $end)
                             ->where('end_time', '>', $start);

        if ($excludeSlotId) {
            $base->where('id', '!=', $excludeSlotId);
        }

        // Teacher conflict
        if (!empty($data['teacher_id'])) {
            $conflict = (clone $base)->where('teacher_id', $data['teacher_id'])
                                     ->with('schoolClass', 'subject')
                                     ->first();
            if ($conflict) {
                $conflicts[] = [
                    'type'    => 'teacher',
                    'message' => "L'enseignant est déjà occupé ({$conflict->subject->name} — {$conflict->schoolClass->name} {$this->formatTime($conflict->start_time)}–{$this->formatTime($conflict->end_time)})",
                    'slot_id' => $conflict->id,
                ];
            }
        }

        // Room conflict
        if (!empty($data['room_id'])) {
            $conflict = (clone $base)->where('room_id', $data['room_id'])
                                     ->with('schoolClass', 'subject')
                                     ->first();
            if ($conflict) {
                $conflicts[] = [
                    'type'    => 'room',
                    'message' => "La salle est déjà occupée ({$conflict->subject->name} — {$conflict->schoolClass->name} {$this->formatTime($conflict->start_time)}–{$this->formatTime($conflict->end_time)})",
                    'slot_id' => $conflict->id,
                ];
            }
        }

        // Class conflict
        if (!empty($data['school_class_id'])) {
            $conflict = (clone $base)->where('school_class_id', $data['school_class_id'])
                                     ->with('subject')
                                     ->first();
            if ($conflict) {
                $conflicts[] = [
                    'type'    => 'class',
                    'message' => "La classe a déjà un cours ({$conflict->subject->name} {$this->formatTime($conflict->start_time)}–{$this->formatTime($conflict->end_time)})",
                    'slot_id' => $conflict->id,
                ];
            }
        }

        return $conflicts;
    }

    private function formatTime(string $time): string
    {
        return substr($time, 0, 5); // "08:00:00" → "08:00"
    }

    // ── Rooms ─────────────────────────────────────────────────────────────────

    public function listRooms(): Collection
    {
        return Room::orderBy('name')->get();
    }

    public function createRoom(array $data): Room
    {
        return Room::create(array_merge($data, [
            'school_id' => app('current_school_id'),
        ]));
    }

    public function findRoom(int $id): Room
    {
        return Room::findOrFail($id);
    }

    public function updateRoom(Room $room, array $data): Room
    {
        $room->update($data);
        return $room->fresh();
    }

    public function deleteRoom(Room $room): void
    {
        $room->delete();
    }

    // ── Room bookings ─────────────────────────────────────────────────────────

    public function listBookings(Room $room, array $filters = []): Collection
    {
        $query = $room->bookings()->with('bookedBy')->orderBy('date')->orderBy('start_time');

        if (!empty($filters['date'])) {
            $query->whereDate('date', $filters['date']);
        }

        return $query->get();
    }

    public function createBooking(Room $room, array $data, int $userId): RoomBooking
    {
        return $room->bookings()->create(array_merge($data, [
            'school_id' => app('current_school_id'),
            'booked_by' => $userId,
        ]));
    }

    public function deleteBooking(RoomBooking $booking): void
    {
        $booking->delete();
    }

    // ── PDF export ────────────────────────────────────────────────────────────

    public function exportTimetablePdf(array $filters = []): string
    {
        $slots = $this->listSlots($filters);

        // Group slots by day then by class for grid rendering
        $grid = [];
        foreach ($slots as $slot) {
            $grid[$slot->day_of_week][] = $slot;
        }
        ksort($grid);

        $html = view('Academic::pdf.timetable', [
            'slots'     => $slots,
            'grid'      => $grid,
            'dayLabels' => TimetableSlot::DAY_LABELS,
            'filters'   => $filters,
        ])->render();

        $pdf = app('dompdf.wrapper');
        $pdf->loadHTML($html)->setPaper('a4', 'landscape');

        return $pdf->output();
    }
}

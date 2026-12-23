<?php

namespace App\Modules\School\Services;

use App\Models\User;
use App\Modules\School\Models\StaffLeave;
use App\Modules\School\Models\StaffProfile;
use App\Modules\School\Models\Subject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffService
{
    // ── Staff accounts ────────────────────────────────────────────────────────

    public function listStaff(array $filters = []): Collection
    {
        $query = User::where('school_id', app('current_school_id'))
                     ->whereIn('role', ['cashier', 'secretary', 'teacher'])
                     ->with('staffProfile', 'subjects');

        if (!empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        return $query->orderBy('name')->get();
    }

    public function createStaff(array $data): User
    {
        $user = User::create([
            'school_id' => app('current_school_id'),
            'name'      => $data['name'],
            'email'     => $data['email'],
            'role'      => $data['role'],
            'password'  => $data['password'],
            'status'    => 'active',
        ]);

        if (!empty($data['profile'])) {
            $this->upsertProfile($user, $data['profile']);
        }

        if (!empty($data['subject_ids'])) {
            $user->subjects()->sync($data['subject_ids']);
        }

        return $user->load('staffProfile', 'subjects');
    }

    public function findStaff(int $id): User
    {
        return User::where('school_id', app('current_school_id'))
                   ->whereIn('role', ['cashier', 'secretary', 'teacher'])
                   ->with('staffProfile', 'subjects')
                   ->findOrFail($id);
    }

    public function updateStaff(User $user, array $data): User
    {
        $accountData = array_filter([
            'name'   => $data['name'] ?? null,
            'email'  => $data['email'] ?? null,
            'status' => $data['status'] ?? null,
        ]);

        if (!empty($data['password'])) {
            $accountData['password'] = $data['password'];
        }

        if (!empty($accountData)) {
            $user->update($accountData);
        }

        if (isset($data['profile'])) {
            $this->upsertProfile($user, $data['profile']);
        }

        if (isset($data['subject_ids'])) {
            $user->subjects()->sync($data['subject_ids']);
        }

        return $user->fresh(['staffProfile', 'subjects']);
    }

    public function deleteStaff(User $user): void
    {
        $user->delete();
    }

    private function upsertProfile(User $user, array $profileData): StaffProfile
    {
        return StaffProfile::updateOrCreate(
            ['user_id' => $user->id],
            array_merge($profileData, ['school_id' => app('current_school_id')])
        );
    }

    // ── Subjects ──────────────────────────────────────────────────────────────

    public function listSubjects(): Collection
    {
        return Subject::orderBy('name')->get();
    }

    public function createSubject(array $data): Subject
    {
        return Subject::create(array_merge($data, [
            'school_id' => app('current_school_id'),
        ]));
    }

    public function findSubject(int $id): Subject
    {
        return Subject::findOrFail($id);
    }

    public function updateSubject(Subject $subject, array $data): Subject
    {
        $subject->update($data);
        return $subject->fresh();
    }

    public function deleteSubject(Subject $subject): void
    {
        $subject->delete();
    }

    // ── Leaves ────────────────────────────────────────────────────────────────

    public function listLeaves(User $staff, array $filters = []): Collection
    {
        $query = $staff->leaves()->orderBy('start_date', 'desc');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->get();
    }

    public function createLeave(User $staff, array $data): StaffLeave
    {
        return $staff->leaves()->create(array_merge($data, [
            'school_id' => app('current_school_id'),
        ]));
    }

    public function reviewLeave(StaffLeave $leave, string $status, int $reviewerId): StaffLeave
    {
        if (!in_array($status, ['approved', 'rejected'])) {
            throw ValidationException::withMessages([
                'status' => [__('school.invalid_leave_status')],
            ]);
        }

        $leave->update([
            'status'      => $status,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => now(),
        ]);

        return $leave->fresh(['user', 'reviewer']);
    }

    public function deleteLeave(StaffLeave $leave): void
    {
        if ($leave->status === 'approved') {
            throw ValidationException::withMessages([
                'leave' => [__('school.cannot_delete_approved_leave')],
            ]);
        }

        $leave->delete();
    }
}

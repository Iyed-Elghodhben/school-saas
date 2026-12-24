<?php

namespace App\Modules\Communication\Services;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * Turns an (audience_type, audience_ref) pair into the concrete set of recipient
 * Users, scoped to the current school. Shared by announcements and any future
 * mass-messaging — it answers *who* the audience is, not *how* to reach them
 * (deliverability is the channels' concern).
 */
class AudienceResolver
{
    /** Supported audience types (used for validation in FormRequests). */
    public const TYPES = ['all', 'role', 'parents_of_class', 'users'];

    /**
     * @return Collection<int, User>
     */
    public function resolve(string $type, ?string $ref = null): Collection
    {
        $schoolId = (int) app('current_school_id');

        return match ($type) {
            'all'              => $this->allUsers($schoolId),
            'role'             => $this->byRole($schoolId, (string) $ref),
            'parents_of_class' => $this->parentsOfClass((int) $ref),
            'users'            => $this->byIds($schoolId, $ref),
            default            => throw new InvalidArgumentException("Unsupported audience type: {$type}"),
        };
    }

    /** @return Collection<int, User> */
    private function allUsers(int $schoolId): Collection
    {
        return User::where('school_id', $schoolId)->get();
    }

    /** @return Collection<int, User> */
    private function byRole(int $schoolId, string $role): Collection
    {
        return User::where('school_id', $schoolId)
            ->where('role', $role)
            ->get();
    }

    /**
     * Parents of the students enrolled in a class. The class is resolved through
     * its global scope, so a class from another school yields nothing.
     *
     * @return Collection<int, User>
     */
    private function parentsOfClass(int $classId): Collection
    {
        $class = SchoolClass::find($classId);
        if ($class === null) {
            return new Collection();
        }

        $studentIds = $class->students()->pluck('students.id');

        return User::where('role', 'parent')
            ->whereHas('linkedStudents', fn ($q) => $q->whereIn('students.id', $studentIds))
            ->get();
    }

    /**
     * Explicit list of user IDs (comma-separated), re-scoped to the school so an
     * ID from another tenant can never be targeted.
     *
     * @return Collection<int, User>
     */
    private function byIds(int $schoolId, ?string $ref): Collection
    {
        $ids = collect(explode(',', (string) $ref))
            ->map(fn ($v) => (int) trim($v))
            ->filter()
            ->unique()
            ->all();

        if (empty($ids)) {
            return new Collection();
        }

        return User::where('school_id', $schoolId)
            ->whereIn('id', $ids)
            ->get();
    }
}

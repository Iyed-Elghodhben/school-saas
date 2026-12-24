<?php

namespace App\Modules\Attendance\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A student was marked absent during roll-call. Carries plain scalars (the
 * roll-call does a raw upsert, not a model save) so the listener loads what it
 * needs. Emitted by Attendance; Communication subscribes.
 */
class StudentMarkedAbsent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $schoolId,
        public readonly int $studentId,
        public readonly string $date,
    ) {}
}

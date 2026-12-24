<?php

namespace App\Modules\Grades\Events;

use App\Modules\Grades\Models\ReportCard;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A report card has just been published. Emitted by Grades; Communication
 * subscribes to notify the student's parents it is available.
 */
class ReportCardPublished
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly ReportCard $card) {}
}

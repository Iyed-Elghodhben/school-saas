<?php

namespace App\Modules\Finance\Events;

use App\Modules\Finance\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A payment has just transitioned to "overdue". Emitted by Finance; the
 * Communication module subscribes to notify the student's parents. Finance has
 * no dependency on Communication — it only fires the event.
 */
class PaymentOverdue
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Payment $payment) {}
}

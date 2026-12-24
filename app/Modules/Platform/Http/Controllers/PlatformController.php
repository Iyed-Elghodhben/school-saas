<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Platform\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;

class PlatformController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function metrics(): JsonResponse
    {
        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $this->subscriptions->metrics(),
        ]);
    }
}

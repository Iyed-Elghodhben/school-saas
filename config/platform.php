<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Subscription plans
    |--------------------------------------------------------------------------
    |
    | Single source of truth for plan pricing (monthly TND) and the student
    | capacity of each tier. Consumed by School (studentLimit) and the platform
    | SubscriptionService (MRR). Matches the pricing published in the README.
    |
    */
    'plans' => [
        'starter' => ['price' => 180, 'max_students' => 120],
        'growth'  => ['price' => 350, 'max_students' => 350],
        'scale'   => ['price' => 580, 'max_students' => 700],
    ],

    // Trial length (days) applied when a school is onboarded.
    'trial_days' => 30,

];

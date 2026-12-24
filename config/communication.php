<?php

use App\Modules\Communication\Services\Channels\InAppChannel;
use App\Modules\Communication\Services\Channels\WhatsAppChannel;

return [

    /*
    |--------------------------------------------------------------------------
    | Notification channels
    |--------------------------------------------------------------------------
    |
    | Ordered list of channel implementations. NotificationService resolves each
    | from the container and fans a notification out to every *enabled* channel.
    | Add a new channel (SMS, mail, …) by implementing NotificationChannel and
    | appending its class here — no change to the business logic.
    |
    */
    'channels' => [
        InAppChannel::class,
        WhatsAppChannel::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | WhatsApp (outbound) — the phase-1 value channel
    |--------------------------------------------------------------------------
    |
    | driver: "log"  → no external call, writes to the log (safe default / dev)
    |         "meta" → Meta WhatsApp Cloud API (wired when credentials exist)
    |
    */
    'whatsapp' => [
        'enabled'  => env('WHATSAPP_ENABLED', false),
        'driver'   => env('WHATSAPP_DRIVER', 'log'),

        // Meta WhatsApp Cloud API
        'token'       => env('WHATSAPP_TOKEN'),
        'phone_id'    => env('WHATSAPP_PHONE_ID'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'base_url'    => env('WHATSAPP_BASE_URL', 'https://graph.facebook.com'),

        // Default country code used to normalise local numbers to E.164
        // (Tunisia = 216). Numbers already in international form are kept as-is.
        'default_country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '216'),
    ],

];

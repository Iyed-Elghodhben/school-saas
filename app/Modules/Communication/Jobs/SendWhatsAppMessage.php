<?php

namespace App\Modules\Communication\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends one text message through the Meta WhatsApp Cloud API. Dispatched by
 * WhatsAppChannel (meta driver) so the external call never blocks the web
 * request and gets isolated retries.
 *
 * NOTE: Meta requires a pre-approved *template* for business-initiated
 * messages outside the 24h customer-service window. This job sends a `text`
 * message (works within that window / for testing); production notification
 * templates are a Meta Business Account setup concern — extend buildPayload()
 * to send a `template` type once template names are provisioned.
 */
class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var int[] seconds between retries */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly string $phone,
        public readonly string $message,
    ) {}

    public function handle(): void
    {
        $config   = config('communication.whatsapp');
        $token    = $config['token'] ?? null;
        $phoneId  = $config['phone_id'] ?? null;

        if (empty($token) || empty($phoneId)) {
            // Misconfiguration: log once and stop (no point retrying).
            Log::warning('[whatsapp:meta] missing token/phone_id, message not sent', [
                'to' => $this->phone,
            ]);
            return;
        }

        $to  = $this->normalise($this->phone, (string) ($config['default_country_code'] ?? ''));
        $url = rtrim($config['base_url'], '/') . '/' . $config['api_version'] . '/' . $phoneId . '/messages';

        $response = Http::withToken($token)
            ->acceptJson()
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'to'                => $to,
                'type'              => 'text',
                'text'              => ['body' => $this->message],
            ]);

        if ($response->failed()) {
            Log::error('[whatsapp:meta] send failed', [
                'to'     => $to,
                'status' => $response->status(),
                'body'   => $response->json() ?? $response->body(),
            ]);
            // Throw so the queue retries with backoff.
            $response->throw();
        }
    }

    /**
     * Normalise a stored phone to E.164 digits (no '+'). A local number with no
     * country code gets the configured default prepended.
     */
    private function normalise(string $phone, string $defaultCc): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($defaultCc !== '' && strlen($digits) <= 8 && !str_starts_with($digits, $defaultCc)) {
            $digits = $defaultCc . $digits;
        }

        return $digits;
    }
}

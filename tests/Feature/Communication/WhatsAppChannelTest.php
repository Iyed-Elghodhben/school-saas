<?php

namespace Tests\Feature\Communication;

use App\Models\User;
use App\Modules\Communication\Services\Channels\WhatsAppChannel;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppChannelTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        app()->instance('current_school_id', $this->school->id);

        config()->set('communication.whatsapp.enabled', true);
        config()->set('communication.whatsapp.driver', 'meta');
        config()->set('communication.whatsapp.token', 'TEST_TOKEN');
        config()->set('communication.whatsapp.phone_id', '123456');
        config()->set('communication.whatsapp.api_version', 'v21.0');
        config()->set('communication.whatsapp.base_url', 'https://graph.facebook.com');
        config()->set('communication.whatsapp.default_country_code', '216');
    }

    private function payload(): array
    {
        return ['title' => 'Absence', 'body' => 'Votre enfant a été marqué absent.'];
    }

    public function test_meta_driver_posts_to_cloud_api_with_normalised_number(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.x']]], 200)]);

        $user = User::factory()->teacher()->create([
            'school_id' => $this->school->id,
            'phone'     => '20 123 456',   // local Tunisian number
        ]);

        app(WhatsAppChannel::class)->send($user, 'absence', $this->payload());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/v21.0/123456/messages')
                && $request->hasHeader('Authorization', 'Bearer TEST_TOKEN')
                && $request['to'] === '21620123456'
                && $request['type'] === 'text'
                && $request['messaging_product'] === 'whatsapp';
        });
    }

    public function test_opted_out_user_is_not_contacted(): void
    {
        Http::fake();

        $user = User::factory()->teacher()->create([
            'school_id'        => $this->school->id,
            'phone'            => '21620123456',
            'whatsapp_opt_out' => true,
        ]);

        app(WhatsAppChannel::class)->send($user, 'absence', $this->payload());

        Http::assertNothingSent();
    }

    public function test_user_without_phone_is_not_contacted(): void
    {
        Http::fake();

        $user = User::factory()->teacher()->create([
            'school_id' => $this->school->id,
            'phone'     => null,
        ]);

        app(WhatsAppChannel::class)->send($user, 'absence', $this->payload());

        Http::assertNothingSent();
    }

    public function test_log_driver_makes_no_http_call(): void
    {
        Http::fake();
        config()->set('communication.whatsapp.driver', 'log');

        $user = User::factory()->teacher()->create([
            'school_id' => $this->school->id,
            'phone'     => '21620123456',
        ]);

        app(WhatsAppChannel::class)->send($user, 'absence', $this->payload());

        Http::assertNothingSent();
    }
}

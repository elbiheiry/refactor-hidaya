<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\Subscription\Http\Controllers\Api\SyriatelController;
use Modules\Subscription\Entities\SyriatelSubscriber;
use Tests\TestCase;

class SyriatelProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'syriatel.provider_username' => 'provider-user',
            'syriatel.provider_password' => 'provider-password',
            'syriatel.provider_shortcode' => '1234',
        ]);
    }

    public function test_sync_uses_fixed_responses_and_overwrites_the_active_state(): void
    {
        $invalidGsm = $this->getJson('/api/syriatel/sync?gsm=123&status=1');
        $invalidGsm->assertOk()->assertExactJson($this->syncFailure(1));

        $invalidStatus = $this->getJson('/api/syriatel/sync?gsm=91234567&status=0');
        $invalidStatus->assertOk()->assertExactJson($this->syncFailure(2));

        $unauthorized = $this->getJson('/api/syriatel/sync?gsm=91234567&status=1&username=bad&password=bad');
        $unauthorized->assertOk()->assertExactJson($this->syncFailure(3));

        $this->syncRequest('1')->assertExactJson($this->syncSuccess());
        $this->assertTrue(SyriatelSubscriber::where('gsm', '91234567')->firstOrFail()->is_active);

        $this->syncRequest('-1')->assertExactJson($this->syncSuccess());
        $this->assertFalse(SyriatelSubscriber::where('gsm', '91234567')->firstOrFail()->is_active);
    }

    public function test_mo_returns_each_documented_validation_error_and_deduplicates_message_ids(): void
    {
        $this->moRequest(['gsm' => '123'])->assertExactJson($this->moFailure(1));
        $this->moRequest(['message' => null])->assertExactJson($this->moFailure(2));
        $this->moRequest(['username' => 'bad'])->assertExactJson($this->moFailure(3));
        $invalidEncodingRequest = Request::create('/api/syriatel/mo', 'GET', [
            'username' => 'provider-user',
            'password' => 'provider-password',
            'shortcode' => '1234',
            'gsm' => '91234567',
            'messageid' => 'invalid-encoding',
            'message' => "\xB1",
            'lang' => '8',
        ]);
        $invalidEncodingResponse = app(SyriatelController::class)->receiveMo($invalidEncodingRequest);
        $this->assertSame($this->moFailure(4), $invalidEncodingResponse->getData(true));
        $this->moRequest(['shortcode' => '9999'])->assertExactJson($this->moFailure(5));
        $this->moRequest(['lang' => '1'])->assertExactJson($this->moFailure(7));

        $this->moRequest()->assertExactJson($this->moSuccess());
        $this->assertDatabaseHas('syriatel_inbound_messages', ['messageid' => 'message-1']);
        $this->moRequest()->assertExactJson($this->moFailure(6));
    }

    public function test_outbound_mt_uses_normal_type_by_default_and_charging_is_replayed_locally(): void
    {
        Http::fake([
            '*' => Http::response('123456', 200),
        ]);

        $this->postJson('/api/checkout/syriatel/send-mt', [
            'dest' => '963912345678',
            'msg' => 'Arabic العربية',
        ])->assertOk();

        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), 'https://bulk.syriatel.com.sy/mt/mt')
                && str_contains($request->url(), 'type=0')
                && str_contains($request->url(), 'msg=Arabic%20%D8%A7%D9%84%D8%B9%D8%B1%D8%A8%D9%8A%D8%A9');
        });

        $charge = [
            'transactionId' => '123456789012',
            'msisdn' => '963912345678',
            'voucherID' => 'voucher',
        ];
        Http::fake([
            '*' => Http::response('0', 200),
        ]);
        $this->postJson('/api/checkout/syriatel/charge-customer', $charge)->assertOk();
        $this->postJson('/api/checkout/syriatel/charge-customer', $charge)->assertOk();

        Http::assertSentCount(1);
    }

    private function syncRequest(string $status)
    {
        return $this->getJson('/api/syriatel/sync?gsm=91234567&status=' . $status . '&username=provider-user&password=provider-password');
    }

    private function moRequest(array $overrides = [])
    {
        $parameters = array_merge([
            'username' => 'provider-user',
            'password' => 'provider-password',
            'shortcode' => '1234',
            'gsm' => '91234567',
            'messageid' => 'message-1',
            'message' => 'Hello مرحبا',
            'lang' => '8',
        ], $overrides);

        return $this->getJson('/api/syriatel/mo?' . http_build_query($parameters));
    }

    private function syncSuccess(): array
    {
        return [
            'sync_status' => 'OK',
            'prov_description' => 'The synchronization was completed successfully',
            'prov_error_code' => 0,
        ];
    }

    private function syncFailure(int $code): array
    {
        return [
            'sync_status' => 'FAILED',
            'prov_description' => 'The synchronization was unsuccessful.',
            'prov_error_code' => $code,
        ];
    }

    private function moSuccess(): array
    {
        return [
            'msg_status' => 'OK',
            'prov_description' => 'The message was sent successfully',
            'prov_error_code' => 0,
        ];
    }

    private function moFailure(int $code): array
    {
        return [
            'msg_status' => 'FAILED',
            'prov_description' => 'The message failed to send successfully',
            'prov_error_code' => $code,
        ];
    }
}

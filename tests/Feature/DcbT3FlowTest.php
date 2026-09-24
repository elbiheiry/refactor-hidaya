<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\CreatesApplication;

/** Provider HTTP is faked; callback persistence uses a separate in-memory database. */
class DcbT3FlowTest extends TestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
        config([
            'dcb_t3.oauth_url' => 'https://provider.test/token',
            'dcb_t3.api_base_url' => 'https://provider.test',
            'dcb_t3.client_key' => 'test-key',
            'dcb_t3.client_secret' => 'test-secret',
            'dcb_t3.package_id_standard' => 'package:standard',
            'dcb_t3.package_id_trial' => 'package:trial',
            'dcb_t3.partner_name' => 'partner',
            'dcb_t3.service_id' => 'service',
            'dcb_t3.purchase_frequency' => 'daily',
            'dcb_t3.price' => 5.00,
            'dcb_t3.currency' => 'ZAR',
        ]);
        Http::preventStrayRequests();
    }

    private function payload(): array
    {
        return [
            'sourceTransactionId' => '550e8400-e29b-41d4-a716-446655440002',
            'partner_redirect_url' => 'https://frontend.test/checkout/return',
            'client_txn_id' => 'checkout-1',
            'purchase_frequency' => 'daily',
            'with_trial' => false,
        ];
    }

    private function fakeProvider(array $body, int $status = 200): void
    {
        Http::fake([
            'https://provider.test/token' => Http::response(['access_token' => 'test-token']),
            'https://provider.test/v1/*' => Http::response($body, $status),
        ]);
    }

    public function test_wifi_context_does_not_call_eligibility_or_oauth(): void
    {
        Http::fake();
        $this->getJson('/api/checkout/dcb-t3/checkout-context')
            ->assertOk()->assertJsonPath('data.x_acr', null)
            ->assertJsonPath('data.connectionType', 'wifi')
            ->assertJsonPath('data.packages.0.id', 'package:standard')
            ->assertJsonCount(1, 'data.packages')
            ->assertJsonPath('data.packages.0.with_trial', false)
            ->assertJsonPath('data.packages.0.purchase_frequency', 'daily')
            ->assertJsonPath('data.packages.0.price', 5)
            ->assertJsonPath('data.packages.0.currency', 'ZAR')
            ->assertHeader('Cache-Control', 'no-store, private');
        Http::assertNothingSent();
    }

    public function test_mobile_context_reads_carrier_enrichment_without_decrypting_it(): void
    {
        Http::fake();
        $this->getJson('/api/checkout/dcb-t3/checkout-context', ['X-API-ID' => 'opaque-carrier-id=='])
            ->assertJsonPath('data.connectionType', 'mobile')
            ->assertJsonPath('data.x_acr', 'opaque-carrier-id==');
        Http::assertNothingSent();
    }

    public function test_wifi_qualification_strips_acr_and_keeps_browser_return_separate(): void
    {
        $this->fakeProvider(['relatedParty' => [['id' => 'https://provider.test/consent', '@referredType' => 'redirect-url']]]);
        $this->postJson('/api/checkout/dcb-t3/product-offering-qualification-offline',
            array_diff_key($this->payload(), ['with_trial' => true]) + ['x_acr' => 'body-acr'], ['X-ACR' => 'header-acr', 'X-API-ID' => 'carrier-acr'])
            ->assertOk()->assertJsonPath('status', 'true');
        Http::assertSent(function ($request) {
            if (!str_ends_with($request->url(), '/productOfferingQualification')) {
                return false;
            }
            $parties = array_column($request['relatedParty'], 'id', '@referredType');
            return !$request->hasHeader('X-ACR')
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request['name'] === 'catalogfullpackage'
                && $parties['package-id'] === 'package:standard'
                && $parties['purchase-frequency'] === 'daily'
                && $parties['partner-redirect-url'] === 'https://frontend.test/checkout/return';
        });
        Http::assertSentCount(2);
    }

    public function test_mobile_requests_forward_the_same_opaque_acr(): void
    {
        $this->fakeProvider(['relatedParty' => []]);
        $this->postJson('/api/checkout/dcb-t3/service-eligibility', ['x_acr' => 'carrier/opaque=='])
            ->assertJsonPath('status', 'true');
        $this->postJson('/api/checkout/dcb-t3/product-offering-qualification',
            $this->payload() + ['x_acr' => 'carrier/opaque=='])->assertJsonPath('status', 'true');
        foreach (Http::recorded() as [$request]) {
            if (str_contains($request->url(), '/v1/')) {
                $this->assertTrue($request->hasHeader('X-ACR', 'carrier/opaque=='));
            }
        }
        Http::assertSentCount(4);
    }

    public function test_provider_error_in_http_200_is_not_reported_as_success(): void
    {
        $this->fakeProvider([
            'errorCode' => '500-100', 'errorType' => 'InternalError',
            'apiGatewayTransactionId' => 'gateway-id',
            'details' => ['message' => 'Padding error in decryption'],
        ]);
        $this->postJson('/api/checkout/dcb-t3/service-eligibility', ['sourceTransactionId' => $this->payload()['sourceTransactionId']])
            ->assertJsonPath('status', 'false')
            ->assertJsonPath('data.errorCode', '500-100')
            ->assertJsonPath('data.apiGatewayTransactionId', 'gateway-id');
    }

    public function test_http_failure_without_error_code_is_not_success(): void
    {
        $this->fakeProvider(['message' => 'Unavailable'], 503);
        $this->postJson('/api/checkout/dcb-t3/service-eligibility', ['sourceTransactionId' => $this->payload()['sourceTransactionId']])
            ->assertJsonPath('status', 'false')->assertOk();
    }

    public function test_oauth_failure_does_not_call_qualification_or_expose_tokens(): void
    {
        Http::fake(['https://provider.test/token' => Http::response(['error' => 'invalid_client', 'access_token' => 'do-not-expose'], 401)]);
        $this->postJson('/api/checkout/dcb-t3/product-offering-qualification-offline', $this->payload())
            ->assertJsonPath('status', 'false')->assertDontSee('do-not-expose');
        Http::assertSentCount(1);
    }

    public function test_malformed_json_is_rejected_before_calling_provider(): void
    {
        Http::fake();
        $this->call('POST', '/api/checkout/dcb-t3/service-eligibility', [], [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{"sourceTransactionId":"id" // comment\n}')
            ->assertStatus(400)->assertJsonPath('status', 'false');
        Http::assertNothingSent();
    }

    public function test_callback_rejects_browser_action_commands_before_database_writes(): void
    {
        $this->postJson('/api/checkout/dcb-t3/callback', ['action' => 'unsubscribe', 'phone' => '123'])
            ->assertStatus(422)->assertJsonPath('status', 'false');
    }

    public function test_documented_callback_is_stored_without_treating_it_as_a_browser_action(): void
    {
        config(['database.connections.dcb_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::setDefaultConnection('dcb_test');
        Schema::create('dcb_t3_callbacks', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->integer('user_id')->nullable();
            foreach (['sourceTransactionId', 'apiGatewayTransactionId', 'status', 'subscription_id', 'reason', 'payload'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });
        Schema::create('payment_callbacks', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->integer('user_id')->nullable();
            foreach (['operator', 'operator_transaction_id', 'merchant_reference', 'status', 'amount', 'currency', 'msisdn', 'signature', 'raw_payload'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });
        $statusUrl = '/api/checkout/dcb-t3/checkout-status/' . $this->payload()['sourceTransactionId'];
        $this->getJson($statusUrl)->assertJsonPath('data.status', 'PENDING');
        $this->postJson('/api/checkout/dcb-t3/callback', [
            'sourceTransactionId' => $this->payload()['sourceTransactionId'],
            'apiGatewayTransactionId' => 'gateway-id',
            'status' => 'PURCHASE SUCCESS',
            'client-txn-id' => 'checkout-1',
            'subscription-id' => 'subscription-1',
            'reason' => 'Purchase Successful',
        ])->assertOk()->assertJsonPath('status', 'true')->assertJsonPath('data.subscription-id', 'subscription-1');
        $this->assertSame('PURCHASE SUCCESS', DB::table('dcb_t3_callbacks')->value('status'));
        $this->assertSame('dcb_t3', DB::table('payment_callbacks')->value('operator'));
        $this->assertSame(1, DB::table('payment_callbacks')->count());
        $this->getJson($statusUrl)->assertJsonPath('data.status', 'PURCHASE SUCCESS')
            ->assertJsonMissingPath('data.subscription_id')->assertJsonMissingPath('data.payload');
        DB::purge('dcb_test');
    }
}

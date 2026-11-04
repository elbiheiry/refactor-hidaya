<?php

namespace Tests\Feature;

use App\Http\Middleware\SetTenant;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\CreatesApplication;

class CorsTest extends TestCase
{
    use CreatesApplication;

    private const ORIGIN = 'https://sa.hidayagroup.com';

    public function test_checkout_context_preflight_allows_frontend_headers(): void
    {
        $this->options('/api/checkout/dcb-t3/checkout-context', [], [
            'Origin' => self::ORIGIN,
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'authorization,x-tenant-id,x-api-id',
        ])
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertHeader('Access-Control-Allow-Methods', 'GET')
            ->assertHeader('Access-Control-Allow-Headers', 'authorization,x-tenant-id,x-api-id')
            ->assertHeaderMissing('Access-Control-Allow-Credentials');
    }

    public function test_checkout_post_preflight_allows_json_requests(): void
    {
        $this->options('/api/checkout/dcb-t3/product-offering-qualification', [], [
            'Origin' => self::ORIGIN,
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type,x-acr',
        ])
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertHeader('Access-Control-Allow-Methods', 'POST')
            ->assertHeader('Access-Control-Allow-Headers', 'content-type,x-acr');
    }

    public function test_checkout_context_response_has_cors_headers(): void
    {
        Http::preventStrayRequests();

        $this->getJson('/api/checkout/dcb-t3/checkout-context', [
            'Origin' => self::ORIGIN,
        ])
            ->assertOk()
            ->assertJsonPath('data.connectionType', 'wifi')
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertHeader('Cache-Control', 'no-store, private');

        Http::assertNothingSent();
    }

    public function test_checkout_validation_errors_have_cors_headers(): void
    {
        $this->getJson('/api/checkout/dcb-t3/checkout-status/invalid-reference', [
            'Origin' => self::ORIGIN,
        ])
            ->assertStatus(422)
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_cors_is_not_added_to_non_api_routes(): void
    {
        $this->withoutMiddleware(SetTenant::class);

        Route::get('/support/cors-test', fn () => response('OK'));

        $this->get('/support/cors-test', ['Origin' => self::ORIGIN])
            ->assertOk()
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}

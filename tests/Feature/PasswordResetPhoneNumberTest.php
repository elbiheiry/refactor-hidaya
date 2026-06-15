<?php

namespace Tests\Feature;

use App\Http\Middleware\SetTenant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\CreatesApplication;

class PasswordResetPhoneNumberTest extends BaseTestCase
{
    use CreatesApplication;

    public function test_reset_page_displays_phone_number(): void
    {
        $this->withoutMiddleware(SetTenant::class);

        $phoneNumber = '963912345678';
        $token = 'reset-token-123';

        $response = $this->get(route('password.reset', [
            'token' => $token,
            'pn' => encrypt($phoneNumber),
        ]));

        $response->assertStatus(200);
        $response->assertSee('Phone Number', false);
        $response->assertSee($phoneNumber, false);
        $response->assertDontSee('Email Address', false);
    }
}

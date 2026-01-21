<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\User\Entities\User;
use Laravel\Passport\Passport;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, RefreshDatabase;

    protected $testUser;
    protected $authToken;

    /**
     * Setup the test environment with an authenticated user.
     */
    protected function authenticateUser($userData = [])
    {
        $defaultData = [
            'name' => 'Test User',
            'username' => 'testuser_' . uniqid(),
            'email' => 'test' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'phone_code' => '+1',
            'phone_number' => '1234567890',
            'gender' => 'male',
            'default_lang' => 'en',
            'status' => 1,
            'email_verified' => 1,
            'is_deleted' => 0,
        ];

        $this->testUser = User::create(array_merge($defaultData, $userData));
        Passport::actingAs($this->testUser);

        // Generate a real token for API testing
        $this->authToken = $this->testUser->createToken('TestToken')->accessToken;

        return $this->testUser;
    }

    /**
     * Create a guest user for testing.
     */
    protected function createGuestUser()
    {
        return User::create([
            'name' => 'Guest User',
            'username' => 'guest_' . uniqid(),
            'email' => 'guest' . uniqid() . '@example.com',
            'password' => bcrypt(''),
            'role_id' => 2, // Assuming 2 is guest role
            'status' => 1,
            'is_deleted' => 0,
        ]);
    }

    /**
     * Get authenticated headers with bearer token.
     */
    protected function getAuthHeaders()
    {
        return [
            'Authorization' => 'Bearer ' . $this->authToken,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Get headers without authentication.
     */
    protected function getHeaders()
    {
        return [
            'Accept' => 'application/json',
        ];
    }

    /**
     * Assert API response is successful.
     */
    protected function assertApiSuccess($response, $message = null)
    {
        $response->assertStatus(200);
        $response->assertJsonStructure(['status', 'message']);

        if ($message) {
            $response->assertJson(['message' => $message]);
        }
    }

    /**
     * Assert API response has error.
     */
    protected function assertApiError($response, $status = 400)
    {
        $response->assertStatus($status);
        $response->assertJsonStructure(['status', 'message']);
    }
}

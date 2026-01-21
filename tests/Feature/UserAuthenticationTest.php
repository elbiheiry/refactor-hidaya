<?php

namespace Tests\Feature;

use Tests\TestCase;
use Modules\User\Entities\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test user registration.
     */
    public function test_user_can_register()
    {
        $userData = [
            'name' => 'New User',
            'username' => 'newuser123',
            'email' => 'newuser@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'phone_code' => '+1',
            'phone_number' => '9876543210',
            'gender' => 'male',
            'default_lang' => 'en',
        ];

        $response = $this->postJson('/api/signup', $userData);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'user' => [
                    'id',
                    'name',
                    'email',
                    'username',
                ],
            ],
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.com',
            'username' => 'newuser123',
        ]);
    }

    /**
     * Test user login with valid credentials.
     */
    public function test_user_can_login_with_valid_credentials()
    {
        $user = User::create([
            'name' => 'Test User',
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
            'phone_code' => '+1',
            'phone_number' => '1234567890',
            'gender' => 'male',
            'status' => 1,
            'email_verified' => 1,
            'is_deleted' => 0,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'user',
                'token',
            ],
        ]);
    }

    /**
     * Test user login with invalid credentials.
     */
    public function test_user_cannot_login_with_invalid_credentials()
    {
        $response = $this->postJson('/api/login', [
            'email' => 'invalid@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401);
    }

    /**
     * Test user check endpoint.
     */
    public function test_user_check_returns_user_exists()
    {
        $user = User::create([
            'name' => 'Existing User',
            'username' => 'existinguser',
            'email' => 'existing@example.com',
            'password' => bcrypt('password'),
            'status' => 1,
            'is_deleted' => 0,
        ]);

        $response = $this->postJson('/api/user_check', [
            'email' => 'existing@example.com',
        ]);

        $response->assertStatus(200);
    }

    /**
     * Test guest login.
     */
    public function test_guest_can_login()
    {
        $response = $this->postJson('/api/guest_login', [
            'device_unique_id' => 'test_device_123',
            'default_lang' => 'en',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
            'data',
        ]);
    }

    /**
     * Test send OTP.
     */
    public function test_send_otp_for_password_reset()
    {
        $user = User::create([
            'name' => 'Test User',
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'phone_number' => '1234567890',
            'status' => 1,
            'is_deleted' => 0,
        ]);

        $response = $this->postJson('/api/send_otp', [
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(200);
    }

    /**
     * Test logout.
     */
    public function test_user_can_logout()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/logout', [], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test social login.
     */
    public function test_user_can_login_with_social_account()
    {
        $response = $this->postJson('/api/user-social', [
            'social_id' => 'facebook_123456',
            'social_type' => 'facebook',
            'name' => 'Social User',
            'email' => 'social@example.com',
        ]);

        $response->assertStatus(200);
    }
}

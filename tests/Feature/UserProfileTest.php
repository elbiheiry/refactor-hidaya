<?php

namespace Tests\Feature;

use Tests\TestCase;
use Modules\User\Entities\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get user profile.
     */
    public function test_user_can_get_profile()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/get_profile', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'id',
                'name',
                'email',
                'username',
            ],
        ]);
    }

    /**
     * Test update user profile.
     */
    public function test_user_can_update_profile()
    {
        $this->authenticateUser();

        $updateData = [
            'name' => 'Updated Name',
            'description' => 'Updated bio',
            'gender' => 'female',
        ];

        $response = $this->postJson('/api/update_profile', $updateData, $this->getAuthHeaders());

        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $this->testUser->id,
            'name' => 'Updated Name',
        ]);
    }

    /**
     * Test change password.
     */
    public function test_user_can_change_password()
    {
        $this->authenticateUser([
            'password' => bcrypt('oldpassword'),
        ]);

        $response = $this->postJson('/api/change_password', [
            'old_password' => 'oldpassword',
            'new_password' => 'NewPassword123!',
            'confirm_password' => 'NewPassword123!',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test delete account.
     */
    public function test_user_can_delete_account()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/delete_account', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $this->testUser->id,
            'is_deleted' => 1,
        ]);
    }

    /**
     * Test update language preference.
     */
    public function test_user_can_update_language()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/update-lang', [
            'default_lang' => 'ar',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $this->testUser->id,
            'default_lang' => 'ar',
        ]);
    }

    /**
     * Test update phone number.
     */
    public function test_user_can_update_phone_number()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/update_phone_number', [
            'phone_code' => '+44',
            'phone_number' => '7700900123',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test profile seen permissions.
     */
    public function test_user_can_update_profile_visibility()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/profile_seen_permissions', [
            'profile_seen' => 'friends',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test update notification permissions.
     */
    public function test_user_can_update_notification_permissions()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/notification-permissions', [
            'notification_permissions' => json_encode([
                'push' => true,
                'email' => false,
            ]),
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test remove profile picture.
     */
    public function test_user_can_remove_profile_picture()
    {
        $this->authenticateUser([
            'profile_picture' => 'path/to/picture.jpg',
        ]);

        $response = $this->postJson('/api/remove_profile', [], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get home data.
     */
    public function test_user_can_get_home_data()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/home-data', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }
}

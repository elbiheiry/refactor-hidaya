<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get notifications.
     */
    public function test_user_can_get_notifications()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/get-notification', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test delete notification.
     */
    public function test_user_can_delete_notification()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/delete-notification', [
            'notification_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test send chat notification.
     */
    public function test_user_can_send_chat_notification()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/send-chat-notification', [
            'receiver_id' => 2,
            'message' => 'Test notification',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test notifications require authentication.
     */
    public function test_notifications_require_authentication()
    {
        $response = $this->postJson('/api/get-notification', []);

        $response->assertStatus(401);
    }
}

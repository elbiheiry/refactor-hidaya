<?php

namespace Tests\Feature;

use Tests\TestCase;
use Modules\User\Entities\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class GroupTest extends TestCase
{
    use RefreshDatabase;

    protected $groupMember;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authenticateUser();

        $this->groupMember = User::create([
            'name' => 'Group Member',
            'username' => 'groupmember_' . uniqid(),
            'email' => 'member' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'status' => 1,
            'is_deleted' => 0,
        ]);
    }

    /**
     * Test create group.
     */
    public function test_user_can_create_group()
    {
        $response = $this->postJson('/api/group/create', [
            'name' => 'Test Group',
            'description' => 'This is a test group',
            'privacy' => 'public',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'id',
                'name',
            ],
        ]);
    }

    /**
     * Test get group details.
     */
    public function test_user_can_get_group_details()
    {
        $response = $this->postJson('/api/group/detail', [
            'group_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get user's groups.
     */
    public function test_user_can_get_own_groups()
    {
        $response = $this->postJson('/api/group/my-groups', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test delete group.
     */
    public function test_user_can_delete_own_group()
    {
        $response = $this->postJson('/api/group/delete', [
            'group_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test edit group.
     */
    public function test_user_can_edit_group()
    {
        $response = $this->postJson('/api/group/edit', [
            'group_id' => 1,
            'name' => 'Updated Group Name',
            'description' => 'Updated description',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test add members to group.
     */
    public function test_user_can_add_members_to_group()
    {
        $response = $this->postJson('/api/group/add-members', [
            'group_id' => 1,
            'user_ids' => [$this->groupMember->id],
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test remove member from group.
     */
    public function test_user_can_remove_member_from_group()
    {
        $response = $this->postJson('/api/group/delete-member', [
            'group_id' => 1,
            'user_id' => $this->groupMember->id,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test search groups.
     */
    public function test_user_can_search_groups()
    {
        $response = $this->postJson('/api/group/search', [
            'search' => 'test',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test accept group request.
     */
    public function test_user_can_accept_group_request()
    {
        $response = $this->postJson('/api/group/request/accept-decline', [
            'request_id' => 1,
            'action' => 'accept',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test decline group request.
     */
    public function test_user_can_decline_group_request()
    {
        $response = $this->postJson('/api/group/request/accept-decline', [
            'request_id' => 1,
            'action' => 'decline',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get group image.
     */
    public function test_user_can_get_group_image()
    {
        $response = $this->getJson('/api/group/image?group_id=1', $this->getAuthHeaders());

        $response->assertStatus(200);
    }
}

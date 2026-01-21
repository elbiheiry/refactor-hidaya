<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get subscription plans list.
     */
    public function test_user_can_get_subscription_plans()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/plans/list', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test purchase subscription plan.
     */
    public function test_user_can_purchase_plan()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/plans/purchase', [
            'plan_id' => 1,
            'payment_method' => 'credit_card',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get purchase history.
     */
    public function test_user_can_get_purchase_history()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/plans/history', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test stop subscription.
     */
    public function test_user_can_cancel_subscription()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/plans/stop', [
            'subscription_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test initiate payment.
     */
    public function test_user_can_initiate_payment()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/plans/initiate', [
            'plan_id' => 1,
            'amount' => 9.99,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test cancel payment.
     */
    public function test_user_can_cancel_payment()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/plans/cancel', [
            'payment_id' => 'pay_123456',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test purchase requires plan_id.
     */
    public function test_purchase_requires_plan_id()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/plans/purchase', [], $this->getAuthHeaders());

        $response->assertStatus(422);
    }
}

<?php

namespace Modules\Subscription\Interfaces;

interface SubscriptionInterface
{
    // Plans (Admin)
    public function getPlansPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findPlanById(int $id);
    public function createPlan(array $data): void;
    public function updatePlan(int $id, array $data): void;
    public function updatePlanStatus(int $id, int $status): void;
    public function deletePlan(int $id): void;

    // API
    public function getActivePlans(int $userId);
    public function purchasePlan(int $planId, int $userId, array $paymentData): array;
    public function getPlanHistory(int $userId);
    public function cancelPlan(int $subscriptionId, int $userId): void;
    public function stopPlan(array $data): void;
    public function initiatePayment(array $data): array;
}

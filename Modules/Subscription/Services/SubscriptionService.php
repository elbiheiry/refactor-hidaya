<?php

namespace Modules\Subscription\Services;

use Modules\Subscription\Interfaces\SubscriptionInterface;

class SubscriptionService
{
    public function __construct(private SubscriptionInterface $repository) {}

    public function getPlansPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getPlansPaginated($limit, $start, $search, $column, $order);
    }

    public function findPlanById(int $id)
    {
        return $this->repository->findPlanById($id);
    }

    public function createPlan(array $data): void
    {
        $this->repository->createPlan($data);
    }

    public function updatePlan(int $id, array $data): void
    {
        $this->repository->updatePlan($id, $data);
    }

    public function updatePlanStatus(int $id, int $status): void
    {
        $this->repository->updatePlanStatus($id, $status);
    }

    public function deletePlan(int $id): void
    {
        $this->repository->deletePlan($id);
    }

    public function getActivePlans(int $userId)
    {
        return $this->repository->getActivePlans($userId);
    }

    public function purchasePlan(int $planId, int $userId, array $paymentData): array
    {
        return $this->repository->purchasePlan($planId, $userId, $paymentData);
    }

    public function getPlanHistory(int $userId)
    {
        return $this->repository->getPlanHistory($userId);
    }

    public function cancelPlan(int $subscriptionId, int $userId): void
    {
        $this->repository->cancelPlan($subscriptionId, $userId);
    }

    public function stopPlan(array $data): void
    {
        $this->repository->stopPlan($data);
    }

    public function initiatePayment(array $data): array
    {
        return $this->repository->initiatePayment($data);
    }
}

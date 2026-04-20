<?php

namespace Modules\Subscription\Repositories;

use Modules\Subscription\Entities\{Plan, PlanPurchase};
use Modules\Subscription\Interfaces\SubscriptionInterface;

class SubscriptionRepository implements SubscriptionInterface
{
    public function getPlansPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Plan())->getModel($limit, $start, $search, $column, $order);
    }

    public function findPlanById(int $id)
    {
        return Plan::findOrFail($id);
    }

    public function createPlan(array $data): void
    {
        Plan::create($data);
    }

    public function updatePlan(int $id, array $data): void
    {
        $plan = Plan::findOrFail($id);
        foreach ($data as $key => $value) {
            $plan->{$key} = $value;
        }
        $plan->save();
    }

    public function updatePlanStatus(int $id, int $status): void
    {
        $plan = Plan::findOrFail($id);
        $plan->status = $status;
        $plan->save();
    }

    public function deletePlan(int $id): void
    {
        Plan::findOrFail($id)->delete();
    }

    public function getActivePlans(int $userId)
    {
        return Plan::where('status', 1)->orderBy('sort', 'asc')->get();
    }

    public function purchasePlan(int $planId, int $userId, array $paymentData): array
    {
        $plan = Plan::find($planId);
        if (!$plan) {
            return ['success' => false, 'message' => 'Plan not found'];
        }
        $purchase = new PlanPurchase();
        $purchase->user_id = $userId;
        $purchase->plan_id = $planId;
        $purchase->fill($paymentData);
        $purchase->save();
        return ['success' => true, 'purchase' => $purchase];
    }

    public function getPlanHistory(int $userId)
    {
        return PlanPurchase::where('user_id', $userId)->with('plan')->orderBy('id', 'desc')->get();
    }

    public function cancelPlan(int $subscriptionId, int $userId): void
    {
        PlanPurchase::where('id', $subscriptionId)->where('user_id', $userId)->firstOrFail()->delete();
    }

    public function stopPlan(array $data): void
    {
        // Handled per-gateway in service layer
    }

    public function initiatePayment(array $data): array
    {
        return [];
    }
}

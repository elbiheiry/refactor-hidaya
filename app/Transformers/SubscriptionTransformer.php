<?php

namespace App\Transformers;

class SubscriptionTransformer extends TranslationTransformer
{
    /**
     * Transform Plan
     * 
     * @param mixed $plan Plan model
     * @return array Transformed plan data
     */
    public function transformPlan($plan): array
    {
        if (!$plan) {
            return [];
        }

        $data = $this->transform($plan, ['id', 'gcc_amount', 'egypt_amount', 'other_amount', 'discount', 'validity'], ['title', 'description']);

        // Add renew plan if loaded
        if ($plan->relationLoaded('purchase') && $plan->purchase) {
            if ($plan->purchase->relationLoaded('renewPlan') && $plan->purchase->renewPlan) {
                $data['purchase'] = [
                    'renew_plan' => $this->transformRenewPlan($plan->purchase->renewPlan)
                ];
            }
        }

        return $data;
    }

    /**
     * Transform Renew Plan (simplified)
     * 
     * @param mixed $plan Plan model
     * @return array Transformed renew plan data
     */
    public function transformRenewPlan($plan): array
    {
        if (!$plan) {
            return [];
        }

        return $this->transform($plan, ['id', 'validity'], ['title', 'description']);
    }

    /**
     * Transform Plan Purchase History item
     * 
     * @param mixed $purchase PlanPurchase model
     * @return array Transformed purchase data
     */
    public function transformPurchase($purchase): array
    {
        if (!$purchase) {
            return [];
        }

        $data = [
            'id' => $purchase->id ?? null,
            'plan_id' => $purchase->plan_id ?? null,
            'start_date' => $purchase->start_date ?? null,
            'end_date' => $purchase->end_date ?? null,
            'payment_status' => $purchase->payment_status ?? null,
            'payment_amount' => $purchase->payment_amount ?? null,
            'currency' => $purchase->currency ?? null,
        ];

        // Add plan info if loaded
        if ($purchase->relationLoaded('planInfo')) {
            $data['plan_info'] = $this->transformPlan($purchase->planInfo);
        }

        return $data;
    }

    /**
     * Transform collection of plans
     * 
     * @param mixed $plans Collection of Plan models
     * @return array Transformed plans
     */
    public function transformPlans($plans): array
    {
        if (!$plans || $plans->isEmpty()) {
            return [];
        }

        return $plans->map(fn($plan) => $this->transformPlan($plan))->all();
    }

    /**
     * Transform collection of purchases
     * 
     * @param mixed $purchases Collection of PlanPurchase models
     * @return array Transformed purchases
     */
    public function transformPurchases($purchases): array
    {
        if (!$purchases || $purchases->isEmpty()) {
            return [];
        }

        return $purchases->map(fn($purchase) => $this->transformPurchase($purchase))->all();
    }
}

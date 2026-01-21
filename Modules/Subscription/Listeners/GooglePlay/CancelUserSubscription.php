<?php

namespace Modules\Subscription\Listeners\GooglePlay;

use Modules\Subscription\Entities\Plan;
use Modules\Subscription\Entities\PlanPurchase;
use Modules\Common\Entities\Transaction;
use Imdhemy\Purchases\Events\GooglePlay\SubscriptionCanceled;
use Throwable;

class CancelUserSubscription
{
    public function handle(SubscriptionCanceled $event): void
    {
        try {
            $subscription = $event->getSubscription()->getProviderRepresentation();

            $uuid = $subscription->getObfuscatedExternalAccountId();

            $itemId = $event->getSubscription()->getItemId();

            $plan = Plan::where('google_product_id', $itemId)->first();

            PlanPurchase::query()
                ->where('user_id', Transaction::find($uuid)->user_id)
                ->where('plan_id', $plan->id)
                ->where('start_date', '<=', now())
                ->where('end_date', '>=', now())
                ->update(['is_auto_renew' => false]);
        } catch (Throwable $th) {
            report($th);
        }
    }
}

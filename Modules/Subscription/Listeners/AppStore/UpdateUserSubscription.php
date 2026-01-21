<?php

namespace Modules\Subscription\Listeners\AppStore;

use App\Enums\DeviceType;
use App\Enums\PaymentStatus;
use Modules\Subscription\Entities\Plan;
use Modules\Subscription\Entities\PlanPurchase;
use Modules\Common\Entities\Transaction;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Imdhemy\Purchases\Events\AppStore\DidChangeRenewalPref;
use Throwable;

class UpdateUserSubscription
{
    public function handle(DidChangeRenewalPref $event): void
    {
        try {
            $subscription = $event->getSubscription()->getProviderRepresentation();

            $uuid = $subscription->getTransactionInfo()->getAppAccountToken();

            $productId = $subscription->getTransactionInfo()->getProductId();

            $renewProductId = $subscription->getRenewalInfo()->getAutoRenewProductId();

            $plan = Plan::where('apple_product_id', $productId)->first();

            $renewPlan = Plan::where('apple_product_id', $renewProductId)->first();

            $transaction = Transaction::find($uuid);

            if ($subscription->getSubType() === 'UPGRADE') {
                PlanPurchase::query()
                    ->where('user_id', $transaction->user_id)
                    ->where('start_date', '<=', now())
                    ->where('end_date', '>=', now())
                    ->update(['end_date' => now()]);

                PlanPurchase::create([
                    'user_id' => $transaction->user_id,
                    'plan_id' => $plan->id,
                    'renew_plan_id' => $renewPlan->id,
                    'start_date' => $subscription->getTransactionInfo()->getPurchaseDate()->toDateTime(),
                    'end_date' => $event->getSubscription()->getExpiryTime()->toDateTime(),
                    'transaction_id' => $event->getSubscription()->getUniqueIdentifier(),
                    'payment_time' => now(),
                    'payment_amount' => Arr::get($subscription->getTransactionInfo()->getClaims(), 'price') / 1000,
                    'currency' => Arr::get($subscription->getTransactionInfo()->getClaims(), 'currency'),
                    'device_type' => DeviceType::IOS,
                    'payment_status' => PaymentStatus::Success,
                    'device_id' => $transaction->user->device_unique_id ?? Str::random(),
                    'receipt' => Str::random(),
                    'is_auto_renew' => $subscription->getRenewalInfo()->getAutoRenewStatus(),
                ]);
            } elseif ($subscription->getSubType() === 'DOWNGRADE') {
                PlanPurchase::query()
                    ->where('user_id', $transaction->user_id)
                    ->where('plan_id', $plan->id)
                    ->where('start_date', $subscription->getTransactionInfo()->getPurchaseDate()->toDateTime())
                    ->where('end_date', $event->getSubscription()->getExpiryTime()->toDateTime())
                    ->where('transaction_id', $event->getSubscription()->getUniqueIdentifier())
                    ->update([
                        'renew_plan_id' => $renewPlan->id,
                        'is_auto_renew' => $subscription->getRenewalInfo()->getAutoRenewStatus(),
                    ]);
            }
        } catch (Throwable $th) {
            report($th);
        }
    }
}

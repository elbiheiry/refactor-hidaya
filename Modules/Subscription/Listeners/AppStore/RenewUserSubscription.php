<?php

namespace Modules\Subscription\Listeners\AppStore;

use App\Enums\DeviceType;
use App\Enums\PaymentStatus;
use Modules\Subscription\Entities\Plan;
use Modules\Subscription\Entities\PlanPurchase;
use Modules\Common\Entities\Transaction;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Imdhemy\Purchases\Events\AppStore\DidRenew;
use Throwable;

class RenewUserSubscription
{
    public function handle(DidRenew $event): void
    {
        try {
            $subscription = $event->getSubscription()->getProviderRepresentation();

            $uuid = $subscription->getTransactionInfo()->getAppAccountToken();

            $productId = $subscription->getTransactionInfo()->getProductId();

            $plan = Plan::where('apple_product_id', $productId)->first();

            $renewPlan = Plan::whereAppleProductId($subscription->getRenewalInfo()->getAutoRenewProductId())->first();

            if ($uuid && $plan && ($transaction = Transaction::toSubscribe()->find($uuid))) {
                DB::transaction(function () use ($transaction, $event, $plan, $renewPlan, $subscription) {
                    PlanPurchase::firstOrCreate([
                        'user_id' => $transaction->user_id,
                        'plan_id' => $plan->id,
                        'start_date' => $subscription->getTransactionInfo()->getPurchaseDate()->toDateTime(),
                        'end_date' => $event->getSubscription()->getExpiryTime()->toDateTime(),
                        'transaction_id' => $event->getSubscription()->getUniqueIdentifier(),
                    ], [
                        'renew_plan_id' => $renewPlan->id,
                        'payment_time' => now(),
                        'payment_amount' => Arr::get($subscription->getTransactionInfo()->getClaims(), 'price') / 1000,
                        'currency' => Arr::get($subscription->getTransactionInfo()->getClaims(), 'currency'),
                        'device_type' => DeviceType::IOS,
                        'payment_status' => PaymentStatus::Success,
                        'device_id' => $transaction->user->device_unique_id ?? Str::random(),
                        'receipt' => Str::random(),
                        'is_auto_renew' => $event->getSubscription()->getProviderRepresentation()->getRenewalInfo()->getAutoRenewStatus(),
                    ]);
                });
            }
        } catch (Throwable $th) {
            report($th);
        }
    }
}

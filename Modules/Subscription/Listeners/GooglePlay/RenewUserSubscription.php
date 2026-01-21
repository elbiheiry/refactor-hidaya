<?php

namespace Modules\Subscription\Listeners\GooglePlay;

use App\Enums\DeviceType;
use App\Enums\PaymentStatus;
use Modules\Subscription\Entities\Plan;
use Modules\Subscription\Entities\PlanPurchase;
use Modules\Common\Entities\Transaction;
use Illuminate\Support\Str;
use Imdhemy\Purchases\Events\GooglePlay\SubscriptionRenewed;
use Throwable;

class RenewUserSubscription
{
    public function handle(SubscriptionRenewed $event): void
    {
        try {
            $subscription = $event->getSubscription()->getProviderRepresentation();

            $uuid = $subscription->getObfuscatedExternalAccountId();

            $token = $event->getSubscription()->getUniqueIdentifier();

            $itemId = $event->getSubscription()->getItemId();

            $plan = Plan::where('google_product_id', $itemId)->first();

            if ($uuid && $plan && ($transaction = Transaction::toSubscribe()->find($uuid))) {
                PlanPurchase::firstOrCreate([
                    'user_id' => $transaction->user_id,
                    'plan_id' => $plan->id,
                    'start_date' => $subscription->getStartTime()->toDateTime(),
                    'end_date' => $subscription->getExpiryTime()->toDateTime(),
                    'transaction_id' => $subscription->getOrderId(),
                    'device_type' => DeviceType::Android,
                ], [
                    'renew_plan_id' => $plan->id,
                    'payment_time' => now(),
                    'device_id' => Str::random(),
                    'receipt' => json_encode([
                        'orderId' => $subscription->getOrderId(),
                        'packageName' => 'app.hidaya',
                        'productId' => $itemId,
                        'purchaseTime' => now()->toDateTimeString(),
                        'purchaseState' => $subscription->getPaymentState(),
                        'purchaseToken' => $token,
                        'quantity' => 1,
                        'autoRenewing' => $subscription->isAutoRenewing(),
                        'acknowledged' => $subscription->getAcknowledgementState(),
                    ]),
                    'payment_status' => PaymentStatus::Success,
                    'payment_amount' => $subscription->getPriceAmountMicros() / 1000000,
                    'currency' => $subscription->getPriceCurrencyCode(),
                    'is_auto_renew' => $subscription->isAutoRenewing(),
                ]);
            }
        } catch (Throwable $th) {
            report($th);
        }
    }
}

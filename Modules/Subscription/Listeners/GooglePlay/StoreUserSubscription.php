<?php

namespace Modules\Subscription\Listeners\GooglePlay;

use App\Enums\DeviceType;
use App\Enums\PaymentStatus;
use Modules\Subscription\Entities\Plan;
use Modules\Subscription\Entities\PlanPurchase;
use Modules\Common\Entities\Transaction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Imdhemy\Purchases\Events\GooglePlay\SubscriptionPurchased;
use Imdhemy\Purchases\Facades\Subscription;
use Throwable;

class StoreUserSubscription
{
    public function handle(SubscriptionPurchased $event): void
    {
        try {
            $subscription = $event->getServerNotification()->getSubscription()->getProviderRepresentation();

            $uuid = $subscription->getObfuscatedExternalAccountId();

            $token = $event->getServerNotification()->getSubscription()->getUniqueIdentifier();

            $itemId = $event->getServerNotification()->getSubscription()->getItemId();

            $plan = Plan::where('google_product_id', $itemId)->first();

            if ($uuid && $plan && ($transaction = Transaction::toSubscribe()->find($uuid))) {
                PlanPurchase::create([
                    'user_id' => $transaction->user_id,
                    'plan_id' => $plan->id,
                    'renew_plan_id' => $plan->id,
                    'start_date' => $subscription->getStartTime()->toDateTime(),
                    'end_date' => $subscription->getExpiryTime()->toDateTime(),
                    'transaction_id' => $token,
                    'payment_time' => now(),
                    'device_type' => DeviceType::Android,
                    'device_id' => Str::random(),
                    'receipt' => Str::random(),
                    'payment_status' => PaymentStatus::Success,
                    'payment_amount' => $subscription->getPriceAmountMicros() / 1000000,
                    'currency' => $subscription->getPriceCurrencyCode(),
                    'is_auto_renew' => $subscription->isAutoRenewing(),
                ]);

                Artisan::call('cache:clear');

                Subscription::googlePlay()->id($itemId)->token($token)->acknowledge();
            }
        } catch (Throwable $th) {
            report($th);
        }
    }
}

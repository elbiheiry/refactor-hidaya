<?php

namespace Modules\Subscription\Listeners\AppStore;

use App\Enums\DeviceType;
use App\Enums\PaymentStatus;
use Modules\Subscription\Entities\Plan;
use Modules\Subscription\Entities\PlanPurchase;
use Modules\Common\Entities\Transaction;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Imdhemy\Purchases\Events\AppStore\Subscribed;
use Throwable;

class StoreUserSubscription
{
    public function handle(Subscribed $event): void
    {
        try {
            $uuid = $event->getServerNotification()
                ->getSubscription()
                ->getProviderRepresentation()
                ->getTransactionInfo()
                ->getAppAccountToken();

            $productId = $event->getSubscription()
                ->getProviderRepresentation()
                ->getTransactionInfo()
                ->getProductId();

            $plan = Plan::where('apple_product_id', $productId)->first();
            $renewPlan = Plan::whereAppleProductId($event->getSubscription()->getProviderRepresentation()->getRenewalInfo()->getAutoRenewProductId())->first();

            if ($uuid && $plan && ($transaction = Transaction::toSubscribe()->find($uuid))) {
                DB::transaction(function () use ($transaction, $event, $plan, $renewPlan) {
                    PlanPurchase::create([
                        'user_id' => $transaction->user_id,
                        'plan_id' => $plan->id,
                        'renew_plan_id' => $renewPlan->id,
                        'start_date' => $event->getSubscription()->getProviderRepresentation()->getTransactionInfo()->getPurchaseDate()->toDateTime(),
                        'end_date' => $event->getSubscription()->getExpiryTime()->toDateTime(),
                        'transaction_id' => $event->getSubscription()->getUniqueIdentifier(),
                        'payment_time' => now(),
                        'device_type' => DeviceType::IOS,
                        'device_id' => Str::random(),
                        'receipt' => Str::random(),
                        'payment_status' => PaymentStatus::Success,
                        'payment_amount' => Arr::get($event->getSubscription()->getProviderRepresentation()->getTransactionInfo()->getClaims(), 'price') / 1000,
                        'currency' => Arr::get($event->getSubscription()->getProviderRepresentation()->getTransactionInfo()->getClaims(), 'currency'),
                        'is_auto_renew' => $event->getSubscription()->getProviderRepresentation()->getRenewalInfo()->getAutoRenewStatus(),
                    ]);

                    Artisan::call('cache:clear');
                });
            }
        } catch (Throwable $th) {
            report($th);
        }
    }
}

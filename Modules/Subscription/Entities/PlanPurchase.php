<?php

namespace Modules\Subscription\Entities;

use App\Enums\DeviceType;
use Modules\Common\Entities\GuestLogin;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Imdhemy\Purchases\Facades\Subscription;
use ReceiptValidator\iTunes\Validator as iTunesValidator;

class PlanPurchase extends Model
{
    protected $fillable = [
        'id',
        'user_id',
        'plan_id',
        'renew_plan_id',
        'start_date',
        'end_date',
        'is_stop',
        'transaction_id',
        'receipt',
        'device_type',
        'payment_time',
        'payment_amount',
        'currency',
        'payment_status',
        'device_id',
        'is_auto_renew',
        'created_at',
        'updated_at',
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null): Builder
    {
        return $this->query()
            ->when($search && !empty($search), function ($q) use ($search) {
                $q->whereHas('planInfo.translations', function ($q) use ($search) {
                    $q->where('title', 'LIKE', "%$search%")
                        ->orWhere('description', 'LIKE', "%$search%");
                });
            })
            ->orderBy($orderby ?? 'created_at', $order ?? 'desc');
    }

    public function planInfo()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function renewPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'renew_plan_id');
    }

    public static function isPlanPurchase($user_id)
    {
        $plan = PlanPurchase::where('user_id', $user_id)->latest('id')->first();

        if ($plan) {
            if (Carbon::parse($plan->end_date)->gte(now())) {
                return 1;
            }

            $plan->device_type === DeviceType::IOS->value
                ? PlanPurchase::iOsReceiptValidator($plan->receipt, 1, $user_id)
                : PlanPurchase::AndroidReceiptValidator($plan->receipt, 1, $user_id);
        }

        $guest = GuestLogin::where('device_unique_id', request()->device_unique_id)->first();

        if ($guest) {
            if (Carbon::parse($guest->created_at)->diffInDays(now()) <= 30) return 1;

            if ($guest->is_skipped) {
                return 0;
            }
        }

        return (int) PlanPurchase::query()
            ->where('user_id', $user_id)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->where('payment_status', 'SUCCESS')
            ->exists();
    }


    public static function iOsReceiptValidator($receipt, $update, $user_id): bool
    {
        try {
            $response = (new iTunesValidator(iTunesValidator::ENDPOINT_PRODUCTION))
                ->setSharedSecret(config('app.ios_shared_secret'))
                ->setReceiptData($receipt)
                ->validate();

            if ($response->isValid()) {
                foreach ($response->getLatestReceiptInfo() as $purchase) {
                    if ($purchase->getExpiresDate() != null && $purchase->getExpiresDate()->gt(now()) && $update) {
                        PlanPurchase::userSubscriptionDateUpdate($user_id, $purchase->getExpiresDate());
                    }
                }

                return true;
            }

            return false;
        } catch (Exception) {
            return false;
        }
    }

    public static function AndroidReceiptValidator($receipt_data, $update, $user_id): bool
    {
        try {
            $payload = json_decode($receipt_data);

            $res = Subscription::googlePlay()
                ->id($payload->productId)
                ->token($payload->purchaseToken);

            $subscription = $res->get();

            if ($subscription && $subscription->getExpiryTime()->getCarbon()->gt(now())) {
                if ($update) {
                    PlanPurchase::userSubscriptionDateUpdate(
                        $user_id,
                        $subscription->getExpiryTime()->getCarbon()->toDateString(),
                    );
                }
                $res->acknowledge();

                return true;
            }

            return false;
        } catch (Exception) {
            return false;
        }
    }

    public static function userSubscriptionDateUpdate($user_id, $date)
    {
        $plan = PlanPurchase::whereUserId($user_id)->latest('id')->first();

        if (!$plan) {
            $plan = new PlanPurchase;
            $plan->start_date = now();
            $plan->payment_status = 'SUCCESS';
        }
        $plan->end_date = $date;
        $plan->save();
    }
}

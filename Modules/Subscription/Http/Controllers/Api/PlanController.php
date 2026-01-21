<?php

namespace Modules\Subscription\Http\Controllers\Api;

use App\Enums\{TransactionStatus, TransactionType};
use App\Http\Controllers\ApiController;
use Modules\Subscription\Entities\{Plan, PlanPurchase};
use Modules\Common\Entities\Transaction;
use Exception;
use Illuminate\Http\{Request, JsonResponse};
use Illuminate\Support\Facades\{App, Auth, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlanController extends ApiController
{
    public function __construct()
    {
        if (isset(getallheaders()['lang'])) {
            App::setLocale(getallheaders()['lang']);
        } elseif (isset(getallheaders()['Lang'])) {
            App::setLocale(getallheaders()['Lang']);
        }
    }

    /**
     * Get list of available subscription plans
     *
     * @OA\Get(
     *     path="/api/plans",
     *     tags={"Plans"},
     *     summary="Get subscription plans",
     *     description="Retrieve list of available subscription plans with pricing",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Plans fetched successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function getPlanList()
    {
        $locale = app()->getLocale();

        $data = Plan::query()
            ->select([
                'id',
                "{$locale}_title as title",
                "{$locale}_description as description",
                'gcc_amount',
                'egypt_amount',
                'other_amount',
                'discount',
                'validity',
            ])
            ->with(['purchase.renewPlan' => function ($q) use ($locale) {
                return $q->select('id', "{$locale}_title as title", "{$locale}_description as description", 'validity');
            }])
            ->whereStatus(true)
            ->orderBy('validity')
            ->get();

        return $this->successResponse($data);
    }

    /**
     * Purchase a subscription plan
     *
     * @OA\Post(
     *     path="/api/plan/purchase",
     *     tags={"Plans"},
     *     summary="Purchase a plan",
     *     description="Purchase a subscription plan with receipt validation",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"plan_id", "transaction_id", "receipt", "device_type", "currency", "device_id", "payment_amount"},
     *             @OA\Property(property="plan_id", type="integer", description="ID of the plan"),
     *             @OA\Property(property="transaction_id", type="string", description="Transaction ID from payment provider"),
     *             @OA\Property(property="receipt", type="string", description="Receipt data from store"),
     *             @OA\Property(property="device_type", type="string", enum={"ios", "android"}, description="Device type"),
     *             @OA\Property(property="currency", type="string", description="Currency code"),
     *             @OA\Property(property="device_id", type="string", description="Device identifier"),
     *             @OA\Property(property="payment_amount", type="number", description="Amount paid")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Plan purchased successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function purchasePlan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'required',
            'transaction_id' => 'required',
            'receipt' => 'required',
            'device_type' => 'required',
            'currency' => 'required',
            'device_id' => 'required',
            'payment_amount' => 'required',
        ]);

        if ($this->validate($validator)) {
            try {
                $plan = Plan::find($request->plan_id);
                $receipt = $request->receipt;

                $payment_status = match (Str::lower($request->device_type)) {
                    'ios' => PlanPurchase::iOsReceiptValidator($receipt, 0, auth()->id()),
                    default => PlanPurchase::AndroidReceiptValidator($receipt, 0, auth()->id())
                };

                $purchase = new PlanPurchase;
                $purchase->user_id = auth()->id();
                $purchase->plan_id = $plan->id;
                $purchase->start_date = now();
                $purchase->end_date = $plan->validity > 0 ? now()->addMonths($plan->validity) : null;
                $purchase->transaction_id = $request->transaction_id ?? '';
                $purchase->payment_time = now()->toDateTimeString();
                $purchase->device_type = $request->device_type;
                $purchase->device_id = $request->device_id;
                $purchase->receipt = $receipt;
                $purchase->payment_status = $payment_status;
                $purchase->payment_amount = $request->payment_amount;
                $purchase->currency = $request->currency;
                $purchase->save();

                $message = $payment_status
                    ? trans('api_common.plan.purchase')
                    : 'Payment failed due to receipt is not valid.';

                return $this->successResponse([], $message);
            } catch (Exception $e) {
                return $this->errorResponse($e->getMessage() . $e->getLine(), trans('api_common.somewrong'));
            }
        }
    }

    /**
     * Get user's plan purchase history
     *
     * @OA\Get(
     *     path="/api/plan/history",
     *     tags={"Plans"},
     *     summary="Get purchase history",
     *     description="Retrieve user's subscription plan purchase history",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="History fetched successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function planHistory(): JsonResponse
    {
        $locale = App::getLocale();

        $plans = PlanPurchase::with([
            'planInfo' => fn($query) => $query->select([
                'id',
                "{$locale}_title as title",
                "{$locale}_description as description",
                'gcc_amount',
                'egypt_amount',
                'other_amount',
                'discount',
                'validity',
            ]),
        ])->where('user_id', Auth::id())->latest('id')->paginate(10);

        return $this->successResponse($plans, __('api_common.plan.history_success'));
    }

    /**
     * Stop/cancel active subscription plan
     *
     * @OA\Post(
     *     path="/api/plan/stop",
     *     tags={"Plans"},
     *     summary="Stop subscription",
     *     description="Cancel/stop an active subscription plan",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"plan_id"},
     *             @OA\Property(property="plan_id", type="integer", description="ID of the plan to stop")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Plan stopped successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function planStop(Request $request)
    {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'plan_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $plan_info = Plan::find($request->plan_id);
                $purchase = PlanPurchase::where('plan_id', $request->plan_id)->where('user_id', Auth::user()->id)->where('end_date', '>=', date('Y-m-d'))->first();
                if (!empty($purchase)) {
                    $purchase->is_stop = 1;
                    $purchase->save();
                    $this->status = 'true';
                    $this->message = trans('api_common.plan.stop');
                    $this->data = [];
                } else {
                    $this->status = 'false';
                    $this->message = trans('api_common.plan.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage() . $ex->getLine();
            }
        }
        $this->response();
    }

    /**
     * Initiate a new transaction for plan purchase
     *
     * @OA\Post(
     *     path="/api/plan/initiate",
     *     tags={"Plans"},
     *     summary="Initiate transaction",
     *     description="Create a new transaction for plan purchase",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function initiate(): JsonResponse
    {
        $transaction = Transaction::firstOrCreate([
            'user_id' => auth()->id(),
        ], [
            'plan_id' => Plan::first()->id,
            'status' => TransactionStatus::Pending,
            'type' => TransactionType::Subscribe,
        ]);

        return $this->successResponse($transaction);
    }

    /**
     * Cancel auto-renewal for subscription
     *
     * @OA\Post(
     *     path="/api/plan/cancel",
     *     tags={"Plans"},
     *     summary="Cancel auto-renewal",
     *     description="Disable auto-renewal for user's subscription",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Canceled Successfully!")
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function cancel(): JsonResponse
    {
        PlanPurchase::query()
            ->whereUserId(auth()->id())
            ->update(['is_auto_renew' => false]);

        return $this->successResponse(message: 'Canceled Successfully!');
    }
}

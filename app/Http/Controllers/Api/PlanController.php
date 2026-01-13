<?php

namespace App\Http\Controllers\Api;

use App\Enums\{TransactionStatus, TransactionType};
use App\Http\Controllers\ApiController;
use App\Models\{Plan, PlanPurchase, Transaction};
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;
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
     * @return JsonResponse
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Plans fetched successfully.","data":[{"id":1,"title":"Monthly Plan","description":"1 Month Subscription","gcc_amount":"20","egypt_amount":"100","other_amount":"5","discount":"10","validity":1}]}'])]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Plan purchased successfully.","data":[]}'])]
    #[QueryParameter(name: 'plan_id', type: 'int', required: true), QueryParameter(name: 'transaction_id', type: 'string', required: true), QueryParameter(name: 'receipt', type: 'string', required: true), QueryParameter(name: 'device_type', type: 'string', required: true, description: 'ios or android'), QueryParameter(name: 'currency', type: 'string', required: true), QueryParameter(name: 'device_id', type: 'string', required: true), QueryParameter(name: 'payment_amount', type: 'string', required: true)]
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
     * @return JsonResponse
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"History fetched successfully.","data":{"current_page":1,"data":[{"id":1,"start_date":"2024-01-01","end_date":"2024-02-01","payment_status":1,"plan_info":{"title":"Monthly Plan"}}]}}'])]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Plan stopped successfully.","data":[]}'])]
    #[QueryParameter(name: 'plan_id', type: 'int', required: true)]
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
     * @return JsonResponse
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Transaction initiated successfully.","data":{"id":1,"user_id":1,"plan_id":1,"status":"pending","type":"subscribe"}}'])]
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
     * @return JsonResponse
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Canceled Successfully!","data":[]}'])]
    public function cancel(): JsonResponse
    {
        PlanPurchase::query()
            ->whereUserId(auth()->id())
            ->update(['is_auto_renew' => false]);

        return $this->successResponse(message: 'Canceled Successfully!');
    }
}

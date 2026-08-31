<?php

namespace Modules\Subscription\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Modules\Subscription\Factories\SubscriptionOperationFactory;
use Modules\Subscription\Entities\SyriatelCallback;
use Modules\Subscription\Services\CallbackNormalizationService;
use Modules\Subscription\Services\CallbackUserResolver;

class SyriatelController extends ApiController
{
    private const TENANT_SHORT_CODE = 'syria';

    private $subscriptionOperationFactory;
    private $callbackNormalizationService;
    private $callbackUserResolver;

    public function __construct(SubscriptionOperationFactory $subscriptionOperationFactory, CallbackNormalizationService $callbackNormalizationService, CallbackUserResolver $callbackUserResolver)
    {
        $this->subscriptionOperationFactory = $subscriptionOperationFactory;
        $this->callbackNormalizationService = $callbackNormalizationService;
        $this->callbackUserResolver = $callbackUserResolver;
    }

    public function serviceAction(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'gsm' => 'required|digits:8',
            'action' => 'required|in:Act,Deact,Status',
            'service' => 'nullable|string',
            'res' => 'nullable|string',
        ]);

        if ($validation->fails()) {
            $this->status = 'false';
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeOperation('serviceAction', $request, 'Unable to execute Syriatel service action.');
    }

    public function sendMt(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'orig' => 'nullable|string',
            'dest' => ['required', 'regex:/^9639\d{8}$/'],
            'msg' => 'required|string',
            'type' => 'nullable|integer|between:0,5',
            'res' => 'nullable|string',
        ]);

        if ($validation->fails()) {
            $this->status = 'false';
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeOperation('sendMt', $request, 'Unable to send MT message via Syriatel.');
    }

    public function sendNews(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'agency' => 'nullable|string',
            'cat' => 'nullable|string',
            'msg' => 'required|string',
            'lang' => 'nullable|in:A,E',
            'res' => 'nullable|string',
        ]);

        if ($validation->fails()) {
            $this->status = 'false';
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeOperation('sendNews', $request, 'Unable to send Syriatel news message.');
    }

    public function chargeCustomer(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'transactionId' => 'required|digits:12',
            'username' => 'nullable|string',
            'password' => 'nullable|string',
            'msisdn' => ['required', 'regex:/^9639\d{8}$/'],
            'voucherID' => 'required|string',
        ]);

        if ($validation->fails()) {
            $this->status = 'false';
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeOperation('chargeCustomer', $request, 'Unable to charge customer via Syriatel.');
    }

    public function callback(Request $request)
    {
        $validation = Validator::make($request->query(), [
            'transactionId' => 'required|string',
            'gsm' => 'required_without:msisdn|nullable|digits:8',
            'msisdn' => ['required_without:gsm', 'nullable', 'regex:/^9639\d{8}$/'],
            'status' => 'required_without:res|nullable|string',
            'res' => 'required_without:status|nullable|string',
            'action' => 'nullable|string',
            'service' => 'nullable|string',
            'voucherID' => 'nullable|string',
            'reason' => 'nullable|string',
        ]);

        if ($validation->fails()) {
            return $this->callbackResponse('false', 'CALLBACK_INVALID_PARAMETERS', [
                'description' => $validation->errors()->first(),
            ], 422);
        }

        $userId = $this->callbackUserResolver->resolveUserId($request->input('msisdn') ?: $request->input('gsm'));

        SyriatelCallback::create([
            'user_id' => $userId,
            'gsm' => $request->input('gsm'),
            'msisdn' => $request->input('msisdn'),
            'action' => $request->input('action'),
            'service' => $request->input('service'),
            'res' => $request->input('res'),
            'transactionId' => $request->input('transactionId'),
            'voucherID' => $request->input('voucherID'),
            'status' => $request->input('status'),
            'reason' => $request->input('reason'),
            'payload' => $request->all(),
        ]);

        $this->callbackNormalizationService->store('syria', $request);

        return $this->callbackResponse('true', 'Callback received successfully');
    }

    private function callbackResponse(string $status, string $message, array $data = [], int $httpStatus = 200): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'data' => $data,
            'token' => '',
            'user_status' => 'true',
            'request_data' => [],
        ], $httpStatus);
    }

    private function executeOperation(string $operation, Request $request, string $errorMessage): void
    {
        try {
            $selectedOperation = $this->subscriptionOperationFactory->make($operation, self::TENANT_SHORT_CODE);
            $response = call_user_func($selectedOperation['handler'], $request);

            $this->status = 'true';
            $this->message = $selectedOperation['successMessage'];
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = 'false';
            $this->message = $errorMessage;
            $this->data = [];
        }

        $this->response();
    }
}

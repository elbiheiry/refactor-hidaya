<?php

namespace Modules\Subscription\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\QueryException;
use Modules\Subscription\Factories\SubscriptionOperationFactory;
use Modules\Subscription\Entities\SyriatelCallback;
use Modules\Subscription\Entities\SyriatelInboundMessage;
use Modules\Subscription\Entities\SyriatelSubscriber;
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
            'type' => 'nullable|integer|in:0,1,2,3,5',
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

    public function sync(Request $request): JsonResponse
    {
        if (!preg_match('/^\d{8}$/', (string) $request->query('gsm'))) {
            return $this->syncResponse('FAILED', 'The synchronization was unsuccessful.', 1);
        }

        if (!in_array((string) $request->query('status'), ['1', '-1'], true)) {
            return $this->syncResponse('FAILED', 'The synchronization was unsuccessful.', 2);
        }

        if (!$this->hasValidProviderCredentials($request)) {
            return $this->syncResponse('FAILED', 'The synchronization was unsuccessful.', 3);
        }

        SyriatelSubscriber::updateOrCreate(
            ['gsm' => $request->query('gsm')],
            ['is_active' => $request->query('status') === '1']
        );

        return $this->syncResponse('OK', 'The synchronization was completed successfully', 0);
    }

    public function receiveMo(Request $request): JsonResponse
    {
        if (!preg_match('/^\d{8}$/', (string) $request->query('gsm'))) {
            return $this->moResponse('FAILED', 1);
        }

        if (!$request->query->has('message') || !is_string($request->query('message'))) {
            return $this->moResponse('FAILED', 2);
        }

        if (!$this->hasValidProviderCredentials($request)) {
            return $this->moResponse('FAILED', 3);
        }

        if (!mb_check_encoding($request->query('message'), 'UTF-8')) {
            return $this->moResponse('FAILED', 4);
        }

        if ($request->query('shortcode') !== config('syriatel.provider_shortcode')) {
            return $this->moResponse('FAILED', 5);
        }

        if (!$request->filled('messageid')) {
            return $this->moResponse('FAILED', 2);
        }

        if (!in_array((string) $request->query('lang'), ['0', '8'], true)) {
            return $this->moResponse('FAILED', 7);
        }

        if (SyriatelInboundMessage::where('messageid', $request->query('messageid'))->exists()) {
            return $this->moResponse('FAILED', 6);
        }

        try {
            SyriatelInboundMessage::create([
                'messageid' => (string) $request->query('messageid'),
                'shortcode' => $request->query('shortcode'),
                'gsm' => $request->query('gsm'),
                'message' => $request->query('message'),
                'lang' => $request->query('lang'),
                'payload' => $request->query(),
            ]);
        } catch (QueryException $exception) {
            return $this->moResponse('FAILED', 6);
        }

        return $this->moResponse('OK', 0);
    }

    private function hasValidProviderCredentials(Request $request): bool
    {
        return hash_equals((string) config('syriatel.provider_username'), (string) $request->query('username'))
            && hash_equals((string) config('syriatel.provider_password'), (string) $request->query('password'));
    }

    private function syncResponse(string $status, string $description, int $errorCode): JsonResponse
    {
        return response()->json([
            'sync_status' => $status,
            'prov_description' => $description,
            'prov_error_code' => $errorCode,
        ]);
    }

    private function moResponse(string $status, int $errorCode): JsonResponse
    {
        return response()->json([
            'msg_status' => $status,
            'prov_description' => $status === 'OK'
                ? 'The message was sent successfully'
                : 'The message failed to send successfully',
            'prov_error_code' => $errorCode,
        ]);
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

            $this->status = ($response['successful'] ?? true) ? 'true' : 'false';
            $this->message = ($response['successful'] ?? true) ? $selectedOperation['successMessage'] : $errorMessage;
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = 'false';
            $this->message = $errorMessage;
            $this->data = [];
        }

        $this->response();
    }
}

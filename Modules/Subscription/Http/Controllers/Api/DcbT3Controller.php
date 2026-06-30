<?php

namespace Modules\Subscription\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Subscription\Entities\DcbT3Callback;
use Modules\Subscription\Factories\SubscriptionOperationFactory;
use Modules\Subscription\Services\CallbackNormalizationService;
use Modules\Subscription\Services\CallbackUserResolver;

class DcbT3Controller extends ApiController
{
    private const TENANT_SHORT_CODE = 'dcb_t3';

    private $subscriptionOperationFactory;
    private $callbackNormalizationService;
    private $callbackUserResolver;

    /**
     * Inject the subscription operation factory used to resolve tenant-specific handlers.
     */
    public function __construct(SubscriptionOperationFactory $subscriptionOperationFactory, CallbackNormalizationService $callbackNormalizationService, CallbackUserResolver $callbackUserResolver)
    {
        $this->subscriptionOperationFactory = $subscriptionOperationFactory;
        $this->callbackNormalizationService = $callbackNormalizationService;
        $this->callbackUserResolver = $callbackUserResolver;
    }

    /**
     * Request and return an OAuth access token from the DCB partner service.
     */
    public function generateAccessToken(Request $request)
    {
        $this->executeOperation('generateAccessToken');
    }

    /**
     * Validate input and fetch subscription/package eligibility for the current subscriber flow.
     */
    public function getServiceEligibility(Request $request)
    {
        $validation = Validator::make(array_merge($request->all(), [
            'x_acr' => $request->header('X-ACR', $request->input('x_acr')),
        ]), [
            'sourceTransactionId' => 'nullable|string|size:36',
            'x_acr'              => 'nullable|string|regex:/^[0-9a-fA-F]+$/',
        ]);

        if ($validation->fails()) {
            $this->status = 'false';
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeOperation('getServiceEligibility', $request, 'Unable to fetch service eligibility.');
    }

    /**
     * Validate request payload and request redirect qualification for the online purchase flow.
     */
    public function productOfferingQualification(Request $request)
    {
        $validation = Validator::make(array_merge($request->all(), [
            'x_acr' => $request->header('X-ACR', $request->input('x_acr')),
        ]), [
            'sourceTransactionId'  => 'nullable|string|size:36',
            'package_id'           => 'nullable|string',   // defaults to config dcb_t3.package_id_trial/standard
            'with_trial'           => 'nullable|boolean',  // true = trial package (default), false = standard
            'partner_redirect_url' => 'required|url',
            'client_txn_id'        => 'required|string',
            'purchase_frequency'   => 'required|in:daily,weekly,monthly',
            'partner_name'         => 'nullable|string',
            'service_id'           => 'nullable|string',
            'x_acr'                => 'nullable|string|regex:/^[0-9a-fA-F]+$/',
        ]);

        if ($validation->fails()) {
            $this->status = 'false';
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeOperation('productOfferingQualification', $request, 'Unable to request product offering qualification.');
    }

    /**
     * Validate request payload and request redirect qualification for the offline purchase flow.
     */
    public function productOfferingQualificationOffline(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'sourceTransactionId'  => 'nullable|string|size:36',
            'package_id'           => 'nullable|string',   // defaults to config dcb_t3.package_id_trial/standard
            'with_trial'           => 'nullable|boolean',  // true = trial package (default), false = standard
            'partner_redirect_url' => 'required|url',
            'client_txn_id'        => 'required|string',
            'purchase_frequency'   => 'required|in:daily,weekly,monthly',
            'partner_name'         => 'nullable|string',
            'service_id'           => 'nullable|string',
        ]);

        if ($validation->fails()) {
            $this->status = 'false';
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeOperation('productOfferingQualificationOffline', $request, 'Unable to request offline qualification.');
    }

    /**
     * Accept callback notifications from the DCB provider and return a normalized response.
     */
    public function callback(Request $request)
    {
        $userId = $this->callbackUserResolver->resolveUserId($request->input('msisdn') ?: $request->input('MSISDN'));

        DcbT3Callback::create([
            'user_id' => $userId,
            'sourceTransactionId' => $request->input('sourceTransactionId'),
            'apiGatewayTransactionId' => $request->input('apiGatewayTransactionId'),
            'status' => $request->input('status'),
            'subscription_id' => $request->input('subscription-id') ?? $request->input('subscription_id'),
            'reason' => $request->input('reason'),
            'payload' => $request->all(),
        ]);

        $this->callbackNormalizationService->store('dcb_t3', $request);

        $this->status = 'true';
        $this->message = 'Callback received successfully';
        $this->data = [
            'sourceTransactionId' => $request->input('sourceTransactionId'),
            'apiGatewayTransactionId' => $request->input('apiGatewayTransactionId'),
            'status' => $request->input('status'),
            'subscription-id' => $request->input('subscription-id'),
            'reason' => $request->input('reason'),
        ];

        $this->response();
    }

    /**
     * Resolve and execute a mapped tenant operation, then return standardized API output.
     */
    private function executeOperation(string $operation, ?Request $request = null, string $errorMessage = ''): void
    {
        try {
            $selectedOperation = $this->subscriptionOperationFactory->make($operation, self::TENANT_SHORT_CODE);
            $handler = $selectedOperation['handler'];
            $response = $request ? call_user_func($handler, $request) : call_user_func($handler);

            $this->status = 'true';
            $this->message = $selectedOperation['successMessage'];
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = 'false';
            $this->message = $errorMessage ?: $th->getMessage();
            $this->data = [];
        }

        $this->response();
    }
}

<?php

namespace Modules\Subscription\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Subscription\Entities\DcbT3Callback;
use Modules\Subscription\Factories\SubscriptionOperationFactory;
use Modules\Subscription\Services\CallbackNormalizationService;
use Modules\Subscription\Services\CallbackUserResolver;
use Modules\Subscription\Services\DcbT3;
use Modules\Subscription\Services\DcbT3Exception;
use Illuminate\Support\Facades\DB;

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
        return $this->executeOperation('generateAccessToken');
    }

    /** No provider transaction: expose current enrichment and configured Wi-Fi packages. */
    public function checkoutContext(Request $request)
    {
        $acr = DcbT3::subscriberAcr($request);
        $packages = [];
        if ($id = config('dcb_t3.package_id_standard')) {
            $packages[] = [
                'id' => $id,
                'with_trial' => false,
                'purchase_frequency' => config('dcb_t3.purchase_frequency', 'daily'),
                'price' => (float) config('dcb_t3.price', 5.00),
                'currency' => config('dcb_t3.currency', 'ZAR'),
            ];
        }

        return $this->successResponse([
            'x_acr' => $acr,
            'connectionType' => $acr !== null ? 'mobile' : 'wifi',
            'packages' => $packages,
        ])->header('Cache-Control', 'no-store, private');
    }

    /** Read only the outcome for an unguessable checkout reference, never subscriber details. */
    public function checkoutStatus(string $sourceTransactionId)
    {
        $validation = Validator::make(['id' => $sourceTransactionId], ['id' => 'required|uuid']);
        if ($validation->fails()) {
            return $this->errorResponse([], 'Invalid checkout reference.')->setStatusCode(422);
        }
        $callback = DcbT3Callback::where('sourceTransactionId', $sourceTransactionId)
            ->latest()->first();

        return $this->successResponse([
            'status' => $callback ? trim($callback->status) : 'PENDING',
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Validate input and fetch subscription/package eligibility for the current subscriber flow.
     */
    public function getServiceEligibility(Request $request)
    {
        if ($error = $this->invalidJsonResponse($request)) {
            return $error;
        }
        $validation = Validator::make(array_merge($request->all(), [
            'x_acr' => DcbT3::subscriberAcr($request),
        ]), [
            'sourceTransactionId' => 'nullable|uuid',
            'x_acr'              => 'nullable|string',
        ]);

        if ($validation->fails()) {
            $this->status = 'false';
            $this->message = $validation->errors()->first();
            $this->data = [];
            return $this->errorResponse([], $this->message);
        }

        return $this->executeOperation('getServiceEligibility', $request, 'Unable to fetch service eligibility.');
    }

    /**
     * Validate request payload and request redirect qualification for the online purchase flow.
     */
    public function productOfferingQualification(Request $request)
    {
        if ($error = $this->invalidJsonResponse($request)) {
            return $error;
        }
        $validation = Validator::make(array_merge($request->all(), [
            'x_acr' => DcbT3::subscriberAcr($request),
        ]), [
            'sourceTransactionId'  => 'nullable|uuid',
            'package_id'           => 'nullable|string',   // defaults to config dcb_t3.package_id_trial/standard
            'with_trial'           => 'nullable|boolean',  // defaults to the standard package
            'partner_redirect_url' => 'required|url',
            'client_txn_id'        => 'required|string',
            'purchase_frequency'   => 'required|in:daily,weekly,monthly',
            'partner_name'         => 'nullable|string',
            'service_id'           => 'nullable|string',
            'x_acr'                => 'nullable|string',
        ]);

        if ($validation->fails()) {
            $this->status = 'false';
            $this->message = $validation->errors()->first();
            $this->data = [];
            return $this->errorResponse([], $this->message);
        }

        return $this->executeOperation('productOfferingQualification', $request, 'Unable to request product offering qualification.');
    }

    /**
     * Validate request payload and request redirect qualification for the offline purchase flow.
     */
    public function productOfferingQualificationOffline(Request $request)
    {
        if ($error = $this->invalidJsonResponse($request)) {
            return $error;
        }
        $validation = Validator::make($request->all(), [
            'sourceTransactionId'  => 'nullable|uuid',
            'package_id'           => 'nullable|string',   // defaults to config dcb_t3.package_id_trial/standard
            'with_trial'           => 'nullable|boolean',  // defaults to the standard package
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
            return $this->errorResponse([], $this->message);
        }

        return $this->executeOperation('productOfferingQualificationOffline', $request, 'Unable to request offline qualification.');
    }

    /**
     * Accept callback notifications from the DCB provider and return a normalized response.
     */
    public function callback(Request $request)
    {
        if ($error = $this->invalidJsonResponse($request)) {
            return $error;
        }
        $validation = Validator::make($request->all(), [
            'sourceTransactionId' => 'required|string',
            'apiGatewayTransactionId' => 'required|string',
            'status' => 'required|string',
            'action' => 'prohibited',
        ]);
        if ($validation->fails()) {
            return $this->errorResponse([], $validation->errors()->first())->setStatusCode(422);
        }
        $userId = $this->callbackUserResolver->resolveUserId($request->input('msisdn') ?: $request->input('MSISDN'));

        DB::transaction(function () use ($request, $userId) {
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
        });

        $this->status = 'true';
        $this->message = 'Callback received successfully';
        $this->data = [
            'sourceTransactionId' => $request->input('sourceTransactionId'),
            'apiGatewayTransactionId' => $request->input('apiGatewayTransactionId'),
            'status' => $request->input('status'),
            'subscription-id' => $request->input('subscription-id') ?? $request->input('subscription_id'),
            'reason' => $request->input('reason'),
        ];

        return $this->successResponse($this->data, $this->message);
    }

    /**
     * Reject JSON comments and non-object bodies before Laravel silently discards them.
     */
    private function invalidJsonResponse(Request $request)
    {
        if ($request->isJson() && $request->getContent() !== '') {
            $decoded = json_decode($request->getContent());
            if (json_last_error() !== JSON_ERROR_NONE || !is_object($decoded)) {
                return $this->errorResponse([], 'Request body must be a valid JSON object without comments.')->setStatusCode(400);
            }
        }

        return null;
    }

    private function executeOperation(string $operation, ?Request $request = null, string $errorMessage = '')
    {
        try {
            $selectedOperation = $this->subscriptionOperationFactory->make($operation, self::TENANT_SHORT_CODE);
            $handler = $selectedOperation['handler'];
            $response = $request ? call_user_func($handler, $request) : call_user_func($handler);

            $this->status = 'true';
            $this->message = $selectedOperation['successMessage'];
            $this->data = $response;
        } catch (DcbT3Exception $exception) {
            return $this->errorResponse($exception->providerResponse, $exception->getMessage());
        } catch (\Throwable $th) {
            report($th);
            $this->status = 'false';
            $this->message = $errorMessage ?: $th->getMessage();
            $this->data = [];
        }

        return $this->status === 'true'
            ? $this->successResponse($this->data, $this->message)
            : $this->errorResponse($this->data, $this->message);
    }
}

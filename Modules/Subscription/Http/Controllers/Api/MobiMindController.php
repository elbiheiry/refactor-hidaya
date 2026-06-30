<?php

namespace Modules\Subscription\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Subscription\Factories\SubscriptionOperationFactory;
use Modules\Subscription\Services\CallbackNormalizationService;
use Modules\User\Entities\User;

class MobiMindController extends ApiController
{
    private const TENANT_SHORT_CODE = 'ksa';

    private $subscriptionOperationFactory;
    private $callbackNormalizationService;

    public function __construct(SubscriptionOperationFactory $subscriptionOperationFactory, CallbackNormalizationService $callbackNormalizationService)
    {
        $this->subscriptionOperationFactory = $subscriptionOperationFactory;
        $this->callbackNormalizationService = $callbackNormalizationService;
    }

    public function antiFraud(Request $request)
    {
        $this->executeOperation('antiFraud', $request);
    }

    public function pinRequest(Request $request)
    {
        $this->executeOperation('pinRequest', $request);
    }

    public function pinApprove(Request $request)
    {
        $this->executeOperation('pinApprove', $request);
    }

    public function syncUser(Request $request)
    {
        $this->executeOperation('syncUser', $request, '', true);
    }

    public function callBack(Request $request)
    {
        $this->callbackNormalizationService->store('ksa', $request);
        $this->executeOperation('callBack', $request);
    }

    public function unsubscribe(Request $request)
    {
        $this->executeOperation('unsubscribe', $request);
    }

    public function sendSMS(Request $request)
    {
        try {
            $phone = Str::replace('966', '', $request->input('phone'));
            $user = User::where('phone_number', $phone)->first();
            $password = rand(10000000, 99999999);
            $user->password = bcrypt($password);
            $user->save();

            $request['message'] = $request->input('locale') == 'ar' ? 'شكرا لاستخدامك هدايا، يرجى استخدام كلمة المرور التالية لدخول الحساب:' : 'Thank you for Subscribing to Hidaya, please use the following password to enter your account: ';
            $request['password'] = $password;
            $request['username'] = strlen($user->phone_number) > 9 ? $user->phone_number : $user->phone_code . $user->phone_number;
            $request['dynamic'] = 1;
            $request['channelID'] = $request->channelID ?? $user->transactions()->latest()->first()->channel_id;

            $operation = $this->subscriptionOperationFactory->make('sendSMS', self::TENANT_SHORT_CODE);
            $response = call_user_func($operation['handler'], $request);

            $this->status = "true";
            $this->message = $operation['successMessage'];
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = $th->getMessage();
            $this->data = [];
        }
        $this->response();
    }

    public function sendSMSTest(Request $request)
    {
        try {
            $request['phone'] = 1001260479815363;
            $user = User::where('phone_number', $request['phone'])->first();
            $password = rand(10000000, 99999999);
            $user->password = bcrypt($password);
            $user->save();

            $request['message'] = $request->input('locale') == 'ar' ? 'شكرا لاستخدامك هدايا، يرجى استخدام كلمة المرور التالية لدخول الحساب:' : 'Thank you for Subscribing to Hidaya, please use the following password to enter your account: ';
            $request['password'] = $password;
            $request['username'] = strlen($user->phone_number) > 9 ? $user->phone_number : $user->phone_code . $user->phone_number;
            $request['dynamic'] = 1;
            $request['channelID'] = $request->channelID ?? $user->transactions()->latest()->first()->channel_id;

            $operation = $this->subscriptionOperationFactory->make('sendSMS', self::TENANT_SHORT_CODE);
            $response = call_user_func($operation['handler'], $request);

            $this->status = "true";
            $this->message = $operation['successMessage'];
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = $th->getMessage();
            $this->data = [];
        }
        $this->response();
    }

    public function getIp(Request $request)
    {
        $forwarded = $request->header('X-Forwarded-For');
        $ip = $forwarded ? trim(explode(',', $forwarded)[0]) : $request->ip();

        return response()->json(['ip' => $ip]);
    }

    private function executeOperation(string $operation, Request $request, string $fallbackMessage = '', bool $useExceptionMessageAsData = false): void
    {
        try {
            $selectedOperation = $this->subscriptionOperationFactory->make($operation, self::TENANT_SHORT_CODE);
            $response = call_user_func($selectedOperation['handler'], $request);

            $this->status = "true";
            $this->message = $selectedOperation['successMessage'];
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = $fallbackMessage;
            $this->data = $useExceptionMessageAsData ? $th->getMessage() : [];
        }

        $this->response();
    }
}

<?php

namespace Modules\Subscription\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Modules\Subscription\Factories\SubscriptionOperationFactory;
use Modules\User\Entities\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class DigiMatrixController extends ApiController
{
    private const TENANT_SHORT_CODE = 'libya';

    private $subscriptionOperationFactory;

    public function __construct(SubscriptionOperationFactory $subscriptionOperationFactory)
    {
        $this->subscriptionOperationFactory = $subscriptionOperationFactory;
    }

    public function authLogin(Request $request)
    {
        $this->executeLibyaOperation('authLogin', null, trans('api_user.login.error'));
    }

    public function protectedScript(Request $request)
    {
        $this->executeLibyaOperation('protectedScript', null, trans('api_user.login.error'));
    }

    public function login(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeLibyaOperation('login', $request, trans('api_user.login.error'));
    }

    public function loginConfirm(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
            "otp" => 'required',
            // "uuid" => 'required'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
            'otp.required' => 'OTP is required',
            // 'uuid.required' => 'Package ID is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeLibyaOperation('loginConfirm', $request, trans('api_user.forgot.invalid_otp'));
    }

    public function subscriberDetails(Request $request)
    {
        $is_user = false;
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);

            $user = User::where('phone_number', str_replace('218', '', $phone))->first();

            if ($user) {
                $is_user = true;
                $user->is_deleted = 0;
                $user->status = 1;

                $user->save();
            }
        }
        $this->executeLibyaOperation('subscriberDetails', $request, '', function () use ($is_user) {
            $this->data['is_user'] = $is_user;
        });
    }

    public function unsubscribe(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeLibyaOperation('unsubscribe', $request);
    }

    public function unsubscribeConfirm(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
            "otp" => 'required',
            "platform" => 'required'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
            'otp.required' => 'OTP is required',
            'platform.required' => 'Device type is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeLibyaOperation('unsubscribeConfirm', $request);
    }

    public function upgrade(Request $request)
    {
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
            "uuid" => 'required'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
            'uuid.required' => 'Package ID is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeLibyaOperation('upgrade', $request);
    }

    public function upgradeConfirm($request)
    {
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
            "otp" => 'required',
            "device_type" => 'required',
            "uuid" => 'required'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
            'otp.required' => 'OTP is required',
            'device_type.required' => 'Device type is required',
            'uuid.required' => 'Package ID is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeLibyaOperation('upgradeConfirm', $request);
    }

    public function logoutUserOnUnsubscribe(Request $request)
    {
        try {
            $phone = str_replace("218", "", $request->phone);
            $user = User::where('phone_number', $phone)->first();

            // $deleteAllToken = $user->token()->id;
            $user->AauthAcessToken()->delete();

            $this->status = "true";
            $this->message = "User logged out successfully";
            $this->data = [];
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        $this->response();
    }

    public function sendSMSTemplate(Request $request)
    {
        if ($request->has('msisdn')) {
            $phone = str_replace("2180", "218", $request->msisdn);
            $request->merge(['msisdn' => $phone]);
        }
        try {
            $user_phone = str_replace("218", "", $request->msisdn);
            $user = User::where('phone_number', $user_phone)->first();
            if (!$user) {
                $user = new User();
                $user->phone_number = $user_phone;
                $user->phone_code = "218";
                $password = rand(10000000, 99999999);
                // $password = '123456789';
                $user->password = bcrypt($password);
                $user->role_id = 2;
                $user->save();
            } else {
                $password = rand(10000000, 99999999);
                // $password = '123456789';
                $user->password = bcrypt($password);
                $user->is_deleted = 0;
                $user->status = 1;

                $user->save();
            }

            $data = [
                'phone' => '218' . $user->phone_number,
                'password' => $password,
                'type' => 'account'
            ];

            $operation = $this->subscriptionOperationFactory->make('sendSMS', self::TENANT_SHORT_CODE);
            $response = call_user_func($operation['handler'], $data);

            $this->status = "true";
            $this->message = $operation['successMessage'];
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = trans('api_user.login.error');
            $this->data = [];
        }

        $this->response();
    }

    public function sendSMSTemplateToAllUsers(Request $request)
    {
        ini_set('max_execution_time', 3000);
        try {
            $operation = $this->subscriptionOperationFactory->make('sendSMS', self::TENANT_SHORT_CODE);
            $excludeDates = [
                '2025-07-10',
                Carbon::today()->toDateString(),
                Carbon::yesterday()->toDateString()
            ];
            User::whereNotIn('id', [1, 2, 351])
                ->whereNotIn(DB::raw('DATE(updated_at)'), $excludeDates)
                ->chunk(200, function ($users) use ($operation) {
                    foreach ($users as $user) {
                        $password = Str::random(10);
                        $user->password = bcrypt($password);
                        $user->is_deleted = 0;
                        $user->status = 1;
                        $user->save();

                        $data = [
                            'phone' => '218' . $user->phone_number,
                            'password' => $password,
                            'type' => 'account'
                        ];
                        call_user_func($operation['handler'], $data);
                    }
                });

            $this->status = "true";
            $this->message = $operation['successMessage'];
            $this->data = [];
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = trans('api_user.login.error');
            $this->data = [];
        }

        return $this->response();
    }

    public function subscriptionActivation(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }

        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeLibyaOperation('subscriptionActivation', $request, trans('api_user.login.error'));

        return;
    }

    public function subscriptionActivationConfirm(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }

        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
            "otp" => 'required',
            "platform" => 'required',
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
            'otp.required' => 'OTP is required',
            'platform.required' => 'Device type is required',
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        $this->executeLibyaOperation('subscriptionActivationConfirm', $request, trans('api_user.login.error'));

        return;
    }

    private function executeLibyaOperation(string $operation, ?Request $request = null, string $errorMessage = '', ?callable $onSuccess = null): void
    {
        try {
            $selectedOperation = $this->subscriptionOperationFactory->make($operation, self::TENANT_SHORT_CODE);
            $handler = $selectedOperation['handler'];
            $response = $request ? call_user_func($handler, $request) : call_user_func($handler);

            $this->status = "true";
            $this->message = $selectedOperation['successMessage'];
            $this->data = $response;

            if ($onSuccess) {
                $onSuccess($response);
            }
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = $errorMessage;
            $this->data = [];
        }

        $this->response();
    }
}

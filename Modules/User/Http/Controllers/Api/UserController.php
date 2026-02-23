<?php

namespace Modules\User\Http\Controllers\Api;

use Intervention\Image\Facades\Image;
use App\Lib\Infobip;
use App\Transformers\{DuaTransformer, MusicTransformer, QuranTransformer, AthkarTransformer, ReciterTransformer};
use Modules\Location\Entities\{City, Country, Region};
use Modules\User\Entities\{
    User,
    UserOtp,
    UserBlock,
    UserDevices,
};
use Modules\Common\Entities\{
    ConversationMedia,
    Favorite,
    Friend,
    Stream,
    GuestLogin,
    Message,
};
use Modules\Subscription\Entities\PlanPurchase;
use Modules\Music\Entities\MusicAlbum;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Lib\PushNotification;
use Illuminate\Support\Facades\{DB, App, Auth, Hash, Mail, Config, Storage, Password, Validator, Cache};
use App\Http\Controllers\ApiController;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\Athkar\Entities\AthkarCategory;
use Modules\Banner\Entities\Banner as EntitiesBanner;
use Modules\Dua\Entities\DuaCategory as EntitiesDuaCategory;
use Modules\Quran\Entities\Chapter;
use Modules\Radio\Entities\Playlist;
use Modules\Radio\Entities\TimeSlot;
use Modules\Reciter\Entities\Reciter;
use Modules\Reel\Entities\Reel;
use Modules\Radio\Entities\Channel;

class UserController extends ApiController
{

    public function __construct()
    {
        if (isset(getallheaders()['lang']))
            App::setLocale(getallheaders()['lang']);
        elseif (isset(getallheaders()['Lang']))
            App::setLocale(getallheaders()['Lang']);
    }

    /**
     * Check if user credentials are available and send OTP for verification
     *
     * @OA\Post(
     *     path="/api/user/check",
     *     tags={"Authentication"},
     *     summary="Check user credentials and send OTP",
     *     description="Validates phone number and email, then sends OTP for verification",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"phone_number","email","phone_code"},
     *             @OA\Property(property="phone_number", type="string", example="1234567890", description="User's phone number"),
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com", description="User's email address"),
     *             @OA\Property(property="phone_code", type="string", example="+1", description="Country phone code"),
     *             @OA\Property(property="username", type="string", example="johndoe", description="Optional username")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="OTP sent successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="OTP sent successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="phone_code", type="string", example="+1"),
     *                 @OA\Property(property="phone_number", type="string", example="1234567890"),
     *                 @OA\Property(property="email", type="string", example="user@example.com"),
     *                 @OA\Property(property="otp_code", type="string", example="123456")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="The Phone Number entered is already registered.")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function userCheck(Request $request)
    {
        $message = [
            'phone_number.unique' => 'The Phone Number entered is already registered.',
            'email.unique' => 'The email entered is already registered.',
        ];
        $input = $request->all();
        $rules = [
            'phone_code' => 'required',
            'phone_number' => 'required|unique:users,phone_number,NULL,id,is_deleted,0',
            'email' => 'required|email|unique:users,email,NULL,id,is_deleted,0',
        ];
        $validator = Validator::make($request->all(), $rules, $message);
        if ($this->validate($validator)) {
            $otp_code = generateOtp();
            $otp = UserOtp::where(['phone_code' => $request->phone_code, 'phone_number' => $request->phone_number])->first();
            if (!isset($otp)) {
                $otp = new UserOtp;
                $otp->phone_code = $request->phone_code;
                $otp->phone_number = $request->phone_number;
                $otp->email = !empty($request['email']) ? $request['email'] : '';
                $otp->username = !empty($request['username']) ? $request['username'] : '';
            }
            $otp->otp_code = $otp_code;
            $otp->save();
            sendInfobipMessage('Hidaya: Your OTP for verification is ' . $otp_code, $request->phone_code, $request->phone_number);
            app(Infobip::class)->whatsappOtp($otp_code, $request->phone_code . $request->phone_number);
            if (isset($input['email']) && $input['email'] != '') {
                $data = ['email' => $input['email'], 'otp_code' => $otp_code, 'user_name' => @$input['name']];
                $email_subject = 'Account verification code';
                Mail::send('emails.registration_otp', $data, function ($message) use ($email_subject, $data) {
                    $message->to($data['email'], config('app.name'))->subject($email_subject);
                });
            }
            //sendOtp($user->phone_number, $user->phone_code, 'signup', $temp_passord);
            $this->status = "true";
            $this->message = trans('api_common.new_otp');
            $this->data = $otp;
        }
        $this->response();
    }

    /**
     * Handle user social login (Facebook, Google, Apple)
     *
     * @OA\Post(
     *     path="/api/user/social",
     *     tags={"Authentication"},
     *     summary="Social media login",
     *     description="Login or register user via social media (Facebook, Google, Apple)",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"social_type","social_id","device_id","device_type","device_token"},
     *             @OA\Property(property="social_type", type="string", enum={"google", "facebook", "apple"}, example="google"),
     *             @OA\Property(property="social_id", type="string", example="1234567890", description="Social media user ID"),
     *             @OA\Property(property="device_id", type="string", example="device123"),
     *             @OA\Property(property="device_type", type="string", enum={"ANDROID", "IOS"}, example="ANDROID"),
     *             @OA\Property(property="device_token", type="string", example="fcm_token_here"),
     *             @OA\Property(property="name", type="string", example="John Doe", description="Optional user name"),
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com", description="Optional email"),
     *             @OA\Property(property="profile_picture", type="string", example="https://example.com/avatar.jpg", description="Optional profile picture URL")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Login successful"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="John Doe"),
     *                     @OA\Property(property="email", type="string", example="john@example.com")
     *                 ),
     *                 @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGc...")
     *             )
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function userSocial(Request $request)
    {
        $message = [
            'social_id.unique' => 'The you are already registered.',
        ];
        $input = $request->all();
        $rules = [
            'social_type' => 'required',
            'social_id' => 'required',
            'device_id' => 'required',
            'device_type' => 'required',
            //'email' => 'required',
        ];
        $validator = Validator::make($request->all(), $rules, $message);
        if ($this->validate($validator)) {
            $user = User::where(['social_type' => $request->social_type, 'social_id' => $request->social_id])->where('role_id', 2)->first();
            $useremail = User::where(['email' => $request->email])->where('role_id', 2)->first();
            if (!isset($user) && isset($useremail)) {
                $user = $useremail;
            }
            if (isset($user)) {
                /* UserDevices */
                $userDevice = UserDevices::where('device_type', $input['device_type'])->where('user_id', $user->id)->first();
                if (!isset($userDevice)) {
                    $userDevice = new UserDevices;
                    $userDevice->user_id = $user->id;
                    $userDevice->device_type = $input['device_type'];
                } else {
                    $userDevice->device_id = $input['device_id'];
                }
                $userDevice->save();
            } else {
                $user = new User;
                $user->name = !empty($input['name']) ? $input['name'] : '';
                $user->email = !empty($input['email']) ? $input['email'] : '';
                $user->phone_code = !empty($input['phone_code']) ? $input['phone_code'] : '';
                $user->phone_number = !empty($input['phone_number']) ? $input['phone_number'] : '';
                //$user->country_code = !empty($input['country_code']) ? $input['country_code'] : '';
                $user->password = '';
                $user->gender = !empty($input['gender']) ? $input['gender'] : '';
                //$user->address = !empty($input['address']) ? $input['address'] : '';
                //$user->dob = !empty($input['dob']) ? $input['dob'] : '';
                $user->role_id = 2;
                $user->status = '1';
                $user->is_default_password = 0;
                $user->is_password = 1;
                $user->social_type = $input['social_type'];
                $user->social_id = $input['social_id'];
                if (!empty($request->file('profile_picture'))) {
                    $extension = $request->file('profile_picture')->getClientOriginalExtension();
                    if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                        $fileNameExt = time();
                        $fileName = $fileNameExt . '.' . $extension;
                        $imagePath = 'users';
                        $s = Storage::put($imagePath, $request->file('profile_picture'));
                        $user->profile_picture = $s;
                    } else {
                        $user->profile_picture = '';
                    }
                } else {
                    $user->profile_picture = '';
                }
                $user->save();
                /* UserDevices */
                $userDevice = UserDevices::where('device_type', $input['device_type'])->where('user_id', $user->id)->first();
                if (!isset($userDevice)) {
                    $userDevice = new UserDevices;
                    $userDevice->user_id = $user->id;
                    $userDevice->device_type = $input['device_type'];
                } else {
                    $userDevice->device_id = $input['device_id'];
                }
                $userDevice->save();
            }
            $token = $user->createToken(config('app.name'))->accessToken;
            $user_profile = User::getProfile($user->id);
            $user_profile->is_plan_purchase = PlanPurchase::isPlanPurchase($user->id);
            $this->status = "true";
            $this->message = trans('api_user.login.success');
            $this->data = $user_profile;
            $this->token = $token;
        }
        $this->response();
    }

    /**
     * Register a new user with email and phone number
     *
     * @OA\Post(
     *     path="/api/signup",
     *     tags={"Authentication"},
     *     summary="User registration",
     *     description="Register a new user account with email, phone number, and OTP verification",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","phone_code","phone_number","otp_code","password","device_type","device_id"},
     *             @OA\Property(property="name", type="string", example="John Doe", description="User's full name"),
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="phone_code", type="string", example="+1"),
     *             @OA\Property(property="phone_number", type="string", example="1234567890"),
     *             @OA\Property(property="otp_code", type="string", example="123456", description="OTP received from userCheck"),
     *             @OA\Property(property="password", type="string", format="password", example="password123", description="Minimum 8 characters"),
     *             @OA\Property(property="device_type", type="string", enum={"ANDROID", "IOS"}, example="ANDROID"),
     *             @OA\Property(property="device_id", type="string", example="device123"),
     *             @OA\Property(property="device_unique_id", type="string", example="unique123"),
     *             @OA\Property(property="profile_picture", type="string", format="binary", description="Profile image file"),
     *             @OA\Property(property="lat", type="string", example="40.7128"),
     *             @OA\Property(property="lng", type="string", example="-74.0060")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Registration successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="User registered successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="email", type="string", example="user@example.com"),
     *                 @OA\Property(property="is_plan_purchase", type="boolean", example=false)
     *             ),
     *             @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGc...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error or invalid OTP",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Invalid OTP code")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function register(Request $request)
    {

        $input = $request->all();
        $message = [
            'email.unique' => 'The email address is already registered. Kindly try with another Email.',
            'phone_number.unique' => 'Your phone number entered is already registered.',
            //'password.regex' => 'Password Complexity not met. It should have: Atleast One number.One Special Character. Both upper case and lower-case letters.'
        ];
        $rules = [
            //'name' => 'required',
            'email' => 'required|email|unique:users,email,NULL,id,is_deleted,0',
            'phone_code' => 'required',
            'phone_number' => 'required|unique:users,phone_number,NULL,id,is_deleted,0',
            'otp_code' => 'required',
            'device_type' => 'required',
            'device_id' => 'required',
            'password' => 'required|min:8',
            //'password' => 'required|string|min:6|regex:/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).{6,}$/',
        ];

        $validator = Validator::make($request->all(), $rules, $message);
        if ($this->validate($validator)) {
            $otp = UserOtp::where(['phone_code' => $request->phone_code, 'phone_number' => $request->phone_number, 'otp_code' => $input['otp_code']])->first();
            if (isset($otp)) {
                $user = new User;
                $user->name = isset($input['name']) ? $input['name'] : '';
                $user->email = $input['email'];
                $user->phone_code = $input['phone_code'];
                $user->phone_number = $input['phone_number'];
                $user->password = bcrypt($input['password']);
                $user->device_unique_id = Arr::get($input, 'device_unique_id');
                $user->lat = !empty($input['lat']) ? $input['lat'] : '';
                $user->lng = !empty($input['lng']) ? $input['lng'] : '';
                $user->role_id = 2;
                $user->status = '1';
                $msg = trans('api_common.singup.user_add_success');
                $user->is_default_password = 0;
                $otp->delete();

                if (!empty($request->file('profile_picture'))) {
                    $extension = $request->file('profile_picture')->getClientOriginalExtension();
                    if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                        $fileNameExt = time() . rand();
                        $fileName = $fileNameExt . '.' . $extension;
                        $imagePath = 'users';
                        $s = Storage::put($imagePath, $request->file('profile_picture'));
                        $user->profile_picture = $s;
                        //make thumb
                        $thumb_path = 'users/thumb/' . $fileName;
                        $image = Image::make($request->file('profile_picture')->getRealPath())->resize(100, 100);
                        Storage::put($thumb_path, $image->stream());
                        $user->thumb_image = $thumb_path;
                    } else {
                        $user->profile_picture = '';
                        $user->thumb_image = '';
                    }
                } else {
                    $user->profile_picture = '';
                    $user->thumb_image = '';
                }
                $user->save();
                /* UserDevices */
                $userDevice = UserDevices::where('device_type', $input['device_type'])->where('user_id', $user->id)->first();
                // if (!isset($userDevice)) {
                $userDevice = new UserDevices;
                $userDevice->user_id = $user->id;
                $userDevice->device_type = $input['device_type'];
                // } else {
                $userDevice->device_id = $input['device_id'];
                // }
                $userDevice->save();
                $user->sendEmailVerificationNotification();
                //$data = ['register'=>$input['registration_code'],'user_name'=>$input['preferred_name'],'password'=>$input['password'],'universtiy'=>$uni->name];
                //$email_subject = __('api_common.welcome_to_the_campus');
                /* if(isset($input['email']))
                  {
                  Mail::send('emails.singup', $data, function($message) use ($email_subject,$user) {
                  $message->to($user->email, config('app.name'))->subject($email_subject);
                  });
                  } */
                $token = $user->createToken(config('app.name'))->accessToken;
                $user->is_plan_purchase = PlanPurchase::isPlanPurchase($user->id);
                $this->status = "true";
                $this->message = $msg;
                $this->data = $user;
                $this->token = $token;
            } else {
                $this->status = "false";
                $this->message = trans('api_user.forgot.invalid_otp');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Authenticate user with email and password
     *
     * @OA\Post(
     *     path="/api/login",
     *     tags={"Authentication"},
     *     summary="User login",
     *     description="Authenticate user with email and password",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password","device_type","device_id"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123", description="Minimum 8 characters"),
     *             @OA\Property(property="device_type", type="string", enum={"ANDROID", "IOS"}, example="ANDROID"),
     *             @OA\Property(property="device_id", type="string", example="device123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Login successful"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="email", type="string", example="user@example.com"),
     *                 @OA\Property(property="is_plan_purchase", type="boolean", example=true)
     *             ),
     *             @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGc...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Authentication failed",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Invalid email or password")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function login(Request $request)
    {
        $rules = [
            'email' => 'required',
            'password' => 'required|min:8',
            'device_type' => 'required',
            'device_id' => 'required',
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($this->validate($validator)) {
            $user = User::where('email', $request->email)
                ->where('is_deleted', 0)
                ->first();
            if (!$user) {

                $this->message = trans('api_user.login.error');
            } else {

                if ($user != '' && $user->status == '0') {
                    $this->message = trans('api_user.user_status_pending');
                } elseif ($user != '' && $user->status == '2') {
                    $this->message = trans('api_user.user_status_inactive');
                } elseif ($user != '' && $user->status == '3') {
                    $this->message = trans('api_user.user_status_block');
                } else {
                    if (Hash::check($request->password, $user->password)) {
                        $userDevice = UserDevices::where('device_type', $request->device_type)->where('user_id', $user->id)->first();
                        if (!isset($userDevice)) {
                            $userDevice = new UserDevices;
                            $userDevice->user_id = $user->id;
                            $userDevice->device_type = $request->device_type;
                            $userDevice->device_id = $request->device_id;
                        } else {
                            $userDevice->device_id = $request->device_id;
                        }
                        $userDevice->save();
                        $user->is_plan_purchase = PlanPurchase::isPlanPurchase($user->id);
                        $token = $user->createToken(config('app.name'))->accessToken;
                        $this->status = "true";
                        $this->message = trans('api_user.login.success');
                        $this->data = $user;
                        $this->token = $token;
                    } else {
                        $this->message = trans('api_user.login.error');
                    }
                }
            }
        }
        $this->response();
    }

    /**
     * Allow guest users to access the app without registration
     *
     * @OA\Post(
     *     path="/api/guest_login",
     *     tags={"Authentication"},
     *     summary="Guest login",
     *     description="Allow guest users to access the app without full registration (30-day access)",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"device_unique_id"},
     *             @OA\Property(property="device_unique_id", type="string", example="unique_device_123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Guest login successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Guest login successful"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=2),
     *                 @OA\Property(property="is_guest", type="integer", example=1),
     *                 @OA\Property(property="is_plan_purchase", type="integer", example=1)
     *             ),
     *             @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGc...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Guest access expired",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Guest access expired after 30 days")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function guestLogin(Request $request)
    {
        $rules = [
            // 'device_type' => 'required',
            'device_unique_id' => 'required',
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($this->validate($validator)) {
            $user = User::find(2);
            $guestLogin = GuestLogin::where('device_unique_id', $request->device_unique_id)->first();
            if (!isset($guestLogin)) {
                $guestLogin = new GuestLogin;
                $guestLogin->device_unique_id = $request->device_unique_id;
                $guestLogin->save();
            } elseif (strtotime($guestLogin->created_at) < strtotime('-30 days') && !$guestLogin->is_skipped) {
                $this->status = "false";
                $this->message = trans('api_user.guest_login.error');
                $this->response();
            }
            $user->is_plan_purchase = $guestLogin->is_skipped ? 0 : 1;
            $user->is_guest = 1;
            $token = $user->createToken(config('app.name'))->accessToken;
            $this->status = "true";
            $this->message = trans('api_user.guest_login.success');
            $this->data = $user;
            $this->token = $token;
        }
        $this->response();
    }

    /**
     * Skip guest login and mark user as skipped
     *
     * @OA\Post(
     *     path="/api/skip_guest_login",
     *     tags={"Authentication"},
     *     summary="Skip guest login",
     *     description="Skip guest registration and mark as skipped (will not have plan purchase)",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"device_unique_id"},
     *             @OA\Property(property="device_unique_id", type="string", example="unique_device_123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Skip successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Guest login successful"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=2),
     *                 @OA\Property(property="is_guest", type="integer", example=1),
     *                 @OA\Property(property="is_plan_purchase", type="integer", example=0)
     *             ),
     *             @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGc...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Guest user not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="No guest user found")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function skipGuestLogin(Request $request)
    {
        $rules = [
            'device_unique_id' => 'required',
        ];
        $validator = Validator::make($request->all(), $rules);

        if ($this->validate($validator)) {
            $user = User::find(2);
            $guestLogin = GuestLogin::where('device_unique_id', $request->device_unique_id)->first();

            if (!isset($guestLogin)) {
                $this->status = "false";
                $this->message = trans('api_user.guest_login.no_user');
            } else {
                $guestLogin->is_skipped = 1;
                $guestLogin->save();

                $user->is_plan_purchase = 0;
                $user->is_guest = 1;
                $token = $user->createToken(config('app.name'))->accessToken;
                $this->status = "true";
                $this->message = trans('api_user.guest_login.success');
                $this->data = $user;
                $this->token = $token;
            }
        }

        $this->response();
    }

    /**
     * Logout user and remove device tokens
     *
     * @OA\Post(
     *     path="/api/logout",
     *     tags={"Authentication"},
     *     summary="User logout",
     *     description="Logout user and remove device tokens",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"device_type","device_id"},
     *             @OA\Property(property="device_type", type="string", enum={"ANDROID", "IOS"}, example="ANDROID"),
     *             @OA\Property(property="device_id", type="string", example="device123"),
     *             @OA\Property(property="from_all_device", type="integer", example=0, description="0=current device, 1=all devices")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Logout successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Logout successful")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function logout(Request $request)
    {
        $data = $request->all();
        $validator = Validator::make($request->all(), [
            'device_type' => 'required',
            'device_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            $userDevice = UserDevices::where(['user_id' => Auth::user()->id, 'device_type' => $request['device_type'], 'device_id' => $request['device_id']])->delete();
            // if ($userDevice) {
            //     UserDevices::where(['user_id' => $request['user_id'], 'device_type' => $request['device_type'], 'device_id' => $request['device_id']])->delete();
            // }
            $fromAllDevice = !isset($request['from_all_device']) ? 0 : $request['from_all_device'];
            $deleteAllToken = $fromAllDevice == 0 ? Auth::user()->token()->id : '';
            if (Auth::check()) {
                Auth::user()->AauthAcessToken1($deleteAllToken)->delete();
            }
            $this->status = "true";
            $this->message = trans('api_user.logout.success');
        }
        $this->response();
    }

    /**
     * Send OTP to user's email and phone for password reset
     *
     * @OA\Post(
     *     path="/api/forgot",
     *     tags={"Authentication"},
     *     summary="Forgot password",
     *     description="Send OTP to user's email and phone for password reset",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="OTP sent successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="OTP sent successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="user_id", type="integer", example=1),
     *                 @OA\Property(property="otp_code", type="string", example="123456"),
     *                 @OA\Property(property="phone_code", type="string", example="+1"),
     *                 @OA\Property(property="phone_number", type="string", example="1234567890")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Email not found")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function sendOtp(Request $request)
    {
        $messsages = array(
            'email.required' => 'The email field is required.',
        );
        $validator = Validator::make($request->all(), [
            'email' => 'required',
        ], $messsages);
        if ($this->validate($validator)) {

            $credentials = ['email' => $request->email, 'is_deleted' => 0, 'social_type' => 'NONE'];
            $user = User::where($credentials)->first();
            if ($user) {
                $this->broker()->sendResetLink(
                    $request->only('email')
                );
                /* $temp_passord = generateRandomString(8);
                  EmailProvider::sendMail('user-resetpassword-mail', [
                  'name' => $user->name,
                  'email' => $user->email,
                  'password' => $temp_passord,
                  ]
                  ); */
                //$otp_code = rand(1111,9999);
                $otp_code = generateOtp();
                $user->is_default_password = 1;
                $user->save();
                $otp = UserOtp::where('user_id', $user->id)->first();
                if (isset($otp)) {
                    $otp->otp_code = $otp_code;
                } else {
                    $otp = new UserOtp;
                    $otp->user_id = $user->id;
                    $otp->otp_code = $otp_code;
                    $otp->phone_code = $user->phone_code;
                    $otp->phone_number = $user->phone_number;
                    $otp->email = !empty($user['email']) ? $user['email'] : '';
                }
                $otp->save();
                sendInfobipMessage('Hidaya: Your OTP for verification is ' . $otp_code, $user->phone_code, $user->phone_number);
                app(Infobip::class)->whatsappOtp($otp_code, $user->phone_code . $user->phone_number);
                //sendOtp($user->phone_number, $user->phone_code, 'signup', $temp_passord);
                $this->status = "true";
                $this->message = trans('api_user.forgot.success');
                $this->data = $otp;
            } else {
                $this->message = trans('api_user.forgot.error');
            }
        }
        $this->response();
    }

    /**
     * Verify OTP code sent to user's phone
     *
     * @OA\Post(
     *     path="/api/otp_verify",
     *     tags={"Authentication"},
     *     summary="Verify OTP",
     *     description="Verify OTP code sent to user's phone",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"phone_code","phone_number","otp_code"},
     *             @OA\Property(property="phone_code", type="string", example="+1"),
     *             @OA\Property(property="phone_number", type="string", example="1234567890"),
     *             @OA\Property(property="otp_code", type="string", example="123456")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="OTP verified successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="OTP verified successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid OTP",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Invalid OTP code")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function verifyOtp(Request $request)
    {
        $messsages = array(
            'email.required' => 'The email field is required.',
        );
        $validator = Validator::make($request->all(), [
            'phone_code' => 'required',
            'phone_number' => 'required',
            'otp_code' => 'required',
        ], $messsages);
        if ($this->validate($validator)) {
            $this->status = "false";
            $this->message = trans('api_user.forgot.error');
            $otp = UserOtp::where(['phone_code' => $request->phone_code, 'phone_number' => $request->phone_number])->where('otp_code', $request->otp_code)->first();
            if (isset($otp)) {
                $this->status = "true";
                $this->message = trans('api_user.forgot.otp_success');
                //$otp->delete();
            } else {
                $this->message = trans('api_user.forgot.invalid_otp');
            }
        }
        $this->response();
    }

    /**
     * Reset user password after OTP verification
     *
     * @OA\Post(
     *     path="/api/reset_password",
     *     tags={"Authentication"},
     *     summary="Reset password",
     *     description="Reset user password after OTP verification",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"phone_code","phone_number","otp_code","password"},
     *             @OA\Property(property="phone_code", type="string", example="+1"),
     *             @OA\Property(property="phone_number", type="string", example="1234567890"),
     *             @OA\Property(property="otp_code", type="string", example="123456"),
     *             @OA\Property(property="password", type="string", format="password", example="newpassword123", description="Minimum 8 characters")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Password reset successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Password changed successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid OTP or same password",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Invalid OTP or password cannot be same as previous")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function resetPassword(Request $request)
    {
        $messsages = array(
            'phone_number.required' => 'The phone number field is required.',
            'phone_code.required' => 'The phone code field is required.',
            //'password.regex' => 'Password Complexity not met. It should have: Atleast One number.One Special Character. Both upper case and lower-case letters.'
        );

        $validator = Validator::make($request->all(), [
            'phone_number' => 'required',
            'phone_code' => 'required',
            'otp_code' => 'required',
            'password' => 'required|min:8',
            //'password' => 'required|string|min:6|regex:/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).{6,}$/',
        ], $messsages);
        if ($this->validate($validator)) {
            $this->status = "false";
            $this->message = trans('api_user.forgot.error');
            $credentials = ['phone_number' => $request->phone_number];
            $user = User::where($credentials)->where('phone_code', $request->phone_code)->first();
            if (isset($user)) {
                if (Hash::check($request->password, $user->password)) {
                    $this->status = "false";
                    $this->message = trans('api_user.change_password.previus_password');
                } else {
                    //$otp = UserOtp::where('user_id', $user->id)->first();
                    $otp = UserOtp::where('user_id', $user->id)->where('otp_code', $request->otp_code)->first();
                    if (isset($otp)) {
                        $user->password = $password = bcrypt($request->password);
                        $user->is_default_password = 0;
                        $user->save();
                        $this->status = "true";
                        $this->message = trans('api_user.change_password.success');
                    } else {
                        $this->message = trans('api_user.forgot.invalid_otp');
                    }
                }
            } else {
                $this->message = trans('api_user.forgot.error');
            }
        }
        $this->response();
    }

    /**
     * Get user profile information
     *
     * @OA\Get(
     *     path="/api/get_profile",
     *     tags={"Users"},
     *     summary="Get user profile",
     *     description="Get authenticated user profile information",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="device_unique_id",
     *         in="query",
     *         description="Device unique identifier for guest check",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Profile retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Profile retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="email", type="string", example="user@example.com"),
     *                 @OA\Property(property="phone_code", type="string", example="+1"),
     *                 @OA\Property(property="phone_number", type="string", example="1234567890"),
     *                 @OA\Property(property="profile_picture", type="string", example="https://cdn.example.com/users/profile.jpg"),
     *                 @OA\Property(property="gender", type="string", example="male"),
     *                 @OA\Property(property="is_plan_purchase", type="boolean", example=true),
     *                 @OA\Property(property="is_guest", type="integer", example=0)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            //'user_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            $profile = User::find(Auth::user()->id);
            $guestLogin = GuestLogin::where('device_unique_id', $request->device_unique_id)->first();
            if (!empty($profile)) {
                $is_plan_purchase = PlanPurchase::isPlanPurchase(Auth::user()->id);
                $profile->is_plan_purchase = $is_plan_purchase;
                $profile->is_guest = isset($guestLogin) ? 1 : 0;
                $this->status = "true";
                $this->message = trans('api_user.get_profile.success');
                $this->data = $profile;
            } else {
                $this->message = trans('api_user.get_profile.error');
            }
        }
        $this->response();
    }

    /**
     * Send email verification link to user
     *
     * @OA\Post(
     *     path="/api/send-verification-link",
     *     tags={"Users"},
     *     summary="Send verification link",
     *     description="Send email verification link to authenticated user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Verification link sent successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Verification link sent successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function sendVerificationLink(Request $request)
    {
        $validator = Validator::make($request->all(), [
            //'user_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            $profile = User::find(Auth::user()->id);
            if (!empty($profile)) {
                $profile->sendEmailVerificationNotification();
                $this->status = "true";
                $this->message = trans('api_user.verify_link_send');
                $this->data = $profile;
            } else {
                $this->message = trans('api_user.get_profile.error');
            }
        }
        $this->response();
    }

    /**
     * Update user profile information including name, phone, and picture
     *
     * @OA\Post(
     *     path="/api/update_profile",
     *     tags={"Users"},
     *     summary="Update profile",
     *     description="Update user profile information including name, phone, email, gender, and profile picture",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"name","phone_code","phone_number","gender"},
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *                 @OA\Property(property="phone_code", type="string", example="+1"),
     *                 @OA\Property(property="phone_number", type="string", example="1234567890"),
     *                 @OA\Property(property="gender", type="string", enum={"male", "female"}, example="male"),
     *                 @OA\Property(property="profile_picture", type="string", format="binary", description="Profile image file (jpeg,png,jpg,gif,svg)")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Profile updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Profile updated successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="email", type="string", example="user@example.com"),
     *                 @OA\Property(property="phone_code", type="string", example="+1"),
     *                 @OA\Property(property="phone_number", type="string", example="1234567890"),
     *                 @OA\Property(property="profile_picture", type="string", example="users/profile.jpg"),
     *                 @OA\Property(property="is_plan_purchase", type="boolean", example=true)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Phone number already taken")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'phone_code' => 'required',
            'phone_number' => 'required|unique:users,phone_number,' . Auth::user()->id . ',id,is_deleted,0',
            'profile_picture' => 'nullable|mimes:jpeg,png,jpg,gif,svg',
            //'email' => 'required|email|unique:users,email,' . Auth::user()->id,
            'gender' => 'required',

        ]);
        if ($this->validate($validator)) {
            $user_data = User::where('id', Auth::user()->id)->first();
            if (!empty($user_data)) {
                if (!empty($request->file('profile_picture'))) {
                    $extension = $request->file('profile_picture')->getClientOriginalExtension();
                    //$imgmime = $request->file('profile_picture')->getMimeType();
                    //$extension = explode("/",$imgmime)[1];
                    $fileNameExt = time() . rand();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'users';
                    $s = Storage::put($imagePath, $request->file('profile_picture'));
                    $user_data->profile_picture = $s;
                    //make thumb
                    $thumb_path = 'users/thumb/' . $fileName;
                    $image = Image::make($request->file('profile_picture')->getRealPath())->resize(100, 100);
                    Storage::put($thumb_path, $image->stream());
                    $user_data->thumb_image = $thumb_path;
                }

                $user_data->name = $request->name;
                $user_data->email = isset($request->email) ? $request->email : '';
                $user_data->phone_code = isset($request->phone_code) ? $request->phone_code : '';
                $user_data->phone_number = isset($request->phone_number) ? $request->phone_number : $user_data->phone_number;
                $user_data->gender = isset($request->gender) ? $request->gender : '';
                $user_data->save();
                $user_data->is_plan_purchase = PlanPurchase::isPlanPurchase($user_data->id);
                $this->status = "true";
                $this->message = trans('api_user.get_profile.update_success');
                $this->data = $user_data;
            } else {
                $this->message = trans('api_user.get_profile.error');
            }
        }
        $this->response();
    }

    /**
     * Remove user profile picture
     *
     * @OA\Post(
     *     path="/api/remove_profile",
     *     tags={"Users"},
     *     summary="Remove profile picture",
     *     description="Remove the authenticated user's profile picture",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(property="status", type="integer", example=1, description="1 to remove")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Profile picture removed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Profile picture removed successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function removeProfilePicture(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);
        if ($this->validate($validator)) {
            $user_data = User::where('id', Auth::user()->id)->first();
            if (!empty($user_data)) {
                if ($request['status'] == 1) {
                    file_checker_and_delete($user_data->getOriginal()['profile_picture']);
                    $user_data->profile_picture = '';
                    $user_data->profile_pic_deleted = 0;
                    $user_data->save();
                    $this->status = "true";
                    $this->message = trans('api_user.get_profile.remove_success');
                    $this->data = $user_data;
                }
            } else {
                $this->message = trans('api_user.get_profile.error');
            }
        }
        $this->response();
    }

    /**
     * Update user notification permissions
     * @deprecated This method has been moved to Modules\Notification\Http\Controllers\Api\NotificationController
     *
     * @param Request $request
     * @return void
     */
    public function updateNotificationPermissions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);
        if ($this->validate($validator)) {
            $user_data = User::where('id', Auth::user()->id)->first();
            if (!empty($user_data)) {
                $user_data->notification_permissions = $request['status'];
                $user_data->save();
                $user_data->is_plan_purchase = PlanPurchase::isPlanPurchase($user_data->id);
                $this->status = "true";
                $this->data = $user_data;
                if ($request['status'] == 1) {
                    $this->message = trans('api_user.get_profile.notification_on');
                } else {
                    $this->message = trans('api_user.get_profile.notification_off');
                }
            } else {
                $this->message = trans('api_user.get_profile.error');
            }
        }
        $this->response();
    }

    /**
     * Get home screen data including banners, duas, anasheed, and streams
     *
     * @OA\Post(
     *     path="/api/home-data",
     *     tags={"Users"},
     *     summary="Get home data",
     *     description="Get user home screen data including banners, duas, anasheed, chapters, athkar, reciters, reels, streams, and app version checks",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="iOSAppVersion", type="string", description="iOS app version"),
     *             @OA\Property(property="androidAppVersion", type="string", description="Android app version"),
     *             @OA\Property(property="device_unique_id", type="string", description="Device unique ID for guest check")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Home data retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="forceUpdate", type="boolean"),
     *                 @OA\Property(property="banners", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="dua", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="anasheed", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="chapters", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="athkar", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="reciters", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="reels", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="streams", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="admin_radio_url", type="string", nullable=true),
     *                 @OA\Property(property="is_plan_purchase", type="boolean"),
     *                 @OA\Property(property="guest_expire", type="string", example="false")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function userHomeData(Request $request)
    {
        $user_id = Auth::id();
        $locale = App::getLocale();

        $cacheKey = "home_{$user_id}_{$locale}";

        // Initialize transformers
        $duaTransformer = new DuaTransformer();
        $musicTransformer = new MusicTransformer();
        $quranTransformer = new QuranTransformer();
        $athkarTransformer = new AthkarTransformer();
        $reciterTransformer = new ReciterTransformer();

        if (Cache::has($cacheKey)) {
            // Retrieve from cache
            $data = Cache::get($cacheKey);
        } else {
            $data['forceUpdate'] = ($request->has('iOSAppVersion') && $request->iOSAppVersion < Config::get('constants.force_update_ios')) ||
                ($request->has('androidAppVersion') && $request->androidAppVersion <  Config::get('constants.force_update_android'));

            $data['iOSAppVersion'] = Config::get('constants.force_update_ios');
            $data['androidAppVersion'] = Config::get('constants.force_update_android');

            $data['banners'] = EntitiesBanner::query()
                ->with('mobileScreen')
                ->where('status', 1)
                ->latest('id')
                ->limit(20)
                ->get();

            $duaCategories = EntitiesDuaCategory::query()
                ->select(['id', 'image'])
                ->with('translations')
                ->whereStatus(true)
                ->whereForKids(false)
                ->withCount('favorite', 'subcategory')
                ->limit(20)
                ->get();
            $data['dua'] = $duaCategories->map(fn($category) => $duaTransformer->transformCategory($category));

            $anasheedAlbums = MusicAlbum::query()
                ->select(['id', 'image'])
                ->with('translations')
                ->whereForKids(false)
                ->whereStatus(true)
                ->has('songs')
                ->withCount('favorite', 'songs')
                ->limit(20)
                ->get();
            $data['anasheed'] = $anasheedAlbums->map(fn($album) => $musicTransformer->transformAlbum($album));

            $chapters = Chapter::query()
                ->select(['id', 'image'])
                ->with('translations')
                ->whereForKids(false)
                ->whereStatus(true)
                ->limit(20)
                ->get();
            $data['chapters'] = $chapters->map(fn($chapter) => $quranTransformer->transformChapter($chapter));

            $athkarCategories = AthkarCategory::query()
                ->select(['id', 'image'])
                ->with('translations')
                ->whereForKids(false)
                ->withCount('favorite', 'subcategory')
                ->whereStatus(true)
                ->limit(20)
                ->get();
            $data['athkar'] = $athkarCategories->map(fn($category) => $athkarTransformer->transformCategory($category));

            $timeslot = TimeSlot::where('start_time', '<=', date('H:i'))->where('end_time', '>', date('H:i'))->first();

            $data['admin_radio_url'] = $timeslot && Playlist::whereIn('day', [0, date("N")])->where('time_slot_id', $timeslot->id)->where('song_uploaded', 1)->exists()
                ? config('app.admin_station_url')
                : null;

            Cache::remember($cacheKey, now()->addHour(), function () use ($data) {
                return $data;
            });
        }

        $reciters = Reciter::query()
            ->select('id', 'image', 'is_favourite')
            ->with('translations')
            ->whereStatusAndIsFavourite(true, true)
            ->limit(20)
            ->get();
        $data['reciters'] = $reciters->map(fn($reciter) => $reciterTransformer->transformReciter($reciter))->toArray();

        $data['reels'] = Reel::query()
            ->whereStatus(1)
            ->whereRaw('(SELECT COUNT(*) from reel_reports where reel_id=reels.id and user_id = ' . $user_id . ')=0')
            ->whereRaw('(SELECT COUNT(*) from reel_reports where reel_id=reels.id)<5')
            ->with('user')
            ->withCount('likes', 'dislikes', 'isLike', 'isDislike', 'views', 'comments')
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get();

        $data['streams'] = Stream::query()
            ->where('date', date('Y-m-d'))
            ->where('start_time', '<=', date('H:i'))
            ->where('end_time', '>', date('H:i'))
            ->with('user')
            ->latest('id')
            ->limit(20)
            ->get();

        $data['guest_expire'] = "false";

        if ($request->device_unique_id && Auth::user()->id == 1) {
            $guestLogin = GuestLogin::firstWhere('device_unique_id', $request->device_unique_id);

            if (isset($guestLogin) && strtotime($guestLogin->created_at) < strtotime('-30 days')) {
                $data['guest_expire'] = "true";
            }
        } elseif ($request->device_unique_id) {
            $guestLogin = GuestLogin::firstWhere('device_unique_id', $request->device_unique_id);

            if (isset($guestLogin) && strtotime($guestLogin->created_at) < strtotime('-30 days')) {
                $data['guest_expire'] = "true";
            }
        }

        $data['is_plan_purchase'] = PlanPurchase::isPlanPurchase($user_id);

        return $this->successResponse($data, __('api_common.user.home_data'));
    }

    /**
     * Get list of all radio channels
     *
     * @OA\Get(
     *     path="/api/radio-channels",
     *     tags={"Radio"},
     *     summary="Get radio channels",
     *     description="Get list of all radio channels",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Radio channels retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function radioChannels()
    {
        $channels = Channel::orderBy('id', 'desc')->get();
        return $this->successResponse($channels, __('api_common.channel.success'));
    }

    /**
     * Update user profile visibility permissions
     *
     * @OA\Post(
     *     path="/api/profile_seen_permissions",
     *     tags={"Users"},
     *     summary="Update profile visibility",
     *     description="Update profile visibility permissions",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(property="status", type="integer", description="Visibility status (0=hidden, 1=visible)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Profile visibility updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */

    public function updateProfileVisibility(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);
        if ($this->validate($validator)) {
            $user_data = User::where('id', Auth::user()->id)->first();
            if (!empty($user_data)) {
                $user_data->profile_seen = $request['status'];
                $user_data->save();
                $this->status = "true";
                $this->data = $user_data;
                if ($request['status'] == 1) {
                    $this->message = trans('api_user.get_profile.profile_seen_on');
                } else {
                    $this->message = trans('api_user.get_profile.profile_seen_off');
                }
            } else {
                $this->message = trans('api_user.get_profile.error');
            }
        }
        $this->response();
    }

    /**
     * Set user's default language preference
     *
     * @OA\Post(
     *     path="/api/update-lang",
     *     tags={"Users"},
     *     summary="Update user language",
     *     description="Set the default language for the authenticated user",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"lang"},
     *             @OA\Property(property="lang", type="string", description="Language code (en, ar, etc.)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Language updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function setDefaultLanguage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lang' => 'required'
        ]);
        if ($this->validate($validator)) {
            $user_data = User::where('id', Auth::user()->id)->first();
            if (!empty($user_data)) {
                $user_data->default_lang = $request['lang'];
                $user_data->save();
                $this->status = "true";
                $this->message = trans('api_user.get_lang_update.success');
            } else {
                $this->message = trans('api_user.get_lang_update.error');
            }
        }
        $this->response();
    }

    /**
     * Change user's password with old password verification
     *
     * @OA\Post(
     *     path="/api/change_password",
     *     tags={"Users"},
     *     summary="Change password",
     *     description="Change user's password with old password verification",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"old_password","new_password"},
     *             @OA\Property(property="old_password", type="string", format="password", example="oldpassword123"),
     *             @OA\Property(property="new_password", type="string", format="password", example="newpassword123", description="Minimum 8 characters")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Password changed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Password changed successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="email", type="string", example="user@example.com")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Old password incorrect",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Old password is incorrect")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function changePassword(Request $request)
    {
        $messsages = array(
            //'new_password.regex' => 'Password Complexity not met. It should have: <br><ul><li> &nbsp;Atleast One number</li><li> &nbsp;One Special Character</li><li> &nbsp; Both upper case and lower-case letters.</li></ul>'
        );
        $validator = Validator::make($request->all(), [
            'old_password' => 'required',
            'new_password' => 'required|min:8',
            //'new_password' => 'required|min:8|regex:/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).{6,}$/',
        ], $messsages);
        if ($this->validate($validator)) {
            $user = User::where('id', Auth::user()->id)->first();
            if (!$user) {
                $this->message = trans('api_user.change_password.user_id_not_match');
            } else {
                if (Hash::check($request->old_password, $user->password)) {
                    $user->password = bcrypt($request->new_password);
                    $user->save();
                    $profile = User::getProfile($user->id);
                    $this->status = "true";
                    $this->message = trans('api_user.change_password.success');
                    $this->data = $profile;
                } else {
                    $this->message = trans('api_user.change_password.error');
                }
            }
        }

        $this->response();
    }

    /**
     * Validate email format
     *
     * @param Request $request
     * @return void
     */
    protected function validateEmail(Request $request)
    {
        $this->validate($request, ['email' => 'required|email']);
    }

    /**
     * Get password broker for reset operations
     *
     * @return \Illuminate\Contracts\Auth\PasswordBroker
     */
    public function broker()
    {
        return Password::broker();
    }

    /**
     * Get list of all active countries
     *
     * @OA\Post(
     *     path="/api/country",
     *     tags={"Users"},
     *     summary="Get countries",
     *     description="Get list of all active countries",
     *     @OA\Response(
     *         response=200,
     *         description="Countries retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Countries retrieved successfully"),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="United States"),
     *                     @OA\Property(property="phonecode", type="string", example="+1"),
     *                     @OA\Property(property="sortname", type="string", example="US")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No countries found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="No countries found")
     *         )
     *     )
     * )
     *
     * @return void
     */
    public function getCountry()
    {
        try {
            $data = Country::where('status', 1)->get();
            if (isset($data[0])) {
                $this->status = "true";
                $this->message = trans('api_common.country.success');
                $this->data = $data;
            } else {
                $this->status = "false";
                $this->message = trans('api_common.country.not_found');
                $this->data = $data;
            }
        } catch (ModelNotFoundException $e) {
            $this->status = "false";
            $this->message = trans('api_common.record_not_found');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * Get regions by country code
     *
     * @OA\Post(
     *     path="/api/region",
     *     tags={"Users"},
     *     summary="Get regions",
     *     description="Get list of regions by country phone code",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"country_code"},
     *             @OA\Property(property="country_code", type="string", example="+1", description="Country phone code")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Regions retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Regions retrieved successfully"),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="California"),
     *                     @OA\Property(property="country_id", type="integer", example=1)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No regions found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="No regions found")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getRegion(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'country_code' => 'required'
        ]);
        if ($this->validate($validator)) {
            try {
                $country_id = Country::where('phonecode', $request->country_code)->pluck('id')->first();
                $data = Region::where('status', 1)
                    ->where('country_id', $country_id)
                    ->orderBy('name', 'asc')->get();
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.region.success');
                    $this->data = $data;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.region.not_found');
                    $this->data = $data;
                }
            } catch (\Exception $e) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Get cities by region ID
     *
     * @OA\Post(
     *     path="/api/city",
     *     tags={"Users"},
     *     summary="Get cities",
     *     description="Get list of cities by region ID",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"region_id"},
     *             @OA\Property(property="region_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Cities retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Cities retrieved successfully"),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Los Angeles"),
     *                     @OA\Property(property="region_id", type="integer", example=1)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No cities found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="No cities found")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getCity(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'region_id' => 'required'
        ]);
        if ($this->validate($validator)) {
            try {
                $data = City::where('status', 1)
                    ->where('region_id', $input['region_id'])
                    ->orderBy('name', 'asc')->get();
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.city.success');
                    $this->data = $data;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.city.not_found');
                    $this->data = $data;
                }
            } catch (\Exception $e) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Resend OTP to user's phone and email
     *
     * @OA\Post(
     *     path="/api/resend_otp",
     *     tags={"Authentication"},
     *     summary="Resend OTP",
     *     description="Resend OTP code to user's phone and email",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"phone_code","phone_number"},
     *             @OA\Property(property="phone_code", type="string", example="+1"),
     *             @OA\Property(property="phone_number", type="string", example="1234567890"),
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="username", type="string", example="johndoe")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="OTP resent successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="OTP resent successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="phone_code", type="string", example="+1"),
     *                 @OA\Property(property="phone_number", type="string", example="1234567890"),
     *                 @OA\Property(property="otp_code", type="string", example="123456")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Validation failed")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function resendOtp(Request $request)
    {
        // $message = [
        //     'phone_number.required' => 'The Phone Number field is required.',
        //     'phone_code.required' => 'The Phone Code field is required.',
        // ];
        $input = $request->all();
        $rules = [
            'phone_code' => 'required',
            'phone_number' => 'required',
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($this->validate($validator)) {
            $input = $request->all();
            $otp_code = generateOtp();
            $otp = UserOtp::where(['phone_code' => $request->phone_code, 'phone_number' => $request->phone_number])->first();
            if (!isset($otp)) {
                $otp = new UserOtp;
            }
            $otp->phone_code = $request->phone_code;
            $otp->phone_number = $request->phone_number;
            $otp->email = !empty($request['email']) ? $request['email'] : '';
            $otp->username = !empty($request['username']) ? $request['username'] : '';
            $otp->otp_code = $otp_code;
            $otp->save();
            sendInfobipMessage('Hidaya: Your OTP for verification is ' . $otp_code, $request->phone_code, $request->phone_number);
            app(Infobip::class)->whatsappOtp($otp_code, $request->phone_code . $request->phone_number);
            if (isset($input['email']) && $input['email'] != '') {
                $data = ['email' => $input['email'], 'otp_code' => $otp_code, 'user_name' => @$input['name']];
                $email_subject = 'Account verification code';
                Mail::send('emails.registration_otp', $data, function ($message) use ($email_subject, $data) {
                    $message->to($data['email'], config('app.name'))->subject($email_subject);
                });
            }
            $this->status = "true";
            $this->message = trans('api_common.otp_resend');
            $this->data = $otp;
        }
        $this->response();
    }

    /**
     * Upload chat media (image, audio, video)
     *
     * @OA\Post(
     *     path="/api/add-chat-media",
     *     tags={"Users"},
     *     summary="Upload chat media",
     *     description="Upload image, audio, or video for chat",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="chat_media", type="string", format="binary", description="Media file (image/audio/video)")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Media uploaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="media_url", type="string")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function uploadChatMedia(Request $request)
    {
        $input = $request->all();
        $thumbfilePath = '';

        $chat = new ConversationMedia();
        $userid = Auth::user()->id;
        $contentType = $request->content_type;

        $validator = Validator::make($input, [
            'content_type' => 'required',
            'file' => 'required',
        ]);

        if ($this->validate($validator)) {
            try {
                if (!empty($request->file('file'))) {
                    //$extension = $request->file('file')->getClientOriginalExtension();
                    $imgmime = $request->file('file')->getMimeType();
                    $extension = explode("/", $imgmime)[1];
                    if ($contentType == "IMAGE") {
                        if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                            $fileNameExt = time() . rand();
                            $fileName = $fileNameExt . '.' . $extension;
                            $imagePath = "chat/$userid";
                            $imagePath = Storage::put($imagePath, $request->file('file'));
                            $thumb_path = "chat/$userid/thumb/" . $fileName;
                            $image = Image::make($request->file('file'))->resize(100, 100);
                            Storage::put($thumb_path, $image->stream());
                            $thumbfilePath = $thumb_path;
                        }
                    } elseif ($contentType == "AUDIO") {
                        $fileNameExt = time();
                        $fileName = $fileNameExt . '.' . $extension;
                        $imagePath = "chat/$userid";
                        $s = Storage::put($imagePath, ($request->file('file')));
                        $imagePath = $s;
                    } elseif ($contentType == "VIDEO") {
                        $image_path = "chat/$userid";
                        $imagePath = Storage::put($image_path, $request->file('file'));
                        $source_path = config('app.cdn_url') . $imagePath;
                        $destination_path = "chat/$userid/";
                        $image = makeThumbnailFromVideo($source_path, $destination_path);
                        $thumbfilePath = $image['thumb'];
                    }
                    $chat->content_type = $contentType;
                    $chat->user_id = $userid;
                    $chat->file = $imagePath;
                    $chat->thumb = $thumbfilePath;
                    $chat->save();
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Get user notifications with pagination
     * @deprecated This method has been moved to Modules\Notification\Http\Controllers\Api\NotificationController
     *
     * @param Request $request
     * @return void
     */
    public function getNotification(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            $notifications = Notification::where('user_id', $user_id)
                ->orderBy('id', 'desc')
                ->paginate(10);
            if (isset($notifications[0])) {
                foreach ($notifications as $k => $noti) {
                    if ($noti->is_read == 0) {
                        $noti->is_read = 1;
                        $noti->save();
                    }
                    $sender_info = User::getBasicInfo($noti->sender_id);
                    $data = [];
                    $notifications[$k]['sent_at'] = $noti->created_at->diffForHumans();
                    if ($noti->type == 'POSTADD') {
                        $data['sender_into'] = $sender_info;
                    } else {
                        $data['sender_into'] = $sender_info;
                    }

                    $notifications[$k]->sender_info = $data['sender_into'];
                }
                $this->status = "true";
                $this->message = trans('api_common.notification.success');
                $this->data = $notifications;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.notification.not_found');
                $this->data = collect([]);
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * Remove single or all user notifications
     * @deprecated This method has been moved to Modules\Notification\Http\Controllers\Api\NotificationController
     *
     * @OA\Post(
     *     path="/api/delete-notification",
     *     tags={"Notifications"},
     *     summary="Delete notifications (Deprecated)",
     *     description="Delete single or all user notifications - deprecated, moved to NotificationController",
     *     deprecated=true,
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="notification_id", type="integer", description="Notification ID (optional, omit to delete all)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Notification deleted",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function deleteNotification(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            if (isset($input['notification_id']) && $input['notification_id'] != "'") {
                Notification::where('id', $input['notification_id'])->where('user_id', $user_id)->delete();
            } else {
                Notification::where('user_id', $user_id)->delete();
            }

            $this->status = "true";
            $this->message = trans('api_common.notification.delete');
            $this->data = collect([]);
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * Send push notification for chat messages
     * @deprecated This method has been moved to Modules\Notification\Http\Controllers\Api\NotificationController
     *
     * @OA\Post(
     *     path="/api/send-chat-notification",
     *     tags={"Notifications"},
     *     summary="Send chat notification (Deprecated)",
     *     description="Send push notification for chat messages - deprecated, moved to NotificationController",
     *     deprecated=true,
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id","other_user_id"},
     *             @OA\Property(property="user_id", type="integer", description="Sender user ID"),
     *             @OA\Property(property="other_user_id", type="integer", description="Receiver user ID")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Notification sent"
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function sendChatNotification(Request $request)
    {
        $other_user_id = $request->other_user_id;
        $msg_permission = User::select('message_permission')->find($other_user_id);
        if ($msg_permission->message_permission) {
            $user_id = $request->user_id;
            $chatData =  DB::table("message")->select('message.*', 'first_name', 'last_name', 'users.thumb_image as user_thumb_image')->join('users', 'users.id', 'message.user_id')->where('other_user_id', $other_user_id)->orderBy('message.id', 'desc')->first();
            $message = [
                'title' => $chatData->first_name . " " . $chatData->last_name,
                'description' => $chatData->message_type == "TEXT" ? base64_decode($chatData->msg) : $chatData->message_type
            ];
            //$data = json_encode(['user_id'=>$user_id,'other_user_id'=>$other_user_id]);
            $data = json_encode(['type' => 'CHAT', 'chat_data' => $chatData]);
            PushNotification::NotifyAll($other_user_id, $message, $data);
        }
    }

    /**
     * Test function to send push notification message
     * @internal For testing purposes only
     *
     * @OA\Get(
     *     path="/api/send-test-message",
     *     tags={"Testing"},
     *     summary="Send test notification",
     *     description="Test function to send push notification - for development/testing only",
     *     deprecated=true,
     *     @OA\Response(
     *         response=200,
     *         description="Test notification sent"
     *     )
     * )
     *
     * @return void
     */
    public function sendMessage()
    {
        $message = [
            'description' => 'test message',
            'title' => 'Test',
        ];
        //$data = json_encode(["post_id"=>164,"type"=>"POSTADD"]);
        //$data = json_encode(["post_id"=>170,'bid_id'=>89,"type"=>'BIDACCEPTED']);
        //$data = json_encode(["post_id"=>170,'bid_id'=>89,"counter_price"=>3000,"type"=>'COUNTERBID']);
        //$data = json_encode(["post_id"=>170,'bid_id'=>89,'type'=>'NEWBID']);
        $data = ''; //json_encode(["post_id"=>170, "amount"=>1500,'type'=>'PAYMENTREQ']);
        PushNotification::NotifyAll(14, $message, $data, 'TEST');
    }

    /**
     * Get user profile image by user ID
     *
     * @OA\Get(
     *     path="/api/user-image",
     *     tags={"Users"},
     *     summary="Get user profile image",
     *     description="Retrieve user's profile image by user ID",
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Image returned",
     *         @OA\MediaType(
     *             mediaType="image/jpeg"
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getUserProfileImage(Request $request)
    {
        $input = $request->all();
        $user_id = $input['user_id'];
        $ctype = "image/jpeg";
        try {
            $usr_info = User::select('profile_picture')->where('id', $user_id)->first();
            if (!empty($usr_info)) {
                $images = $usr_info['profile_picture'];
            } else {
                $images = url('public/img/avatar.jpg');
            }
            $file_extension = strtolower(substr(strrchr($images, "."), 1));
            switch ($file_extension) {
                case "gif":
                    $ctype = "image/gif";
                    break;
                case "png":
                    $ctype = "image/png";
                    break;
                case "jpeg":
                    $ctype = "image/jpeg";
                    break;
                case "jpg":
                    $ctype = "image/jpeg";
                    break;
                default:
                    $ctype = "application/force-download";
            }
            header("Content-type:  $ctype");
            readfile($images);
            return;
            //print '<img src=' . $images . ' />';
        } catch (\Exception $ex) {
            header("Content-type:  image/jpeg");
            readfile(url('public/img/avatar.jpg'));
            return;
            //print '<img src=' . $images . ' />';
        }
    }

    /**
     * Sync user contacts and find registered users
     *
     * @OA\Post(
     *     path="/api/sync-contacts",
     *     tags={"Users"},
     *     summary="Sync contacts",
     *     description="Sync phone contacts and find registered users",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"contacts"},
     *             @OA\Property(property="contacts", type="string", description="Comma-separated phone numbers")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Contacts synced successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function syncContacts(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        $user_no = Auth::user()->phone_code . Auth::user()->phone_number;
        $validator = Validator::make($input, [
            'contacts' => 'required'
        ]);
        if ($this->validate($validator)) {
            try {
                $contacts = explode(",", $input['contacts']);
                $contacts = array_diff($contacts, [$user_no]);
                //get blocked users
                $users = UserBlock::blockedFriends($user_id);
                $members = User::selectRaw('users.*');
                if (isset($input['group_id']) && $input['group_id'] > 0) {
                    $members = $members->selectRaw('(select COUNT(gm.id) from group_members gm where gm.user_id = users.id and group_id =' . $input['group_id'] . ') as is_member');
                    //->leftJoin('group_members','users.id',\DB::raw('group_members.user_id AND group_id='.$input['group_id']));
                }
                $members = $members->where(function ($query) use ($contacts) {
                    $query->whereIn(DB::raw('concat(phone_code,"",phone_number)'), $contacts)
                        ->orWhereIn('phone_number', $contacts);
                })->whereRoleId(2)
                    ->whereNotIn('users.id', $users)->get();
                $data['members'] = $members;
                if (!empty($members)) {
                    foreach ($members as $k => $member) {
                        $friend_id = $member->id;
                        $members[$k]->is_friend = Friend::getFriendStatus($user_id, $friend_id);
                        $contacts = array_diff($contacts, [$member->phone_code . $member->phone_number]);
                    }
                }
                $data['non_members'] = explode(',', implode(',', $contacts));
                $this->status = "true";
                $this->message = trans('api_common.contacts.success');
                $this->data = collect($data);
            } catch (\Exception $e) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Send friend request to another user
     *
     * @OA\Post(
     *     path="/api/add-friend",
     *     tags={"Users"},
     *     summary="Add friend",
     *     description="Send a friend request to another user",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id"},
     *             @OA\Property(property="user_id", type="integer", example=5, description="ID of user to send friend request")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Friend request sent successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Friend request sent successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=5),
     *                 @OA\Property(property="name", type="string", example="Friend Name"),
     *                 @OA\Property(property="profile_picture", type="string", example="users/profile.jpg"),
     *                 @OA\Property(property="is_friend", type="integer", example=2, description="0=not friend, 1=friends, 2=request sent, 3=request received")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Request already sent or user blocked",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Friend request already sent")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function sendFriendRequest(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'user_id' => 'required'
        ]);
        if ($this->validate($validator)) {
            $user_id  = Auth::user()->id;
            $user_name  = Auth::user()->name;
            $friend_id = $input['user_id'];
            try {
                $is_blocked = UserBlock::getIsBlocked($user_id, $friend_id);
                if (empty($is_blocked)) {
                    $is_requested = Friend::where(function ($result) use ($user_id, $friend_id) {
                        $result->where('user_id', $user_id)
                            ->where('friend_id', $friend_id);
                    })
                        ->orWhere(function ($result) use ($user_id, $friend_id) {
                            $result->where('friend_id', $user_id)
                                ->where('user_id', $friend_id);
                        })
                        ->count();
                    if ($is_requested > 0) {
                        $this->status = "false";
                        $this->message = trans('api_common.user.request_already_sent');
                        $this->data = [];
                    } else {
                        $friend = new Friend();
                        $friend->user_id = $user_id;
                        $friend->friend_id = $friend_id;
                        $friend->save();
                        Notification::sendNotification($friend_id, $user_id, 'FRIEND_REQUEST', 'New Friend Request', $user_name . ' sent you friend request');

                        $this->status = "true";
                        $this->message = trans('api_common.user.request_sent');
                        $profile = User::getBasicInfo($friend_id);
                        $profile->is_friend = Friend::getFriendStatus($user_id, $friend_id);
                        $this->data = $profile;
                    }
                } elseif ($is_blocked->user_id == $user_id) {
                    $this->status = "false";
                    $this->message = trans('api_common.user.you_blocked_user');
                    $this->data = [];
                } elseif ($is_blocked->user_id == $friend_id) {
                    $this->status = "false";
                    $this->message = trans('api_common.user.user_blocked_you');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }
    /**
     * Mark or unmark a user as favorite
     *
     * @OA\Post(
     *     path="/api/make-favorite",
     *     tags={"Users"},
     *     summary="Mark user as favorite",
     *     description="Mark or unmark a user as favorite",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id","status"},
     *             @OA\Property(property="user_id", type="integer", description="User ID to mark as favorite"),
     *             @OA\Property(property="status", type="integer", description="1 to mark, 0 to unmark")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Favorite status updated",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function markFavorite(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'user_id' => 'required',
            'status' => 'required'
        ]);
        if ($this->validate($validator)) {
            $user_id  = Auth::user()->id;
            $user_name  = Auth::user()->name;
            $friend_id = $input['user_id'];
            try {
                if ($input['status'] == 1) {
                    $favorite = Favorite::where('user_id', $user_id)->first();
                    if (empty($favorite)) {
                        $favorite = new Favorite();
                    }
                    $favorite->user_id = $user_id;
                    $favorite->friend_id = $friend_id;
                    $favorite->save();
                    $this->status = "true";
                    $this->message = trans('api_common.user.favorite');
                } else {
                    Favorite::where('user_id', $user_id)->delete();
                    $this->status = "true";
                    $this->message = trans('api_common.user.unfavorite');
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Accept, decline, unfriend, or cancel friend request
     *
     * @OA\Post(
     *     path="/api/friend-request-accept-decline",
     *     tags={"Users"},
     *     summary="Accept/decline friend request",
     *     description="Accept, decline, unfriend, or cancel friend request",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id","status"},
     *             @OA\Property(property="user_id", type="integer", example=5, description="ID of user"),
     *             @OA\Property(property="status", type="integer", enum={1, 2, 3, 4}, example=1, description="1=accept, 2=decline, 3=unfriend, 4=cancel")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Action completed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Friend request accepted"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=5),
     *                 @OA\Property(property="name", type="string", example="Friend Name"),
     *                 @OA\Property(property="profile_picture", type="string", example="users/profile.jpg"),
     *                 @OA\Property(property="is_friend", type="integer", example=1, description="0=not friend, 1=friends, 2=request sent, 3=request received")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="User blocked or request not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Friend request not found")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function respondFriendRequest(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'user_id' => 'required',
            'status' => 'required'
        ]);
        if ($this->validate($validator)) {
            $user_id  = Auth::user()->id;
            $friend_id = $input['user_id'];
            try {
                $is_requested = Friend::where(function ($result) use ($user_id, $friend_id) {
                    $result->where('user_id', $user_id)
                        ->where('friend_id', $friend_id);
                })
                    ->orWhere(function ($result) use ($user_id, $friend_id) {
                        $result->where('friend_id', $user_id)
                            ->where('user_id', $friend_id);
                    })
                    ->first();
                if (!empty($is_requested)) {
                    $is_blocked = UserBlock::getIsBlocked($user_id, $friend_id);
                    if (empty($is_blocked)) {
                        if ($input['status'] == 1) {
                            $is_requested->status = 1;
                            $is_requested->save();
                            $this->status = "true";
                            $this->message = trans('api_common.user.request_accepted');
                        } elseif ($input['status'] == 2) {
                            $is_requested->delete();
                            $this->status = "true";
                            $this->message = trans('api_common.user.request_declined');
                        } elseif ($input['status'] == 3) {
                            $is_requested->delete();
                            $this->status = "true";
                            $this->message = trans('api_common.user.request_unfriend');
                        } elseif ($input['status'] == 4) {
                            $is_requested->delete();
                            $this->status = "true";
                            $this->message = trans('api_common.user.request_cancelled');
                        }
                        $profile = User::getBasicInfo($friend_id);
                        $profile->makeHidden(['allergies', 'total_order', 'total_booking', 'total_calories', 'today_calories', 'weeks', 'weeks_array', 'restaurant', 'restaurant_array', 'cuisine', 'cuisine_array', 'food_types', 'food_types_array', 'service', 'service_array', 'park', 'park_array', 'payment', 'payment_array', 'rating']);
                        $profile->is_friend = Friend::getFriendStatus($user_id, $friend_id);
                        $this->data = $profile;
                    } elseif ($is_blocked->user_id == $user_id) {
                        $this->status = "false";
                        $this->message = trans('api_common.user.you_blocked_user_respond');
                        $this->data = [];
                    } elseif ($is_blocked->user_id == $friend_id) {
                        $this->status = "false";
                        $this->message = trans('api_common.user.user_blocked_you_respond');
                        $this->data = [];
                    }
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.user.request_not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Block or unblock another user
     *
     * @OA\Post(
     *     path="/api/user_block",
     *     tags={"Users"},
     *     summary="Block/unblock user",
     *     description="Block or unblock another user",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id","status"},
     *             @OA\Property(property="user_id", type="integer", example=5, description="ID of user to block/unblock"),
     *             @OA\Property(property="status", type="integer", enum={0, 1}, example=1, description="1=block, 0=unblock")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User blocked/unblocked successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="User blocked successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function blockUser(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        $validator = Validator::make($input, [
            'user_id' => 'required',
            'status' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if ($this->validate($validator)) {
                    $other_id = $request->user_id;
                    $status = $request->status;
                    if ($status == 1) {
                        $block = UserBlock::firstOrNew(['user_id' => $user_id, 'other_id' => $other_id]);
                        $block->user_id = $user_id;
                        $block->other_id = $other_id;
                        $block->save();
                        $this->status = "true";
                        $this->message = trans('api_common.user.user_block_success');
                        $this->data = [];
                    } else {
                        $check = UserBlock::where(['user_id' => $user_id, 'other_id' => $other_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.user.user_unblock_success');
                        $this->data = [];
                    }
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Get list of users blocked by the authenticated user
     *
     * @OA\Post(
     *     path="/api/blocked-users",
     *     tags={"Users"},
     *     summary="Get blocked users",
     *     description="Get paginated list of users blocked by the authenticated user",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="page", type="integer", example=1, description="Page number for pagination")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Blocked users retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Blocked users retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="data", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=5),
     *                         @OA\Property(property="name", type="string", example="Blocked User"),
     *                         @OA\Property(property="profile_picture", type="string", example="users/profile.jpg")
     *                     )
     *                 ),
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="per_page", type="integer", example=10)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function blockedUsers(Request $request)
    {
        $input = $request->all();
        try {
            $users = UserBlock::getUsers()->paginate(10);
            if (isset($users[0])) {
                $this->status = "true";
                $this->message = trans('api_common.user.success');
                $this->data = $users;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.user.not_found');
                $this->data = collect([]);
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.resturant.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * Get list of user's friends with last message
     *
     * @OA\Post(
     *     path="/api/my-friends",
     *     tags={"Users"},
     *     summary="Get friends list",
     *     description="Get paginated list of user's friends with last message information",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="page", type="integer", example=1, description="Page number, use -1 for all friends")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Friends retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Friends retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="data", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=5),
     *                         @OA\Property(property="name", type="string", example="Friend Name"),
     *                         @OA\Property(property="profile_picture", type="string", example="users/profile.jpg"),
     *                         @OA\Property(property="last_message", type="object",
     *                             @OA\Property(property="message", type="string", example="Hello"),
     *                             @OA\Property(property="created_at", type="string", example="2026-01-20 10:00:00")
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="per_page", type="integer", example=10)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function myFriends(Request $request)
    {
        $input = $request->all();
        //try {
        $perPage = 10;
        if (isset($request->page) && $request->page == -1) {
            $perPage = 999999;
        }
        $friends = Friend::getFriends()->paginate($perPage);
        foreach ($friends as $k => $friend) {
            $friends[$k]->profile_picture = file_checker($friend->profile_picture, 'avatar');
            $friends[$k]->last_message = Message::getLastMessage($friend->id, Auth::user()->id);
        }
        if (isset($friends[0])) {
            $this->status = "true";
            $this->message = trans('api_common.user.friend_get_success');
            $this->data = $friends;
        } else {
            $this->status = "true";
            $this->message = trans('api_common.user.friend_not_found');
            $this->data = collect([]);
        }
        /*} catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }*/
        $this->response();
    }


    //New APIS
    /**
     * Update user's phone number after OTP verification
     *
     * @OA\Post(
     *     path="/api/update_phone_number",
     *     tags={"Users"},
     *     summary="Update phone number",
     *     description="Update user's phone number after OTP verification",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"phone_code","phone_number","otp_code"},
     *             @OA\Property(property="phone_code", type="string", description="Phone country code"),
     *             @OA\Property(property="phone_number", type="string", description="New phone number"),
     *             @OA\Property(property="otp_code", type="string", description="OTP verification code")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Phone number updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function updatePhoneNumber(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone_code' => 'required',
            'otp_code' => 'required',
            'phone_number' => 'required|unique:users,phone_number,' . Auth::user()->id,
        ]);
        if ($this->validate($validator)) {
            $user_data = User::where('id', Auth::user()->id)->first();
            if (!empty($user_data)) {
                $otp = UserOtp::where(['phone_code' => $request->phone_code, 'phone_number' => $request->phone_number, 'otp_code' => $request->otp_code])->first();
                if ($otp) {
                    $user_data->phone_code = isset($request->phone_code) ? $request->phone_code : '';
                    $user_data->phone_number = isset($request->phone_number) ? $request->phone_number : $user_data->phone_number;
                    $user_data->save();
                    $this->status = "true";
                    $this->message = trans('api_user.get_profile.update_success');
                    $this->data = $user_data;
                } else {
                    $this->status = "false";
                    $this->message = trans('api_user.forgot.invalid_otp');
                    $this->data = [];
                }
            } else {
                $this->message = trans('api_user.get_profile.error');
            }
        }
        $this->response();
    }
    /**
     * Check phone number availability and send OTP
     *
     * @OA\Post(
     *     path="/api/check_phone_number",
     *     tags={"Users"},
     *     summary="Check phone and send OTP",
     *     description="Verify phone number availability and send OTP for phone number change",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"phone_code","phone_number"},
     *             @OA\Property(property="phone_code", type="string", example="+1"),
     *             @OA\Property(property="phone_number", type="string", example="1234567890")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="OTP sent successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="OTP sent"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function sendOtpForPhoneChange(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone_code' => 'required',
            'phone_number' => 'required|unique:users,phone_number,' . Auth::user()->id,
        ]);
        if ($this->validate($validator)) {
            $user_data = User::where('id', Auth::user()->id)->first();
            if (!empty($user_data)) {
                $otp_code = generateOtp();
                $otp = UserOtp::where(['phone_code' => $request->phone_code, 'phone_number' => $request->phone_number])->first();
                if (!$otp) {
                    $otp = new UserOtp;
                    $otp->phone_code = $request->phone_code;
                    $otp->phone_number = $request->phone_number;
                    $otp->email = !empty($request['email']) ? $request['email'] : '';
                    $otp->username = !empty($request['username']) ? $request['username'] : '';
                }
                $otp->otp_code = $otp_code;
                $otp->save();
                sendInfobipMessage('Hidaya: Your OTP for verification is ' . $otp_code, $request->phone_code, $request->phone_number);
                app(Infobip::class)->whatsappOtp($otp_code, $request->phone_code . $request->phone_number);
                //sendOtp($user->phone_number, $user->phone_code, 'signup', $temp_passord);
                $this->status = "true";
                $this->message = trans('api_common.new_otp');
                $this->data = $otp;
            } else {
                $this->message = trans('api_user.get_profile.error');
            }
        }
        $this->response();
    }

    /*public function setStation(Request $request){
        $input = $request->all();
        $user_id = Auth::user()->id;
        $validator = Validator::make($input, [
            'station_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if ($this->validate($validator)) {
                        $user = User::find($user_id);
                        $user->station_id = $input['station_id'];
                        $user->save();

                        $this->status = "true";
                        $this->message = trans('api_common.user.success');
                        $this->data = [];

                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }*/

    /**
     * Delete user account and remove all associated data
     *
     * @OA\Post(
     *     path="/api/delete_account",
     *     tags={"Users"},
     *     summary="Delete account",
     *     description="Delete user account and remove all associated data (soft delete)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Account deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Account deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function deleteAccount(Request $request)
    {
        $user_data = User::where('id', Auth::user()->id)->first();
        if (!empty($user_data)) {
            $user_data->is_deleted = 1;
            $user_data->save();
            UserDevices::where('user_id', $user_data->id)->delete();
            $user_data->AauthAcessToken()->delete();
            $this->status = "true";
            $this->message = trans('api_user.account_delete');
            $this->data = [];
        } else {
            $this->message = trans('api_user.get_profile.error');
        }
        $this->response();
    }
}

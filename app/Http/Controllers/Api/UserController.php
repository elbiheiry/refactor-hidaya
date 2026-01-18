<?php

namespace App\Http\Controllers\Api;

use Intervention\Image\Facades\Image;
use App\Lib\Infobip;
use Modules\Location\Entities\{City, Country, Region};
use App\Models\{
    User,
    Stream,
    UserOtp,
    UserBlock,
    GuestLogin,
    UserDevices,
    PlanPurchase,
};
use Modules\Music\Entities\MusicAlbum;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Lib\PushNotification;
use Illuminate\Support\Facades\{DB, App, Auth, Hash, Mail, Config, Storage, Password, Validator, Cache};
use App\Http\Controllers\ApiController;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Modules\Athkar\Entities\AthkarCategory;
use Modules\Banner\Entities\Banner as EntitiesBanner;
use Modules\Dua\Entities\DuaCategory as EntitiesDuaCategory;
use Modules\Quran\Entities\Chapter;
use Modules\Radio\Entities\Playlist;
use Modules\Radio\Entities\TimeSlot;
use Modules\Reciter\Entities\Reciter;
use Modules\Reel\Entities\Reel;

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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"OTP sent successfully.","data":{"user_id":1}}'])]
    #[QueryParameter(name: 'phone_number', type: 'string', required: true), QueryParameter(name: 'email', type: 'string', required: false), QueryParameter(name: 'country_code', type: 'string', required: true)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Login successful.","data":{"user":{"id":1,"name":"User"},"token":"auth_token"}}'])]
    #[QueryParameter(name: 'social_id', type: 'string', required: true), QueryParameter(name: 'social_type', type: 'string', required: true, description: 'google, apple, facebook'), QueryParameter(name: 'device_id', type: 'string', required: true), QueryParameter(name: 'device_type', type: 'string', required: true), QueryParameter(name: 'device_token', type: 'string', required: true)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Registration successful.","data":{"user":{"id":1,"name":"User"},"token":"auth_token"}}'])]
    #[QueryParameter(name: 'name', type: 'string', required: true), QueryParameter(name: 'email', type: 'string', required: false), QueryParameter(name: 'phone_number', type: 'string', required: true), QueryParameter(name: 'password', type: 'string', required: true), QueryParameter(name: 'otp', type: 'string', required: true), QueryParameter(name: 'device_id', type: 'string', required: true), QueryParameter(name: 'device_type', type: 'string', required: true), QueryParameter(name: 'device_token', type: 'string', required: true)]
    public function signup(Request $request)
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Login successful.","data":{"user":{"id":1,"name":"User"},"token":"auth_token"}}'])]
    #[QueryParameter(name: 'email', type: 'string', required: true), QueryParameter(name: 'password', type: 'string', required: true), QueryParameter(name: 'device_id', type: 'string', required: true), QueryParameter(name: 'device_type', type: 'string', required: true)]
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
                ->where('role_id', 2)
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Logout successful.","data":[]}'])]
    #[QueryParameter(name: 'device_id', type: 'string', required: true)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"OTP sent successfully.","data":[]}'])]
    #[QueryParameter(name: 'email', type: 'string', required: true)]
    public function forgot(Request $request)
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"OTP verified.","data":[]}'])]
    #[QueryParameter(name: 'email', type: 'string', required: true), QueryParameter(name: 'otp', type: 'string', required: true)]
    public function otpVerify(Request $request)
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Password reset successful.","data":[]}'])]
    #[QueryParameter(name: 'email', type: 'string', required: false), QueryParameter(name: 'phone_number', type: 'string', required: false), QueryParameter(name: 'password', type: 'string', required: true), QueryParameter(name: 'password_confirmation', type: 'string', required: true)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Profile fetched.","data":{"user":{"id":1,"name":"User","email":"user@example.com"}}}'])]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Verification link sent.","data":{}}'])]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Profile updated.","data":{"user":{"id":1,"name":"Updated"}}}'])]
    #[QueryParameter(name: 'name', type: 'string', required: false), QueryParameter(name: 'email', type: 'string', required: false), QueryParameter(name: 'profile_picture', type: 'file', required: false), QueryParameter(name: 'bio', type: 'string', required: false), QueryParameter(name: 'phone_number', type: 'string', required: false)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Profile picture removed.","data":{"user":{"id":1}}}'])]
    #[QueryParameter(name: 'status', type: 'int', required: true, description: '1=remove')]
    public function removeProfile(Request $request)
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
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Permissions updated.","data":[]}'])]
    #[QueryParameter(name: 'is_chat_notification', type: 'int', required: false), QueryParameter(name: 'is_group_notification', type: 'int', required: false), QueryParameter(name: 'is_other_notification', type: 'int', required: false)]
    public function notificationPermissions(Request $request)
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Home data fetched.","data":{"banners":[],"dua":[],"anasheed":[],"streams":[]}}'])]
    public function userHomeData(Request $request)
    {
        $user_id = Auth::id();
        $locale = App::getLocale();

        $cacheKey = "home_{$user_id}_{$locale}";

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

            $data['dua'] = EntitiesDuaCategory::query()
                ->select(['id', "{$locale}_title as title", 'image'])
                ->whereStatus(true)
                ->whereForKids(false)
                ->withCount('favorite', 'subcategory')
                ->limit(20)
                ->get();

            $data['anasheed'] = MusicAlbum::query()
                ->select(['id', "{$locale}_title as title", 'image'])
                ->whereForKids(false)
                ->whereStatus(true)
                ->has('songs')
                ->withCount('favorite', 'songs')
                ->limit(20)
                ->get();

            $data['chapters'] = Chapter::query()
                ->select(['id', "{$locale}_title as title", 'image'])
                ->whereForKids(false)
                ->whereStatus(true)
                ->limit(20)
                ->get();

            $data['athkar'] = AthkarCategory::query()
                ->select(['id', "{$locale}_title as title", 'image'])
                ->whereForKids(false)
                ->withCount('favorite', 'subcategory')
                ->whereStatus(true)
                ->limit(20)
                ->get();

            $timeslot = TimeSlot::where('start_time', '<=', date('H:i'))->where('end_time', '>', date('H:i'))->first();

            $data['admin_radio_url'] = $timeslot && Playlist::whereIn('day', [0, date("N")])->where('time_slot_id', $timeslot->id)->where('song_uploaded', 1)->exists()
                ? config('app.admin_station_url')
                : null;

            Cache::remember($cacheKey, now()->addHour(), function () use ($data) {
                return $data;
            });
        }

        $data['reciters'] = Reciter::query()
            ->select('id', "{$locale}_title as title", "{$locale}_description as description", 'image', 'is_favourite')
            ->whereStatusAndIsFavourite(true, true)
            ->limit(20)
            ->get()
            ->toArray();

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

    public function radioChannels()
    {
        $channels = Channel::orderBy('id', 'desc')->get();
        return $this->successResponse($channels, __('api_common.channel.success'));
    }

    /**
     * Update user profile visibility permissions
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Permission updated.","data":{}}'])]
    #[QueryParameter(name: 'status', type: 'int', required: true, description: '1=visible, 0=hidden')]
    public function profileSeenPermissions(Request $request)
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Language updated.","data":[]}'])]
    #[QueryParameter(name: 'default_lang', type: 'string', required: true, description: 'ar, en, fr, ur, etc')]
    public function defaultLangSet(Request $request)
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Password changed.","data":[]}'])]
    #[QueryParameter(name: 'old_password', type: 'string', required: true), QueryParameter(name: 'password', type: 'string', required: true), QueryParameter(name: 'password_confirmation', type: 'string', required: true)]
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
     * @return void
     */
    public function broker()
    {
        return Password::broker();
    }

    /**
     * Get list of all active countries
     *
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Countries fetched.","data":[{"id":1,"name":"Country"}]}'])]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Regions fetched.","data":[{"id":1,"name":"Region"}]}'])]
    #[QueryParameter(name: 'country_id', type: 'int', required: true)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Cities fetched.","data":[{"id":1,"name":"City"}]}'])]
    #[QueryParameter(name: 'region_id', type: 'int', required: true)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"OTP resent.","data":[]}'])]
    #[QueryParameter(name: 'phone_number', type: 'string', required: true), QueryParameter(name: 'country_code', type: 'string', required: true)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Media uploaded.","data":{"url":"media_url"}}'])]
    #[QueryParameter(name: 'file', type: 'file', required: true), QueryParameter(name: 'type', type: 'string', required: true, description: 'image, audio, video')]
    public function addChatMedia(Request $request)
    {
        $input = $request->all();
        $thumbfilePath = '';

        $chat = new \App\Models\ConversationMedia();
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

                    $this->data['file'] = $imagePath;
                    $this->data['thumb'] = $thumbfilePath;
                    $this->status = "true";
                    $this->message = trans('api_common.chat.media_upload_success');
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Notification removed.","data":[]}'])]
    #[QueryParameter(name: 'notification_id', type: 'int', required: false, description: 'Omit to delete all')]
    public function removeNotification(Request $request)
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Notification sent.","data":[]}'])]
    #[QueryParameter(name: 'other_user_id', type: 'int', required: true), QueryParameter(name: 'message', type: 'string', required: true)]
    public function chatNotification(Request $request)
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
     *
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Test message sent.","data":[]}'])]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Image fetched.","data":{"image":"url"}}'])]
    #[QueryParameter(name: 'user_id', type: 'int', required: true)]
    public function getImage(Request $request)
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Contacts synced.","data":{"registered_users":[],"unregistered_users":[]}}'])]
    #[QueryParameter(name: 'contacts', type: 'array', required: true, description: 'Array of contact numbers to sync')]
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
                $users = \App\Models\UserBlock::blockedFriends($user_id);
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
                        $members[$k]->is_friend = \App\Models\Friend::getFriendStatus($user_id, $friend_id);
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Friend request sent.","data":[]}'])]
    #[QueryParameter(name: 'user_id', type: 'int', required: true, description: 'ID of user to send friend request to')]
    public function addFriend(Request $request)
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
                $is_blocked = \App\Models\UserBlock::getIsBlocked($user_id, $friend_id);
                if (empty($is_blocked)) {
                    $is_requested = \App\Models\Friend::where(function ($result) use ($user_id, $friend_id) {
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
                        $friend = new \App\Models\Friend();
                        $friend->user_id = $user_id;
                        $friend->friend_id = $friend_id;
                        $friend->save();
                        Notification::sendNotification($friend_id, $user_id, 'FRIEND_REQUEST', 'New Friend Request', $user_name . ' sent you friend request');

                        $this->status = "true";
                        $this->message = trans('api_common.user.request_sent');
                        $profile = User::getBasicInfo($friend_id);
                        $profile->is_friend = \App\Models\Friend::getFriendStatus($user_id, $friend_id);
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Favorite updated.","data":[]}'])]
    #[QueryParameter(name: 'user_id', type: 'int', required: true, description: 'ID of user to mark as favorite'), QueryParameter(name: 'status', type: 'int', required: true, description: '1 to add, 0 to remove')]
    public function makeFavorite(Request $request)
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
                    $favorite = \App\Models\Favorite::where('user_id', $user_id)->first();
                    if (empty($favorite)) {
                        $favorite = new \App\Models\Favorite();
                    }
                    $favorite->user_id = $user_id;
                    $favorite->friend_id = $friend_id;
                    $favorite->save();
                    $this->status = "true";
                    $this->message = trans('api_common.user.favorite');
                } else {
                    \App\Models\Favorite::where('user_id', $user_id)->delete();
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Request processed.","data":[]}'])]
    #[QueryParameter(name: 'user_id', type: 'int', required: true, description: 'ID of user for friend request'), QueryParameter(name: 'status', type: 'int', required: true, description: '1=accept, 2=decline, 3=unfriend, 4=cancel')]
    public function friendRequestAcceptDecline(Request $request)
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
                $is_requested = \App\Models\Friend::where(function ($result) use ($user_id, $friend_id) {
                    $result->where('user_id', $user_id)
                        ->where('friend_id', $friend_id);
                })
                    ->orWhere(function ($result) use ($user_id, $friend_id) {
                        $result->where('friend_id', $user_id)
                            ->where('user_id', $friend_id);
                    })
                    ->first();
                if (!empty($is_requested)) {
                    $is_blocked = \App\Models\UserBlock::getIsBlocked($user_id, $friend_id);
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
                        $profile->is_friend = \App\Models\Friend::getFriendStatus($user_id, $friend_id);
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"User blocked successfully.","data":[]}'])]
    #[QueryParameter(name: 'user_id', type: 'int', required: true, description: 'ID of user to block/unblock'), QueryParameter(name: 'status', type: 'int', required: true, description: '1 to block, 0 to unblock')]
    public function userBlock(Request $request)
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
                        $block = \App\Models\UserBlock::firstOrNew(['user_id' => $user_id, 'other_id' => $other_id]);
                        $block->user_id = $user_id;
                        $block->other_id = $other_id;
                        $block->save();
                        $this->status = "true";
                        $this->message = trans('api_common.user.user_block_success');
                        $this->data = [];
                    } else {
                        $check = \App\Models\UserBlock::where(['user_id' => $user_id, 'other_id' => $other_id])->delete();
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Success.","data":{"current_page":1,"data":[{"id":1,"name":"User Name","profile_picture":"url"}]}}'])]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Friends retrieved.","data":{"current_page":1,"data":[{"id":1,"name":"Friend Name","profile_picture":"url","last_message":"text"}]}}'])]
    public function myFriends(Request $request)
    {
        $input = $request->all();
        //try {
        $perPage = 10;
        if (isset($request->page) && $request->page == -1) {
            $perPage = 999999;
        }
        $friends = \App\Models\Friend::getFriends()->paginate($perPage);
        foreach ($friends as $k => $friend) {
            $friends[$k]->profile_picture = file_checker($friend->profile_picture, 'avatar');
            $friends[$k]->last_message = \App\Models\Message::getLastMessage($friend->id, Auth::user()->id);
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Phone number updated.","data":[]}'])]
    #[QueryParameter(name: 'phone_number', type: 'string', required: true), QueryParameter(name: 'country_code', type: 'string', required: true)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"OTP sent to phone number.","data":{"otp_id":1,"phone_code":"+1","phone_number":"1234567890"}}'])]
    #[QueryParameter(name: 'phone_code', type: 'string', required: true), QueryParameter(name: 'phone_number', type: 'string', required: true, description: 'Must be unique')]
    public function checkPhoneNumber(Request $request)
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
                        $user = \App\Models\User::find($user_id);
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Account deleted successfully.","data":[]}'])]
    #[QueryParameter(name: 'reason', type: 'string', required: false, description: 'Optional reason for account deletion')]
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

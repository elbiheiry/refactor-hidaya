<?php

namespace Modules\Common\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Support\Facades\Validator;
use Modules\User\Entities\User;
use Modules\Admin\Entities\Admin;
use Modules\Athkar\Entities\AthkarCategory;
use Modules\Dua\Entities\DuaCategory;
use Modules\Music\Entities\MusicAlbum;
use Illuminate\Support\Facades\{Storage, Auth, Hash};
use Illuminate\Database\Eloquent\ModelNotFoundException;

class HomeController extends Controller
{

    protected $redirectTo = '/register/confirm';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct() {}

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $userCountsByTenant = User::withoutGlobalScopes()
            ->selectRaw('tenant_id, COUNT(*) as total')
            ->where('id', '>', 2)
            ->whereNotNull('tenant_id')
            ->groupBy('tenant_id')
            ->pluck('total', 'tenant_id');

        $duaCountsByTenant = DuaCategory::withoutGlobalScopes()
            ->selectRaw('tenant_id, COUNT(*) as total')
            ->whereNotNull('tenant_id')
            ->groupBy('tenant_id')
            ->pluck('total', 'tenant_id');

        $anasheedCountsByTenant = MusicAlbum::withoutGlobalScopes()
            ->selectRaw('tenant_id, COUNT(*) as total')
            ->whereNotNull('tenant_id')
            ->groupBy('tenant_id')
            ->pluck('total', 'tenant_id');

        $athkarCountsByTenant = AthkarCategory::withoutGlobalScopes()
            ->selectRaw('tenant_id, COUNT(*) as total')
            ->whereNotNull('tenant_id')
            ->groupBy('tenant_id')
            ->pluck('total', 'tenant_id');

        // Get only active tenants
        $tenants = Tenant::query()->where('status', 1)->orderBy('name')->get();
        $tenantStats = $tenants->map(function ($tenant) use ($userCountsByTenant, $duaCountsByTenant, $anasheedCountsByTenant, $athkarCountsByTenant) {
            return [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'users_count' => (int) ($userCountsByTenant[$tenant->id] ?? 0),
                'dua_count' => (int) ($duaCountsByTenant[$tenant->id] ?? 0),
                'anasheed_count' => (int) ($anasheedCountsByTenant[$tenant->id] ?? 0),
                'athkar_count' => (int) ($athkarCountsByTenant[$tenant->id] ?? 0),
            ];
        })->values();

        // Get current tenant context
        $currentTenant = app('tenant');
        $currentTenantId = $currentTenant ? $currentTenant->id : null;
        $contentStats = [
            'user_count' => (int) $tenantStats->sum('users_count'),
            'dua_count' => (int) $tenantStats->sum('dua_count'),
            'anasheed_count' => (int) $tenantStats->sum('anasheed_count'),
            'athkar_count' => (int) $tenantStats->sum('athkar_count'),
        ];

        $tenantChart = [
            'labels' => $tenantStats->pluck('name')->values(),
            'users' => $tenantStats->pluck('users_count')->values(),
            'duas' => $tenantStats->pluck('dua_count')->values(),
            'anasheed' => $tenantStats->pluck('anasheed_count')->values(),
            'athkar' => $tenantStats->pluck('athkar_count')->values(),
        ];

        $data = [
            "page_title" => "Admin | Dashboard",
            "user_count" => $contentStats['user_count'],
            'tenants' => $tenantStats,
            'currentTenantId' => $currentTenantId,
            'currentTenant' => $currentTenant,
            'contentStats' => $contentStats,
            'tenantChart' => $tenantChart,
        ];
        return view('admin.dashboard', $data);
    }

    /**
     * profile to show profile edit.
     * 
     * @return void
     */
    public function profile(Request $request)
    {
        $user = Auth::guard('admin')->user();
        $user_city = Auth::guard('admin')->user();

        $input = ['name' => '', 'state' => '', 'country' => '', 'google_id' => '', 'google_place_id' => ''];

        if ($user_city != NULL) {
            $input['name'] = $user_city->name;
            $input['state'] = $user_city->state;
            $input['country'] = $user_city->country;
            $input['google_id'] = $user_city->google_id;
            $input['google_place_id'] = $user_city->google_place_id;
        }

        $data = [
            "page_title" => "Admin | Profile",
            'user' => $user,
            'user_city' => $input,
        ];
        return view('admin.profile', $data);
    }

    /**
     * updateProfile to update profile.
     * params Request $request
     * @return void
     */
    public function updateProfile(Request $request)
    {
        $input = $request->all();
        $id = Auth::guard('admin')->user()->id;

        $validator = Validator::make($input, [
            'name'              => 'required|regex:/^[a-zA-Z0-9 ]+$/u|max:50',
            'phone_number'      => 'required|numeric|digits_between:8,11',
            "phone_code"        => 'required',
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $user = Admin::findOrFail($id);

                $user->name = $input['name'];
                $user->phone_number = $input['phone_number'];
                $user->phone_code = $input['phone_code'];

                if (!empty($request->file('profile_picture'))) {
                    $extension = $request->file('profile_picture')->getClientOriginalExtension();
                    if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                        $extension = $request->file('profile_picture')->getClientOriginalExtension();
                        $fileNameExt = time();
                        $fileName = $fileNameExt . '.' . $extension;
                        $imagePath = 'users';
                        $s = Storage::put($imagePath, $request->file('profile_picture'));
                        $user->profile_picture = $s;
                    }
                }
                $user->save();
                session()->flash('alert-success', 'Admin profile updated successfully.');
                return redirectUser('profile');
            } catch (ModelNotFoundException $e) {
                $message = trans("admin_lang.record_update_failed");
                session()->flash('alert-danger', $message);
            }
        }
    }

    /**
     * updateEmail to update email of admin user.
     * params Request $request
     * @return void
     */
    // public function updateEmail(Request $request)
    // {
    //     $input = $request->all();
    //     $input['password_confirmation'] = $input['password'];

    //     $id = Auth::user()->id;
    //     $email = $input['email'];
    //     $password = $input['password'];

    //     $validator = Validator::make($input, [
    //         'email' => getRule('email', true) . '|unique:users,email,' . $id . '|unique:email_changes,email,' . $id . ',user_id',
    //         'password' => 'required|min:8',
    //     ]);

    //     if ($validator->fails()) {
    //         $errors = $validator->errors();
    //         return [
    //             'status' => false,
    //             'message' => $errors
    //         ];
    //     } else {
    //         try {
    //             $user = User::findOrFail($id);


    //             if (Hash::check($password, $user['password'])) {
    //                 /* Send Confirmation mail to change email */
    //                 $email_changes_message = '';

    //                 $new_email = $input['email'];
    //                 $confirmation_code = str_random(30);
    //                 $existing_email = EmailChange::whereEmail($new_email)->whereUserId($user->id)->first();



    //                 if (!$existing_email) {
    //                     EmailChange::create([
    //                         'email' => $new_email,
    //                         'remember_token' => $confirmation_code,
    //                         'user_id' => $user->id
    //                     ]);

    //                     EmailProvider::sendMail(
    //                         'user-verification-mail',
    //                         [
    //                             'confirmation_code' => $confirmation_code,
    //                             'first_name' => $user->first_name,
    //                             'last_name' => $user->last_name,
    //                             'email' => $new_email,
    //                             'url' => [
    //                                 'verify_url' => 'register/verify/' . $confirmation_code
    //                             ]
    //                         ]
    //                     );

    //                     $email_changes_message = 'You have changed your email. Verify your email(' . $input['email'] . ') address to activate. We have sent a link on your email. You can just click that URL. Click <a href="' . (route('resendverification', encrypt($user->id))) . '">here</a> to resend verification email.';
    //                 } else {
    //                     if ($existing_email->status == '0') {
    //                         $existing_email->remember_token = $confirmation_code;
    //                         $existing_email->save();

    //                         EmailProvider::sendMail(
    //                             'user-verification-mail',
    //                             [
    //                                 'confirmation_code' => $confirmation_code,
    //                                 'first_name' => $user->first_name,
    //                                 'last_name' => $user->last_name,
    //                                 'email' => $new_email,
    //                                 'url' => [
    //                                     'verify_url' => 'register/verify/' . $confirmation_code
    //                                 ]
    //                             ]
    //                         );

    //                         $email_changes_message = 'You have changed your email. Verify your email(' . $input['email'] . ') address to activate. We have sent a link on your email. You can just click that URL. Click <a href="' . (route('resendverification', encrypt($user->id))) . '">here</a> to resend verification email.';
    //                     } else {
    //                         $user->email = $new_email;
    //                         $user->save();
    //                         $email_changes_message = "Email id chnaged successfully.";
    //                     }
    //                 }

    //                 session()->flash('alert-success', $email_changes_message);
    //                 return [
    //                     'status' => true
    //                 ];
    //             } else {
    //                 return [
    //                     'status' => false,
    //                     'message' => ['password' => 'You have entered wrong password']
    //                 ];
    //             }
    //         } catch (ModelNotFoundException $e) {
    //             return [
    //                 'status' => false,
    //                 'message' => ['error' => 'Some Internal Error occured']
    //             ];
    //         }
    //     }
    // }

    /**
     * changePassword to change password of admin panel.
     * params Request $request
     * @return void
     */
    public function changePassword(Request $request)
    {
        $input = $request->all();
        $id = Auth::guard('admin')->user()->id;
        $message = ['password.regex' => 'Password must contain at least one number and one special character and both uppercase and lowercase letters.'];
        $validator = Validator::make($input, [
            'current_password' => getRule('current_password', true),
            'password'          => 'required_with:password_confirmation|same:password_confirmation|string|min:6|regex:/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).{6,}$/',
            'password_confirmation' => 'required|string|min:6|regex:/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).{6,}$/',
        ], $message);

        if ($validator->fails()) {
            $errors = $validator->errors();
            return [
                'status' => false,
                'message' => $errors
            ];
        } else {
            try {
                $old_pwd = $input['current_password'];
                $new_pwd = $input['password'];

                $user = Admin::findOrFail($id);

                if (Hash::check($old_pwd, $user['password'])) {
                    $user->password = bcrypt($new_pwd);
                    $user->is_default_password = 0;
                    $user->save();



                    session()->flash('alert-success', 'Password Changed successfully.');
                    return ['status' => true];
                } else {
                    return [
                        'status' => false,
                        'message' => ['current_password' => 'Current password is wrong.']
                    ];
                }
            } catch (ModelNotFoundException $e) {
                return [
                    'status' => false,
                    'message' => ['error' => 'Some Internal Error occured']
                ];
            }
        }
    }
}

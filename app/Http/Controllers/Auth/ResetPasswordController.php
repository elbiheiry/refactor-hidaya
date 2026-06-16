<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Support\Facades\Auth;
use Modules\User\Entities\User;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;



class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        // $this->middleware('guest');
    }

    protected function redirectTo()
    {
        $email      =  Auth::user()->email;
        $user_type  =  Auth::user()->role_id;

        if ($user_type == 2)
            return '/password-changed';
        else {
            return '/login';
        }
    }
    public function passwordChange(Request $request)
    {
        session()->flash('alert-success', 'You have password reset successfully.');
        return view('emails.password_change', [
            'user_name' => optional(Auth::user())->name ?? 'User',
        ]);
    }

    public function showResetForm(Request $request, $token = null)
    {

        $phone_number = '';
        if ($request->filled('phone_number')) {
            $phone_number = (string) $request->get('phone_number');
        } elseif ($request->has('pn')) {
            $phone_number = decrypt($request->get('pn'));
        }

        if (empty($phone_number) && !empty($token)) {
            $query = DB::table('password_resets')->latest('created_at')->get();
            foreach ($query as $row) {
                if (Hash::check($token, $row->token, [])) {
                    $phone_number = $row->phone_number ?? '';
                    break;
                }
            }
        }

        if (empty($token)) {
            return view('errors.404');
        }

        return view('auth.passwords.reset', compact('phone_number'))->with([
            'token' => $token,
            'phone_number' => $phone_number,
        ]);
    }

    protected function rules()
    {
        return [
            'token'                 => 'required',
            'phone_number'          => 'required',
            'password'               => 'required_with:password_confirmation|same:password_confirmation|string|min:8|regex:/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).{6,}$/',
            'password_confirmation'  => 'required|string|min:8|regex:/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).{6,}$/',
        ];
    }

    protected function messages()
    {
        return [
            'password.regex' => 'Password must contain at least one number and one special character and both uppercase and lowercase letters.',
            'password_confirmation.regex'  => 'Password must contain at least one number and one special character and both uppercase and lowercase letters.',
        ];
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token'                 => 'required',
            'phone_number' => 'required',
            'password' => 'required_with:password_confirmation|same:password_confirmation|min:8',
            'password_confirmation' => 'required|min:8'

        ]);
        $updatePassword = DB::table('password_resets')
            ->where([
                'phone_number' => $request->phone_number,
                //'token' => $request->token
            ])->first();
        if (!$updatePassword) {
            return back()->withInput()->with('error', 'Invalid token!');
        } else {
            if (Hash::check($request->token, $updatePassword->token, [])) {
                $user = User::where('phone_number', $request->phone_number)->where('is_deleted', 0)->where('social_type', 'NONE')->update(['password' => Hash::make($request->password)]);
                DB::table('password_resets')->where(['phone_number' => $request->phone_number])->delete();
                return redirect('/password-changed');
                return redirect('/login')->with('message', 'Your password has been changed!');
            }
        }
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\User\Entities\User;


class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Display the form to request a password reset link.
     *
     * @return \Illuminate\Http\Response
     */
    public function showLinkRequestForm(Request $request)
    {
        $phone_number = '';
        if ($request->has('pn')) {
            $phone_number = decrypt($request->get('pn'));
        }

        return view('auth.passwords.email', ['phone_number' => $phone_number]);
    }

    /**
     * Send a reset link to the given user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'phone_number' => 'required',
        ]);

        $user_check = User::where('phone_number', $request->phone_number)->first();
        if ($user_check && ($user_check->status == "2" || $user_check->status == "3")) {
            return back()->with('error', 'Your account is not activated. Please contact to Admin.');
        }

        if (! $user_check) {
            return back()->with('error', 'The phone number entered is not registered.');
        }

        $resetToken = Str::random(64);

        DB::table('password_resets')->updateOrInsert(
            ['phone_number' => $user_check->phone_number],
            [
                'phone_number' => $user_check->phone_number,
                'email' => $user_check->email ?? '',
                'token' => Hash::make($resetToken),
                'created_at' => now(),
            ]
        );

        $resetUrl = route('password.reset', ['token' => $resetToken, 'phone_number' => $user_check->phone_number]);

        Mail::send('emails.password_reset_link', [
            'user' => $user_check,
            'resetUrl' => $resetUrl,
        ], function ($message) use ($user_check) {
            $message->to($user_check->email)->subject('Password Reset Link');
        });

        return back()->with('status', 'Password reset link has been sent.');
    }
}

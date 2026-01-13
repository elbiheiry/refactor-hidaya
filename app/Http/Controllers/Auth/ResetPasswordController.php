<?php

namespace App\Http\Controllers\Auth;

use Auth;
use App\Models\User;
use App\Models\UserType;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use DB;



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

        if($user_type == 2)
            return '/password-changed';  
        else{
             return '/login';
        } 
    }
    public function passwordChange(Request $request){
        $request->session()->flash('alert-success','You have password reset successfully.');
             return view('emails.verify');
    }
    
    public function showResetForm(Request $request, $token = null)
    {   
        
         $email = '';       
          if ($request->has('em')) {            
            $email =  decrypt($request->get('em'));        
        }
        $user = DB::table('password_resets')->get();
        $email='';
        foreach($user as $user)
        {
            if(Hash::check($token, $user->token, []))
            {
                $email = $user->email;
            };
        }
        
        if(!empty($email))
        {
        return view('auth.passwords.reset',compact('email'))->with(
            ['token' => $token, 'email' => $email]
        );
        }else{
            return view('errors.600');
        }
    }
    
    protected function rules()
    {
        return [
            'token'                 => 'required',
            'email'                 => getRule('email', true),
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

    public function reset(Request $request){
        $request->validate([
            'token'                 => 'required',
            'email' => 'required|email',
            'password' => 'required_with:password_confirmation|same:password_confirmation|min:8',
            'password_confirmation' => 'required|min:8'

        ]);
        $updatePassword = DB::table('password_resets')
                            ->where([
                                'email' => $request->email,
                                //'token' => $request->token
                            ])->first();
        if(!$updatePassword){
            return back()->withInput()->with('error', 'Invalid token!');
        }else{
            if(Hash::check($request->token, $updatePassword->token, [])){
                $user = User::where('email', $request->email)->where('is_deleted', 0)->where('social_type', 'NONE')->update(['password' => Hash::make($request->password)]);
            DB::table('password_resets')->where(['email'=> $request->email])->delete();
            return redirect('/password-changed');
            return redirect('/login')->with('message', 'Your password has been changed!');
            }
        }
    }
}

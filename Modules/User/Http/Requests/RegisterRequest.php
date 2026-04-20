<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            //'name' => 'required',
            'email'       => 'required|email|unique:users,email,NULL,id,is_deleted,0',
            'phone_code'  => 'required',
            'phone_number' => 'required|unique:users,phone_number,NULL,id,is_deleted,0',
            'otp_code'    => 'required',
            'device_type' => 'required',
            'device_id'   => 'required',
            'password'    => 'required|min:8',
            //'password' => 'required|string|min:6|regex:/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).{6,}$/',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'        => 'The email address is already registered. Kindly try with another Email.',
            'phone_number.unique' => 'Your phone number entered is already registered.',
            //'password.regex' => 'Password Complexity not met. It should have: Atleast One number.One Special Character. Both upper case and lower-case letters.'
        ];
    }
}

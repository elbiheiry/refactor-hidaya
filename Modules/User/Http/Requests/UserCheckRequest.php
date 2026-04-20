<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone_code'   => 'required',
            'phone_number' => 'required|unique:users,phone_number,NULL,id,is_deleted,0',
            'email'        => 'required|email|unique:users,email,NULL,id,is_deleted,0',
        ];
    }

    public function messages(): array
    {
        return [
            'phone_number.unique' => 'The Phone Number entered is already registered.',
            'email.unique'        => 'The email entered is already registered.',
        ];
    }
}

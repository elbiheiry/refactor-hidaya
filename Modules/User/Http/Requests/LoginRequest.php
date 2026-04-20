<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'       => 'required',
            'password'    => 'required|min:8',
            'device_type' => 'required',
            'device_id'   => 'required',
        ];
    }
}

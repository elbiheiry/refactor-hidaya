<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone_code'   => 'required',
            'phone_number' => 'required',
            'otp_code'     => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'The email field is required.',
        ];
    }
}

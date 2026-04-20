<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePhoneNumberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone_code' => 'required',
            'otp_code' => 'required',
            'phone_number' => 'required|unique:users,phone_number,' . auth()->id(),
        ];
    }
}

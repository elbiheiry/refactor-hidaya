<?php

namespace Modules\Common\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'         => 'required|regex:/^[a-zA-Z0-9 ]+$/u|max:50',
            'phone_number' => 'required|numeric|digits_between:8,11',
            'phone_code'   => 'required',
        ];
    }
}

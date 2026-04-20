<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserSocialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'social_type' => 'required',
            'social_id'   => 'required',
            'device_id'   => 'required',
            'device_type' => 'required',
            //'email' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'social_id.unique' => 'The you are already registered.',
        ];
    }
}

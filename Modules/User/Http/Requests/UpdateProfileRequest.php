<?php

namespace Modules\User\Http\Requests;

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
            'name'            => 'required',
            'phone_code'      => 'required',
            'phone_number'    => 'required|unique:users,phone_number,' . $this->user()->id . ',id,is_deleted,0',
            'profile_picture' => 'nullable|mimes:jpeg,png,jpg,gif,svg',
            //'email' => 'required|email|unique:users,email,' . $this->user()->id,
            'gender'          => 'required',
        ];
    }
}

<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:admins,email',
            'username' => 'nullable|string|unique:admins,username|max:255',
            'password' => 'required|string|min:6|confirmed',
            'roles'    => 'nullable|array',
        ];
    }
}

<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = decrypt($this->route('id'));

        return [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:admins,email,' . $id,
            'username' => 'nullable|string|unique:admins,username,' . $id . '|max:255',
            'password' => 'nullable|string|min:6|confirmed',
            'roles'    => 'nullable|array',
        ];
    }
}

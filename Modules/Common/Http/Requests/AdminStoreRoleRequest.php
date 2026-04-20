<?php

namespace Modules\Common\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminStoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'       => 'required|unique:roles,name|max:50|regex:/^[a-zA-Z ]+$/',
            'permission' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'permission.required' => 'Minimum one permission is required.',
        ];
    }
}

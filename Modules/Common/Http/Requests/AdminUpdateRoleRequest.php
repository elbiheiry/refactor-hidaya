<?php

namespace Modules\Common\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminUpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'       => 'required|max:50|regex:/^[a-zA-Z ]+$/',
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

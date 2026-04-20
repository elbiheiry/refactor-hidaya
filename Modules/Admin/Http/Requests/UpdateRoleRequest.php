<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = decrypt($this->route('id'));

        return [
            'name'        => 'required|max:255|unique:roles,name,' . $id,
            'permissions' => 'nullable|array',
        ];
    }
}

<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = decrypt($this->route('id'));

        return [
            'name'  => 'required|max:255|unique:permissions,name,' . $id,
            'roles' => 'nullable|array',
        ];
    }
}

<?php

namespace Modules\Common\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GroupCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'group_name' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'file', 'mimes:jpeg,jpg,png,gif'],
            'members' => ['nullable', 'string'],
        ];
    }
}

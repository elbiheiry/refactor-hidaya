<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function onCreate()
    {
        return [
            'first_name' => 'required',
            'last_name' => 'required',
            'phone_code' => 'required',
            'mobile_number' => 'required',
            'street_address' => 'required',
            'city' => 'required',
            'state' => 'required',
            'zip_code' => 'required',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg',
            'email' => 'nullable|email|unique:users',
            'role_id' => 'required',
        ];
    }

    protected function onUpdate()
    {
        return [
            'name' => 'required',
            'phone_code' => 'required',
            'phone_number' => 'required',
            'profile_picture' => 'nullable|mimes:jpeg,png,jpg,gif,svg',
            'email' => 'required',
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->method() == 'POST' ? $this->onCreate() : $this->onUpdate();
    }
}

<?php

namespace Modules\User\Http\Requests;

use App\Support\UploadMimeRules;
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
            'profile_picture' => 'nullable|image|mimes:' . UploadMimeRules::mimes('profile_image'),
            'email' => 'nullable|email|unique:users',
        ];
    }

    protected function onUpdate()
    {
        return [
            'name' => 'required',
            'phone_code' => 'required',
            'phone_number' => 'required',
            'profile_picture' => 'nullable|mimes:' . UploadMimeRules::mimes('profile_image'),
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

    public function messages(): array
    {
        return [
            'profile_picture.mimes' => UploadMimeRules::message('profile picture', 'profile_image'),
        ];
    }
}

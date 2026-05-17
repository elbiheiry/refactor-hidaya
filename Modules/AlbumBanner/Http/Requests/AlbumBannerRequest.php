<?php

namespace Modules\AlbumBanner\Http\Requests;

use App\Support\UploadMimeRules;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlbumBannerRequest extends FormRequest
{

    protected function OnCreate()
    {
        return [
            "tenant_id" => ['required', 'numeric'],
            "music_album_id" => [
                'required',
                'numeric',
                Rule::exists('music_album', 'id')->where(function ($query) {
                    return $query->where('tenant_id', (int) $this->input('tenant_id'));
                }),
            ],
            'image' => ['required', 'mimes:' . UploadMimeRules::mimes('image')]
        ];
    }

    public function OnUpdate()
    {
        return [
            "tenant_id" => ['required', 'numeric'],
            "music_album_id" => [
                'required',
                'numeric',
                Rule::exists('music_album', 'id')->where(function ($query) {
                    return $query->where('tenant_id', (int) $this->input('tenant_id'));
                }),
            ],
            'image' => ['mimes:' . UploadMimeRules::mimes('image')]
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->method() == 'POST' ? $this->OnCreate() : $this->OnUpdate();
    }

    public function failedValidation(Validator $validator)
    {
        // dd($validator);
        $error = [];
        foreach ($validator->errors()->getMessages() as $field_name => $messages) {
            if (!isset($firstError))
                $firstError = $messages[0];
            $error[$field_name] = $messages[0];
        }

        session()->flash('alert-error', $error);

        return back()->withErrors($validator->errors())->withInput();
    }

    public function attributes()
    {
        return [
            'tenant_id' => 'Tenant',
            'music_album_id' => 'Music album',
            'image.required' => 'Image'
        ];
    }

    public function messages(): array
    {
        return [
            'image.mimes' => UploadMimeRules::message('image', 'image'),
        ];
    }
}

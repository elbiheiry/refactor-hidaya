<?php

namespace Modules\AlbumBanner\Http\Requests;

use App\Support\UploadMimeRules;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class AlbumBannerRequest extends FormRequest
{

    protected function OnCreate()
    {
        return [
            "music_album_id" => ['required', 'numeric'],
            'image' => ['required', 'mimes:' . UploadMimeRules::mimes('image')]
        ];
    }

    public function OnUpdate()
    {
        return [
            "music_album_id" => ['required', 'numeric'],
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

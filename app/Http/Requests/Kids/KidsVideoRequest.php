<?php

namespace App\Http\Requests\Kids;

use App\Support\UploadMimeRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class KidsVideoRequest extends FormRequest
{
    public array $locales = [];

    public function __construct()
    {
        $this->locales = config('translatable.locales');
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
        $data = [
            "music_album_id" => ['required', Rule::exists('music_album', 'id')->where('for_kids', true)],
            "reciter_id"     => "numeric|nullable",
            'image'          => $this->isMethod('POST') ? 'required|mimes:' . UploadMimeRules::mimes('image') : 'sometimes|nullable|mimes:' . UploadMimeRules::mimes('image'),
            'file'           => $this->isMethod('POST') ? 'required|mimes:' . UploadMimeRules::mimes('audio_video') : 'sometimes|nullable|mimes:' . UploadMimeRules::mimes('audio_video')
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = ['required', 'string', 'max:255'];
        }

        return $data;
    }

    public function attributes()
    {
        $data = [
            "music_album_id" => 'Video Album',
            "reciter_id"     => 'Reciter',
            'image'          => 'Image',
            'file'           => 'Audio file',
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = 'Title (' . Str::upper($locale) . ')';
        }

        return $data;
    }

    public function messages(): array
    {
        return [
            'image.mimes' => UploadMimeRules::message('image', 'image'),
            'file.mimes' => UploadMimeRules::message('audio file', 'audio_video'),
        ];
    }
}

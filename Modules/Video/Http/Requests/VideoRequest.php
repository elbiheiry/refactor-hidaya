<?php

namespace Modules\Video\Http\Requests;

use App\Support\UploadMimeRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class VideoRequest extends FormRequest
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
            "music_album_id" => ['required', 'array', 'min:1'],
            "music_album_id.*" => ['integer', 'distinct', 'exists:music_album,id'],
            "reciter_id" => "required|numeric",
            'image' => $this->method() == 'POST' ? 'required|mimes:' . UploadMimeRules::mimes('image') : 'nullable|mimes:' . UploadMimeRules::mimes('image'),
            'file' => $this->method() == 'POST' ? 'required|mimes:' . UploadMimeRules::mimes('video') : 'nullable|mimes:' . UploadMimeRules::mimes('video'),
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = ['required', 'string', 'max:255'];
        }

        return $data;
    }

    public function attributes()
    {
        $data = [
            "music_album_id" => "Anasheed Album",
            "reciter_id" => "Reciter",
            'image' => 'Image',
            'file' => 'File',
        ];
        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = 'Title (' . Str::upper($locale) . ')';
        }
        return $data;
    }

    public function messages(): array
    {
        return [
            'image.mimes' => UploadMimeRules::message('image', 'image'),
            'file.mimes' => UploadMimeRules::message('file', 'video'),
        ];
    }
}

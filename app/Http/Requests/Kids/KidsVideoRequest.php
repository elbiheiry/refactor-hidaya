<?php

namespace App\Http\Requests\Kids;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class KidsVideoRequest extends FormRequest
{
    public array $locales = [];

    public function __construct()
    {
        $this->locales = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'];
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
            'image'          => $this->isMethod('POST') ? 'required|mimes:jpeg,png,jpg' : 'sometimes|nullable|mimes:jpeg,png,jpg',
            'file'           => $this->isMethod('POST') ? 'required|mimes:MP3,mp3,WAV,wav,mov,mp4' : 'sometimes|nullable|mimes:MP3,mp3,WAV,wav,mov,mp4'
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
}

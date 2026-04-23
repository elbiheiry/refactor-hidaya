<?php

namespace Modules\Video\Http\Requests;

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
            "music_album_id" => "required|numeric",
            "reciter_id" => "required|numeric",
            'image' => $this->method() == 'POST' ? 'required|mimes:jpeg,png,jpg' : 'nullable|mimes:jpeg,png,jpg',
            'file' => $this->method() == 'POST' ? 'required|mimes:mp4,MP4,mov,MOV' : 'nullable|mimes:mp4,MP4,mov,MOV',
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
}

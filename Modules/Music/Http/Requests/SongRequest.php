<?php

namespace Modules\Music\Http\Requests;

use Modules\Music\Entities\MusicAlbum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class SongRequest extends FormRequest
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

    protected function OnCreate()
    {
        $for_kids = MusicAlbum::find($this->music_album_id)?->for_kids;

        $data = [
            "music_album_id" => "required|numeric",
            "reciter_id"     => "numeric|nullable",
            'image'          => 'required|mimes:jpeg,png,jpg',
            'file'           => $for_kids ? 'required|mimes:MP3,mp3,WAV,wav,mov,mp4' : 'required|mimes:mimes:MP3,mp3,WAV,wav,mov,mp4',
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = ['required', 'string', 'max:255'];
        }

        return $data;
    }

    protected function OnUpdate()
    {
        $for_kids = MusicAlbum::find($this->music_album_id)?->for_kids;

        $data = [
            "music_album_id" => "required|numeric",
            "reciter_id"     => "numeric|nullable",
            'image'          => 'required|mimes:jpeg,png,jpg',
            'file'           => $for_kids ? 'nullable|mimes:MP3,mp3,WAV,wav,mov,mp4' : 'nullable|mimes:mimes:MP3,mp3,WAV,wav,mov,mp4',
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = ['required', 'string', 'max:255'];
        }

        return $data;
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

    public function attributes()
    {
        $data = [
            "music_album_id" => 'Anasheed album',
            "reciter_id"     => "Reciter",
            'image'          => 'Image',
            'file'           => 'File',
        ];
        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = 'Title (' . Str::upper($locale) . ')';
        }
        return $data;
    }
}

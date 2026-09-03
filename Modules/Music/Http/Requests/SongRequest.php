<?php

namespace Modules\Music\Http\Requests;

use App\Support\UploadMimeRules;
use Modules\Music\Entities\MusicAlbum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class SongRequest extends FormRequest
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

    protected function OnCreate()
    {
        $albumIds = collect($this->input('music_album_id', []))->filter()->map(fn($id) => (int) $id);
        $for_kids = MusicAlbum::withoutGlobalScopes()->whereIn('id', $albumIds)->where('for_kids', true)->exists();

        $data = [
            "music_album_id" => ['required', 'array', 'min:1'],
            "music_album_id.*" => ['integer', 'distinct', 'exists:music_album,id'],
            "reciter_id"     => "numeric|nullable",
            'image'          => 'required|mimes:' . UploadMimeRules::mimes('image'),
            'file'           => $for_kids
                ? 'required|mimes:' . UploadMimeRules::mimes('audio_video')
                : 'required|mimes:' . UploadMimeRules::mimes('audio_video'),
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = ['required', 'string', 'max:255'];
        }

        return $data;
    }

    protected function OnUpdate()
    {
        $for_kids = MusicAlbum::withoutGlobalScopes()->find($this->music_album_id)?->for_kids;

        $data = [
            "music_album_id" => "required|numeric",
            "reciter_id"     => "numeric|nullable",
            'image'          => 'nullable|mimes:' . UploadMimeRules::mimes('image'),
            'file'           => $for_kids
                ? 'nullable|mimes:' . UploadMimeRules::mimes('audio_video')
                : 'nullable|mimes:' . UploadMimeRules::mimes('audio_video'),
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = ['required', 'string', 'max:255'];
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

    public function messages(): array
    {
        return [
            'image.mimes' => UploadMimeRules::message('image', 'image'),
            'file.mimes' => UploadMimeRules::message('file', 'audio_video'),
        ];
    }
}

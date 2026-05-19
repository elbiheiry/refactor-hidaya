<?php

namespace Modules\Reciter\Http\Requests;

use App\Support\UploadMimeRules;
use Modules\Quran\Entities\Chapter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ReciterChapterRequest extends FormRequest
{
    public array $locales = [];

    public function __construct()
    {
        $this->locales = (array) config('translatable.locales', []);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function onCreate()
    {
        $audioMimeGroup = $this->resolveAudioMimeGroup();

        $data = [
            "chapter_id" => "required|numeric",
            "reciter_id" => "required|numeric",
            'file' => 'required|mimes:' . UploadMimeRules::mimes($audioMimeGroup)
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_lyrics'] = ['required', 'extensions:' . UploadMimeRules::mimes('lyrics')];
        }

        return $data;
    }

    protected function onUpdate()
    {
        $audioMimeGroup = $this->resolveAudioMimeGroup();

        $data = [
            "chapter_id" => "required|numeric",
            "reciter_id" => "required|numeric",
            'file' => 'nullable|mimes:' . UploadMimeRules::mimes($audioMimeGroup)
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_lyrics'] = ['nullable', 'extensions:' . UploadMimeRules::mimes('lyrics')];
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

    public function attributes(): array
    {
        $data = [
            "chapter_id" => 'Chapter',
            "reciter_id" => 'Reciter',
            "file" => 'Audio file',
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_lyrics'] = 'Lyrics (' . Str::upper($locale) . ')';
        }

        return $data;
    }

    public function messages(): array
    {
        $audioMimeGroup = $this->resolveAudioMimeGroup();

        $messages = [
            'file.mimes' => UploadMimeRules::message('audio file', $audioMimeGroup),
        ];

        foreach ($this->locales as $locale) {
            $messages[$locale . '_lyrics.extensions'] = UploadMimeRules::message('lyrics (' . Str::upper($locale) . ')', 'lyrics');
        }

        return $messages;
    }

    protected function resolveAudioMimeGroup(): string
    {
        if (! $this->filled('chapter_id')) {
            return 'audio';
        }

        $isKidsChapter = Chapter::where('id', $this->chapter_id)
            ->where('for_kids', 1)
            ->exists();

        return $isKidsChapter ? 'audio_video' : 'audio';
    }
}

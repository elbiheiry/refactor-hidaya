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
        $this->locales = config('translatable.locales');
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
        $for_kids = 0;
        if (isset($this->chapter_id)  && $this->chapter_id != "") {
            $for_kids = Chapter::where('id', $this->chapter_id)->where('for_kids', 1)->count();
        }
        $data = [
            "chapter_id" => "required|numeric",
            "reciter_id" => "required|numeric",
            'file' => $for_kids == 0
                ? 'required|mimes:' . UploadMimeRules::mimes('audio')
                : 'required|mimes:' . UploadMimeRules::mimes('audio_video')
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_lyrics'] = ['required'];
        }

        return $data;
    }

    protected function onUpdate()
    {
        $for_kids = 0;
        if (isset($this->chapter_id)  && $this->chapter_id != "") {
            $for_kids = Chapter::where('id', $this->chapter_id)->where('for_kids', 1)->count();
        }

        $data = [
            "chapter_id" => "required|numeric",
            "reciter_id" => "required|numeric",
            'file' => $for_kids == 0
                ? 'nullable|mimes:' . UploadMimeRules::mimes('audio')
                : 'nullable|mimes:' . UploadMimeRules::mimes('audio_video')
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_lyrics'] = ['nullable'];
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
        return [
            'file.mimes' => UploadMimeRules::message('audio file', 'audio_video'),
        ];
    }
}

<?php

namespace Modules\Reciter\Http\Requests;

use App\Support\UploadMimeRules;
use Modules\Quran\Entities\Chapter;
use Illuminate\Foundation\Http\FormRequest;

class ReciterVerseRequest extends FormRequest
{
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
            "verse_id" => "required|numeric",
            "reciter_id" => "required|numeric",
            'file' => $for_kids == 0
                ? 'required|mimes:' . UploadMimeRules::mimes('audio')
                : 'required|mimes:' . UploadMimeRules::mimes('audio_video'),
            'ar_lyrics' => 'required|extensions:' . UploadMimeRules::mimes('lyrics')
        ];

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
            "verse_id" => "required|numeric",
            "reciter_id" => "required|numeric",
            'file' => $for_kids == 0
                ? 'nullable|mimes:' . UploadMimeRules::mimes('audio')
                : 'nullable|mimes:' . UploadMimeRules::mimes('audio_video'),
            'en_lyrics' => 'nullable|extensions:' . UploadMimeRules::mimes('lyrics'),
            'ar_lyrics' => 'nullable|extensions:' . UploadMimeRules::mimes('lyrics'),
            'fr_lyrics' => 'nullable|extensions:' . UploadMimeRules::mimes('lyrics'),
            'ur_lyrics' => 'nullable|extensions:' . UploadMimeRules::mimes('lyrics'),
            'hi_lyrics' => 'nullable|extensions:' . UploadMimeRules::mimes('lyrics'),
            'id_lyrics' => 'nullable|extensions:' . UploadMimeRules::mimes('lyrics'),
            'ms_lyrics' => 'nullable|extensions:' . UploadMimeRules::mimes('lyrics'),
            'tr_lyrics' => 'nullable|extensions:' . UploadMimeRules::mimes('lyrics')
        ];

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
        return [
            "chapter_id" => 'Chapter',
            "verse_id" => 'Verse',
            "reciter_id" => 'Reciter',
            'file' => 'File',
            'ar_lyrics' => 'Arabic Lyrics',
            'en_lyrics' => 'English Lyrics',
            'fr_lyrics' => 'French Lyrics',
            'ur_lyrics' => 'Urdu Lyrics',
            'hi_lyrics' => 'Hindi Lyrics',
            'id_lyrics' => 'Indonesian Lyrics',
            'ms_lyrics' => 'Malay Lyrics',
            'tr_lyrics' => 'Turkish Lyrics'
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => UploadMimeRules::message('file', 'audio_video'),
            'ar_lyrics.extensions' => UploadMimeRules::message('arabic lyrics', 'lyrics'),
            'en_lyrics.extensions' => UploadMimeRules::message('english lyrics', 'lyrics'),
            'fr_lyrics.extensions' => UploadMimeRules::message('french lyrics', 'lyrics'),
            'ur_lyrics.extensions' => UploadMimeRules::message('urdu lyrics', 'lyrics'),
            'hi_lyrics.extensions' => UploadMimeRules::message('hindi lyrics', 'lyrics'),
            'id_lyrics.extensions' => UploadMimeRules::message('indonesian lyrics', 'lyrics'),
            'ms_lyrics.extensions' => UploadMimeRules::message('malay lyrics', 'lyrics'),
            'tr_lyrics.extensions' => UploadMimeRules::message('turkish lyrics', 'lyrics'),
        ];
    }
}

<?php

namespace Modules\Quran\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class VerseRequest extends FormRequest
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
            "chapter_id" => "required|numeric",
            "keyword" => "required"
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = ['required', 'string'];
        }

        return $data;
    }

    public function attributes()
    {
        $data = [
            'chapter_id' => 'Chapter',
            "keyword" => "Keyword"
        ];
        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = 'Title (' . Str::upper($locale) . ')';
        }
        return $data;
    }
}

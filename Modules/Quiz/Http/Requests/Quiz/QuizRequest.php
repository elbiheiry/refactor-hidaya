<?php

namespace Modules\Quiz\Http\Requests\Quiz;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class QuizRequest extends FormRequest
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
            "duration" => "required",
            "type" => "required",
            'image' => $this->isMethod('POST') ? 'required|mimes:jpeg,png,jpg' : 'nullable|mimes:jpeg,png,jpg',
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = ['required'];
        }

        return $data;
    }

    public function attributes(): array
    {
        $data = [
            "duration" => "Duration",
            "type" => "Type",
            'image' => 'Image'
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = 'Title (' . Str::upper($locale) . ')';
        }

        return $data;
    }
}

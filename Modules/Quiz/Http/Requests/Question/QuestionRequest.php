<?php

namespace Modules\Quiz\Http\Requests\Question;

use App\Support\UploadMimeRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class QuestionRequest extends FormRequest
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
            "quiz_id" => "required",
            "type" => "required",
            'file'  => 'required_if:type,AUDIO|mimes:' . UploadMimeRules::mimes('audio'),
            "answer" => "required",
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_question'] = ['required'];
            $data[$locale . '_option1'] = ['required'];
            $data[$locale . '_option2'] = ['required'];
            $data[$locale . '_option3'] = ['required'];
            $data[$locale . '_option4'] = ['required'];
        }

        return $data;
    }

    public function attributes(): array
    {
        $data = [
            "quiz_id" => "Quiz",
            "type" => "Type",
            'file'  => 'Audio file',
            "answer" => "Answer"
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_question'] = 'Question (' . Str::upper($locale) . ')';
            $data[$locale . '_option1'] = 'Option 1 (' . Str::upper($locale) . ')';
            $data[$locale . '_option2'] = 'Option 2 (' . Str::upper($locale) . ')';
            $data[$locale . '_option3'] = 'Option 3 (' . Str::upper($locale) . ')';
            $data[$locale . '_option4'] = 'Option 4 (' . Str::upper($locale) . ')';
        }

        return $data;
    }

    public function messages(): array
    {
        return [
            'file.mimes' => UploadMimeRules::message('audio file', 'audio'),
        ];
    }
}

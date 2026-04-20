<?php

namespace Modules\Quran\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveVerseAccuracyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'chapter_id' => 'required|integer',
            'verse_id' => 'required|integer',
            'accuracy' => 'required|numeric|between:0,100',
            'description' => 'required|string',
        ];
    }
}

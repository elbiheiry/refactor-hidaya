<?php

namespace Modules\Quran\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetReciterChapterRequest extends FormRequest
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
            'reciter_id' => 'required|integer',
            'verse_id' => 'nullable|integer',
        ];
    }
}

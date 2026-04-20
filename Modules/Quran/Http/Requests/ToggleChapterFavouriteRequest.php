<?php

namespace Modules\Quran\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ToggleChapterFavouriteRequest extends FormRequest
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
            'status' => 'required|integer|in:0,1',
            'reciter_id' => 'required|integer',
            'chapter_id' => 'required|integer',
            'verse_number' => 'required|integer',
        ];
    }
}

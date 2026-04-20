<?php

namespace Modules\Common\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookmarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reciter_id'   => 'required',
            'chapter_id'   => 'required',
            'verse_number' => 'required',
        ];
    }
}

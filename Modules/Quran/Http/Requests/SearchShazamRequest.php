<?php

namespace Modules\Quran\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchShazamRequest extends FormRequest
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
            'keyword' => 'required|string|min:1',
        ];
    }
}

<?php

namespace Modules\Quran\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetChaptersRequest extends FormRequest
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
            'for_kids' => 'nullable|integer|in:0,1',
            'reciter_id' => 'nullable|integer',
            'is_quran_streaming' => 'nullable|boolean',
        ];
    }
}

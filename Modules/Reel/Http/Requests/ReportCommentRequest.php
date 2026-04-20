<?php

namespace Modules\Reel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reel_id'         => 'required',
            'reel_comment_id' => 'required',
            'message'         => 'nullable|string',
        ];
    }
}

<?php

namespace Modules\Reel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReelLikeDislikeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reel_id' => 'required',
            'type'    => 'required|in:LIKE,DISLIKE',
            'status'  => 'required|in:0,1',
        ];
    }
}

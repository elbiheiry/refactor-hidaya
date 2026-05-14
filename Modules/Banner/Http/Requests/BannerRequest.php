<?php

namespace Modules\Banner\Http\Requests;

use App\Support\UploadMimeRules;
use Modules\Common\Entities\MobileScreen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BannerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function OnCreate()
    {
        return [
            'image' => ['required', 'file', 'mimes:' . UploadMimeRules::mimes('image')],
            'mobile_screen_id' => ['sometimes', 'nullable', Rule::exists(MobileScreen::class, 'id')]
        ];
    }

    protected function OnUpdate()
    {
        return [
            'image' => ['nullable', 'file', 'mimes:' . UploadMimeRules::mimes('image')],
            'mobile_screen_id' => ['sometimes', 'nullable', Rule::exists(MobileScreen::class, 'id')]
        ];
    }

    public function messages(): array
    {
        return [
            'image.mimes' => UploadMimeRules::message('image', 'image'),
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->method() == 'POST' ? $this->OnCreate() : $this->OnUpdate();
    }

    public function attributes()
    {
        return [
            'image' => 'Image',
            'mobile_screen_id' => 'Mobile screen'
        ];
    }
}

<?php

namespace Modules\Athkar\Http\Requests;

use App\Support\UploadMimeRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class AthkarCategoryRequest extends FormRequest
{

    public array $locales = [];

    public function __construct()
    {
        $this->locales = config('translatable.locales');
    }

    protected function OnCreate()
    {
        $data = [];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = ['required', 'string', 'max:255'];
        }
        $data['for_kids'] = ['nullable'];
        $data['image'] = ['required', 'mimes:' . UploadMimeRules::mimes('image')];

        return $data;
    }

    public function OnUpdate()
    {
        $data = [];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = ['required', 'string', 'max:255'];
        }
        $data['for_kids'] = ['nullable'];
        $data['image'] = ['nullable', 'mimes:' . UploadMimeRules::mimes('image')];

        return $data;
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
        return $this->method() == 'POST' ? $this->OnCreate() : $this->OnUpdate();
    }

    public function attributes()
    {
        $data = [];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = 'Title (' . Str::upper($locale) . ')';
        }

        $data['image'] = 'Category image';

        return $data;
    }

    public function messages(): array
    {
        return [
            'image.mimes' => UploadMimeRules::message('category image', 'image'),
        ];
    }
}

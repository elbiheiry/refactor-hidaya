<?php

namespace App\Http\Requests\Athkar;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class AthkarCategoryRequest extends FormRequest
{

    public array $locales = [];

    public function __construct()
    {
        $this->locales = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'];
    }

    protected function OnCreate()
    {
        $data = [];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = ['required', 'string', 'max:255'];
        }
        $data['for_kids'] = ['nullable'];

        $data['image'] = ['required', 'mimes:jpeg,png,jpg'];

        return $data;
    }

    public function OnUpdate()
    {
        $data = [];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = ['required', 'string', 'max:255'];
        }
        $data['for_kids'] = ['nullable'];
        $data['image'] = ['nullable', 'mimes:jpeg,png,jpg'];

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
}

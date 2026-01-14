<?php

namespace Modules\Reciter\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ReciterRequest extends FormRequest
{

    public array $locales = [];

    public function __construct()
    {
        $this->locales = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'];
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
        $data = [
            'image' => $this->method() == 'POST' ? 'required|mimes:jpeg,png,jpg' : 'nullable|mimes:jpeg,png,jpg'
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = ['required', 'string', 'max:255'];
            $data[$locale . '_description'] = ['required'];
        }

        return $data;
    }

    public function attributes(): array
    {
        $data = [
            'image' => 'Image'
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = 'Title (' . Str::upper($locale) . ')';
            $data[$locale . '_description'] = 'Description (' . Str::upper($locale) . ')';
        }

        return $data;
    }
}

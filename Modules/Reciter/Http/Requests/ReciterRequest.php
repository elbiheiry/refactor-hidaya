<?php

namespace Modules\Reciter\Http\Requests;

use App\Support\UploadMimeRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ReciterRequest extends FormRequest
{

    public array $locales = [];

    public function __construct()
    {
        $this->locales = config('translatable.locales');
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
            'image' => $this->method() == 'POST' ? 'required|mimes:' . UploadMimeRules::mimes('image') : 'nullable|mimes:' . UploadMimeRules::mimes('image')
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = ['required', 'string', 'max:255'];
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
            $data[$locale . '.title'] = 'Title (' . Str::upper($locale) . ')';
            $data[$locale . '_description'] = 'Description (' . Str::upper($locale) . ')';
        }

        return $data;
    }

    public function messages(): array
    {
        return [
            'image.mimes' => UploadMimeRules::message('image', 'image'),
        ];
    }
}

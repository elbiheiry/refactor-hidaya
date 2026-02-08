<?php

namespace Modules\Dua\Http\Requests;

use Modules\Dua\Entities\DuaCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class DuaSubCategoryRequest extends FormRequest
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

    protected function OnCreate()
    {
        $for_kids = DuaCategory::find($this->dua_category_id)?->for_kids;
        $data = [
            'dua_category_id' => 'required',
            'audio' => $for_kids ? 'sometimes|nullable|mimes:mp3,wav,mov,mp4' : 'sometimes|nullable|mimes:mp3,wav',
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = ['required', 'string', 'max:255'];
        }

        foreach ($this->locales as $locale) {
            $data[$locale . '.description'] = ['required'];
        }

        return $data;
    }

    protected function OnUpdate()
    {
        $for_kids = DuaCategory::find($this->dua_category_id)?->for_kids;
        $data = [
            'dua_category_id' => 'required',
            'audio' => $for_kids ? 'nullable|mimes:mp3,wav,mov,mp4' : 'nullable|mimes:mp3,wav'
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = ['required', 'string', 'max:255'];
        }

        foreach ($this->locales as $locale) {
            $data[$locale . '.description'] = ['required'];
        }

        return $data;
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
        $data = [
            'dua_category_id' => 'dua category',
            'audio' => 'Audio file'
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = 'Title (' . Str::upper($locale) . ')';
            $data[$locale . '.description'] = 'Description (' . Str::upper($locale) . ')';
        }

        return $data;
    }
}

<?php

namespace App\Http\Requests\PlayList;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class PlayListRequest extends FormRequest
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
        // dd($this->get('data'));
        $data = [
            "time_slot_id" => "required",
            "data" => ['required', 'array', 'min:1'],
            "data.*.module" => "required",
            "data.*.reciter_id" => "required",
            "data.*.item_id" => "required",
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = ['required', 'string', 'max:255'];
        }

        return $data;
    }

    public function messages()
    {
        $messages = [];
        if ($this->has('data')) {
            foreach ($this->get('data') as $key => $value) {
                $messages['data.' . $key . '.module.required'] = 'Module is required for row no. ' . $key + 1;
                $messages['data.' . $key . '.reciter_id.required'] = 'Reciter is required for row no. ' . $key + 1;
                $messages['data.' . $key . '.item_id.required'] = 'Item is required for row no. ' . $key + 1;
            }
        }
        return $messages;
    }

    public function attributes()
    {
        $data = [
            "time_slot_id" => 'Time slot',
            "data" => 'Items'
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = 'Title (' . Str::upper($locale) . ')';
        }

        return $data;
    }
}

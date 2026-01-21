<?php

namespace Modules\Subscription\Http\Requests\Plan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class PlanRequest extends FormRequest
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
            "gcc_amount" => "nullable|numeric",
            "egypt_amount" => "nullable|numeric",
            "other_amount" => "nullable|numeric",
            "discount" => "nullable|numeric",
            "validity" => "nullable|integer"
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = ['required', 'string', 'max:255'];
            $data[$locale . '_description'] = ['required'];
        }

        return $data;
    }

    public function attributes()
    {
        $data = [
            "gcc_amount" => "GCC Amount",
            "egypt_amount" => "Egypt Amount",
            "other_amount" => "Other Amount",
            "discount" => "Discount",
            "validity" => "Validity"
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = 'Title (' . Str::upper($locale) . ')';
            $data[$locale . '_description'] = 'Description (' . Str::upper($locale) . ')';
        }

        return $data;
    }
}

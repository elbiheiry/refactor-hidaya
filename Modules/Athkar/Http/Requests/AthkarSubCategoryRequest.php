<?php

namespace Modules\Athkar\Http\Requests;

use App\Support\UploadMimeRules;
use Modules\Athkar\Entities\AthkarCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class AthkarSubCategoryRequest extends FormRequest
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
        $categoryIds = collect($this->input('athkar_category_id', []))->filter()->map(fn($id) => (int) $id);
        $for_kids = AthkarCategory::withoutGlobalScopes()
            ->whereIn('id', $categoryIds)
            ->where('for_kids', true)
            ->exists();
        $data = [
            'athkar_category_id' => ['required', 'array', 'min:1'],
            'athkar_category_id.*' => ['integer', 'distinct', 'exists:athkar_categories,id'],
            'audio' => $for_kids
                ? 'sometimes|nullable|mimes:' . UploadMimeRules::mimes('audio_video')
                : 'sometimes|nullable|mimes:' . UploadMimeRules::mimes('audio'),
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = ['required', 'string', 'max:255'];
            $data[$locale . '.description'] = ['required'];
        }

        return $data;
    }

    protected function OnUpdate()
    {
        $for_kids = AthkarCategory::withoutGlobalScopes()->find($this->athkar_category_id)?->for_kids;
        $data = [
            'tenant_id' => 'required|exists:tenants,id',
            'athkar_category_id' => 'required',
            'audio' => $for_kids
                ? 'nullable|mimes:' . UploadMimeRules::mimes('audio_video')
                : 'nullable|mimes:' . UploadMimeRules::mimes('audio')
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '.title'] = ['required', 'string', 'max:255'];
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
            'tenant_id' => 'Tenant',
            'athkar_category_id' => 'Athkar category',
            'audio' => 'Audio file'
        ];

        foreach ($this->locales as $locale) {
            $data[$locale . '_title'] = 'Title (' . Str::upper($locale) . ')';
            $data[$locale . '_description'] = 'Description (' . Str::upper($locale) . ')';
        }

        return $data;
    }

    public function messages(): array
    {
        return [
            'audio.mimes' => UploadMimeRules::message('audio file', 'audio_video'),
        ];
    }
}

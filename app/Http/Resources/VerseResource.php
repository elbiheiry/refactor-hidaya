<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;

class VerseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Use the locale already resolved by the controller constructor
        // (safe against missing/differently-cased lang header)
        $locale      = App::getLocale();
        $verseTitle  = $this->translations->firstWhere('locale', $locale)?->title
            ?? $this->translations->firstWhere('locale', 'ar')?->title
            ?? '';

        return [
            'id' => (int) $this->id,
            'en_title' => (string) ($this->translations->firstWhere('locale', 'en')?->title ?? ''),
            'ar_title' => (string) ($this->translations->firstWhere('locale', 'ar')?->title ?? ''),
            'fr_title' => (string) ($this->translations->firstWhere('locale', 'fr')?->title ?? ''),
            'ur_title' => (string) ($this->translations->firstWhere('locale', 'ur')?->title ?? ''),
            'hi_title' => (string) ($this->translations->firstWhere('locale', 'hi')?->title ?? ''),
            'id_title' => (string) ($this->translations->firstWhere('locale', 'id')?->title ?? ''),
            'ms_title' => (string) ($this->translations->firstWhere('locale', 'ms')?->title ?? ''),
            'tr_title' => (string) ($this->translations->firstWhere('locale', 'tr')?->title ?? ''),
            'verse_title' => (string) $verseTitle,
            'verse_number' => (int) $this->verse_number,
            'chapter_id' => (int) $this->chapter_id,
            'status' => (int) $this->status,
            'created_at' => (string) $this->created_at,
            'updated_at' => (string) $this->updated_at,
            'description' => (string) $this->description,
            'keyword' => (string) $this->keyword
        ];
    }
}

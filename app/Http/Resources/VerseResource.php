<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VerseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'en_title' => (string) $this->en_title,
            'ar_title' => (string) $this->ar_title,
            'fr_title' => (string) $this->fr_title,
            'ur_title' => (string) $this->ur_title,
            'hi_title' => (string) $this->hi_title,
            'id_title' => (string) $this->id_title,
            'ms_title' => (string) $this->ms_title,
            'tr_title' => (string) $this->tr_title,
            'verse_title' => (string) $this->{getallheaders()['lang'] . '_title'},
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

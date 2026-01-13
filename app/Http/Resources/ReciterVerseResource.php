<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReciterVerseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" => (int) $this->id,
            "verse_id" => (int) $this->verse_id,
            "title" => (string) $this->title,
            "ar_title" => (string) $this->ar_title,
            "reciter_id" => (int) $this->reciter_id,
            "chapter_id" => (int) $this->chapter_id,
            "file" => (string) $this->file,
            "type" => (string) $this->type,
            "lyrics" => (string) $this->lyrics,
            "file_duration" => (int) $this->file_duration,
            "wav_file" => (string) $this->wav_file,
            // "is_favourite" => (bool) $this->is_favourite,
        ];
    }
}

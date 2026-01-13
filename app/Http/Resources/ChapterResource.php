<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChapterResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => (int) $this->id,
            'title' => (string) $this->title,
            'image' => (string) $this->image,
            // 'verse_count' => (int) $this->verse_count,
            // 'verses' => VerseResource::collection($this->verses)->response()->getData(true)
        ];
    }
}

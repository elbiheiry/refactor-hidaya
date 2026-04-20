<?php

namespace Modules\Quran\Repositories;

use Modules\Quran\Entities\{Chapter, Verse};
use Modules\Quran\Interfaces\QuranInterface;

class QuranRepository implements QuranInterface
{
    public function getChaptersPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Chapter())->getModel($limit, $start, $search, $column, $order);
    }

    public function findChapterById(int $id)
    {
        return Chapter::findOrFail($id);
    }

    public function createChapter(array $data): void
    {
        Chapter::create($data);
    }

    public function updateChapter(int $id, array $data): void
    {
        $chapter = Chapter::findOrFail($id);
        foreach ($data as $key => $value) {
            $chapter->{$key} = $value;
        }
        $chapter->save();
    }

    public function updateChapterStatus(int $id, int $status): void
    {
        $chapter = Chapter::findOrFail($id);
        $chapter->status = $status;
        $chapter->save();
    }

    public function deleteChapter(int $id): void
    {
        Chapter::findOrFail($id)->delete();
    }

    public function getVersesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Verse())->getModel($limit, $start, $search, $column, $order);
    }

    public function findVerseById(int $id)
    {
        return Verse::findOrFail($id);
    }

    public function createVerse(array $data): void
    {
        Verse::create($data);
    }

    public function updateVerse(int $id, array $data): void
    {
        $verse = Verse::findOrFail($id);
        foreach ($data as $key => $value) {
            $verse->{$key} = $value;
        }
        $verse->save();
    }

    public function deleteVerse(int $id): void
    {
        Verse::findOrFail($id)->delete();
    }

    public function getApiChapters(int $userId)
    {
        return Chapter::where('status', 1)->orderBy('chapter_number', 'asc')->get();
    }

    public function getApiVerses(int $chapterId, int $userId)
    {
        return Verse::where('chapter_id', $chapterId)->orderBy('verse_number', 'asc')->get();
    }

    public function getReciterChapter(int $reciterId, int $chapterId, int $userId)
    {
        return \Modules\Reciter\Entities\ReciterChapter::where('reciter_id', $reciterId)
            ->where('chapter_id', $chapterId)
            ->first();
    }

    public function getVersesCopy(int $reciterId, int $chapterId, int $userId)
    {
        return $this->getReciterChapter($reciterId, $chapterId, $userId);
    }

    public function toggleVerseFavourite(int $verseId, int $chapterId, int $userId): array
    {
        return [];
    }

    public function toggleChapterFavourite(int $chapterId, int $userId): array
    {
        return [];
    }
}

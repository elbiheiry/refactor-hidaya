<?php

namespace Modules\Quran\Interfaces;

interface QuranInterface
{
    // Chapters
    public function getChaptersPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findChapterById(int $id);
    public function createChapter(array $data): void;
    public function updateChapter(int $id, array $data): void;
    public function updateChapterStatus(int $id, int $status): void;
    public function deleteChapter(int $id): void;

    // Verses
    public function getVersesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findVerseById(int $id);
    public function createVerse(array $data): void;
    public function updateVerse(int $id, array $data): void;
    public function deleteVerse(int $id): void;

    // API
    public function getApiChapters(int $userId);
    public function getApiVerses(int $chapterId, int $userId);
    public function getReciterChapter(int $reciterId, int $chapterId, int $userId);
    public function getVersesCopy(int $reciterId, int $chapterId, int $userId);
    public function toggleVerseFavourite(int $verseId, int $chapterId, int $userId): array;
    public function toggleChapterFavourite(int $chapterId, int $userId): array;
}

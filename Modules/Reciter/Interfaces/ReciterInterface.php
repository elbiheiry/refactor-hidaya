<?php

namespace Modules\Reciter\Interfaces;

interface ReciterInterface
{
    // Reciters
    public function getRecitersPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findReciterById(int $id);
    public function createReciter(array $data): void;
    public function updateReciter(int $id, array $data): void;
    public function updateReciterStatus(int $id, int $status): void;
    public function deleteReciter(int $id): void;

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
    public function updateVerseStatus(int $id, int $status): void;
    public function deleteVerse(int $id): void;
}

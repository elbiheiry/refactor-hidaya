<?php

namespace Modules\Quran\Services;

use Modules\Quran\Interfaces\QuranInterface;

class QuranService
{
    public function __construct(private QuranInterface $repository) {}

    // Chapters
    public function getChaptersPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return $this->repository->getChaptersPaginated($limit, $start, $search, $column, $order);
    }

    public function findChapterById(int $id)
    {
        return $this->repository->findChapterById($id);
    }

    public function createChapter(array $data): void
    {
        $this->repository->createChapter($data);
    }

    public function updateChapter(int $id, array $data): void
    {
        $this->repository->updateChapter($id, $data);
    }

    public function updateChapterStatus(int $id, int $status): void
    {
        $this->repository->updateChapterStatus($id, $status);
    }

    public function deleteChapter(int $id): void
    {
        $this->repository->deleteChapter($id);
    }

    // Verses
    public function getVersesPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return $this->repository->getVersesPaginated($limit, $start, $search, $column, $order);
    }

    public function findVerseById(int $id)
    {
        return $this->repository->findVerseById($id);
    }

    public function createVerse(array $data): void
    {
        $this->repository->createVerse($data);
    }

    public function updateVerse(int $id, array $data): void
    {
        $this->repository->updateVerse($id, $data);
    }

    public function deleteVerse(int $id): void
    {
        $this->repository->deleteVerse($id);
    }

    // API
    public function getReciterChapter(int $chapterId, int $reciterId, int $userId)
    {
        return $this->repository->getReciterChapter($chapterId, $reciterId, $userId);
    }

    public function toggleFavourites(int $chapterId, int $userId): array
    {
        return $this->repository->toggleFavourites($chapterId, $userId);
    }
}

<?php

namespace Modules\Reciter\Services;

use Modules\Reciter\Interfaces\ReciterInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ReciterService
{
    public function __construct(private ReciterInterface $repository) {}

    // Reciters
    public function getRecitersPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getRecitersPaginated($limit, $start, $search, $column, $order);
    }

    public function findReciterById(int $id)
    {
        return $this->repository->findReciterById($id);
    }

    public function createReciter(array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('reciters', $image);
        }
        $this->repository->createReciter($data);
    }

    public function updateReciter(int $id, array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('reciters', $image);
        }
        $this->repository->updateReciter($id, $data);
    }

    public function updateReciterStatus(int $id, int $status): void
    {
        $this->repository->updateReciterStatus($id, $status);
    }

    public function deleteReciter(int $id): void
    {
        $this->repository->deleteReciter($id);
    }

    // Chapters
    public function getChaptersPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getChaptersPaginated($limit, $start, $search, $column, $order);
    }

    public function findChapterById(int $id)
    {
        return $this->repository->findChapterById($id);
    }

    public function createChapter(array $data, ?UploadedFile $audio): void
    {
        if ($audio) {
            $data['audio'] = Storage::put('reciters/chapters', $audio);
        }
        $this->repository->createChapter($data);
    }

    public function updateChapter(int $id, array $data, ?UploadedFile $audio): void
    {
        if ($audio) {
            $data['audio'] = Storage::put('reciters/chapters', $audio);
        }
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
    public function getVersesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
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

    public function updateVerseStatus(int $id, int $status): void
    {
        $this->repository->updateVerseStatus($id, $status);
    }

    public function deleteVerse(int $id): void
    {
        $this->repository->deleteVerse($id);
    }
}

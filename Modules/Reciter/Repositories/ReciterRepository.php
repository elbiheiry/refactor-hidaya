<?php

namespace Modules\Reciter\Repositories;

use Modules\Reciter\Entities\{Reciter, ReciterChapter, ReciterVerse};
use Modules\Reciter\Interfaces\ReciterInterface;

class ReciterRepository implements ReciterInterface
{
    public function getRecitersPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Reciter())->getModel($limit, $start, $search, $column, $order);
    }

    public function findReciterById(int $id)
    {
        return Reciter::findOrFail($id);
    }

    public function createReciter(array $data): void
    {
        Reciter::create($data);
    }

    public function updateReciter(int $id, array $data): void
    {
        $reciter = Reciter::findOrFail($id);
        foreach ($data as $key => $value) {
            $reciter->{$key} = $value;
        }
        $reciter->save();
    }

    public function updateReciterStatus(int $id, int $status): void
    {
        $reciter = Reciter::findOrFail($id);
        $reciter->status = $status;
        $reciter->save();
    }

    public function deleteReciter(int $id): void
    {
        Reciter::findOrFail($id)->delete();
    }

    public function getChaptersPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new ReciterChapter())->getModel($limit, $start, $search, $column, $order);
    }

    public function findChapterById(int $id)
    {
        return ReciterChapter::findOrFail($id);
    }

    public function createChapter(array $data): void
    {
        ReciterChapter::create($data);
    }

    public function updateChapter(int $id, array $data): void
    {
        $chapter = ReciterChapter::findOrFail($id);
        foreach ($data as $key => $value) {
            $chapter->{$key} = $value;
        }
        $chapter->save();
    }

    public function updateChapterStatus(int $id, int $status): void
    {
        $chapter = ReciterChapter::findOrFail($id);
        $chapter->status = $status;
        $chapter->save();
    }

    public function deleteChapter(int $id): void
    {
        ReciterChapter::findOrFail($id)->delete();
    }

    public function getVersesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new ReciterVerse())->getModel($limit, $start, $search, $column, $order);
    }

    public function findVerseById(int $id)
    {
        return ReciterVerse::findOrFail($id);
    }

    public function createVerse(array $data): void
    {
        ReciterVerse::create($data);
    }

    public function updateVerse(int $id, array $data): void
    {
        $verse = ReciterVerse::findOrFail($id);
        foreach ($data as $key => $value) {
            $verse->{$key} = $value;
        }
        $verse->save();
    }

    public function updateVerseStatus(int $id, int $status): void
    {
        $verse = ReciterVerse::findOrFail($id);
        $verse->status = $status;
        $verse->save();
    }

    public function deleteVerse(int $id): void
    {
        ReciterVerse::findOrFail($id)->delete();
    }
}

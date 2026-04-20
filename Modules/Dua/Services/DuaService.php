<?php

namespace Modules\Dua\Services;

use App\Lib\VIDEOSTREAM;
use Modules\Dua\Interfaces\DuaInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DuaService
{
    public function __construct(private DuaInterface $repository) {}

    // Categories
    public function getCategoriesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getCategoriesPaginated($limit, $start, $search, $column, $order);
    }

    public function findCategoryById(int $id)
    {
        return $this->repository->findCategoryById($id);
    }

    public function createCategory(array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('dua/categories', $image);
        }
        $this->repository->createCategory($data);
    }

    public function updateCategory(int $id, array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('dua/categories', $image);
        }
        $this->repository->updateCategory($id, $data);
    }

    public function updateCategoryStatus(int $id, int $status): void
    {
        $this->repository->updateCategoryStatus($id, $status);
    }

    public function deleteCategory(int $id): void
    {
        $this->repository->deleteCategory($id);
    }

    // Subcategories
    public function getSubcategoriesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getSubcategoriesPaginated($limit, $start, $search, $column, $order);
    }

    public function findSubcategoryById(int $id)
    {
        return $this->repository->findSubcategoryById($id);
    }

    public function createSubcategory(array $data, ?UploadedFile $audio): void
    {
        if ($audio) {
            $extension = $audio->getClientOriginalExtension();
            if (in_array($extension, ['mp3', 'wav'])) {
                $data['audio'] = Storage::put('dua_subcategory', $audio);
                $data['type'] = 'audio';
            } elseif (in_array($extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'])) {
                $data['audio'] = Storage::put('songs', $audio);
                $data['type'] = 'video';
            }
            $vs = new VIDEOSTREAM;
            $vs->load($audio);
            $data['duration'] = $vs->getDuration();
        } else {
            $data['type'] = 'text';
            $data['duration'] = 0;
        }
        $this->repository->createSubcategory($data);
    }

    public function updateSubcategory(int $id, array $data, ?UploadedFile $audio): void
    {
        if ($audio) {
            $extension = $audio->getClientOriginalExtension();
            if (in_array($extension, ['mp3', 'wav'])) {
                $data['audio'] = Storage::put('dua_subcategory', $audio);
                $data['type'] = 'audio';
            } elseif (in_array($extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'])) {
                $data['audio'] = Storage::put('songs', $audio);
                $data['type'] = 'video';
            }
            $vs = new VIDEOSTREAM;
            $vs->load($audio);
            $data['duration'] = $vs->getDuration();
        }
        $this->repository->updateSubcategory($id, $data);
    }

    public function updateSubcategoryStatus(int $id, int $status): void
    {
        $this->repository->updateSubcategoryStatus($id, $status);
    }

    public function deleteSubcategory(int $id): void
    {
        $this->repository->deleteSubcategory($id);
    }

    // API
    public function getApiCategories()
    {
        return $this->repository->getApiCategories();
    }

    public function getApiSubcategories(int $categoryId)
    {
        return $this->repository->getApiSubcategories($categoryId);
    }
}

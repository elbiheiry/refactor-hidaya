<?php

namespace Modules\Athkar\Repositories;

use Modules\Athkar\Entities\{AthkarCategory, AthkarSubCategory, Athkar};
use Modules\Athkar\Interfaces\AthkarInterface;

class AthkarRepository implements AthkarInterface
{
    public function getCategoriesPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return (new AthkarCategory())->getModel($limit, $start, $search, $column, $order);
    }

    public function findCategoryById(int $id)
    {
        return AthkarCategory::findOrFail($id);
    }

    public function createCategory(array $data): void
    {
        AthkarCategory::create($data);
    }

    public function updateCategory(int $id, array $data): void
    {
        AthkarCategory::findOrFail($id)->update($data);
    }

    public function updateCategoryStatus(int $id, int $status): void
    {
        $cat = AthkarCategory::findOrFail($id);
        $cat->status = $status;
        $cat->save();
    }

    public function deleteCategory(int $id): void
    {
        AthkarCategory::findOrFail($id)->delete();
    }

    public function getSubcategoriesPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return (new AthkarSubCategory())->getModel($limit, $start, $search, $column, $order);
    }

    public function findSubcategoryById(int $id)
    {
        return AthkarSubCategory::findOrFail($id);
    }

    public function createSubcategory(array $data): void
    {
        AthkarSubCategory::create($data);
    }

    public function updateSubcategory(int $id, array $data): void
    {
        AthkarSubCategory::findOrFail($id)->update($data);
    }

    public function updateSubcategoryStatus(int $id, int $status): void
    {
        $sub = AthkarSubCategory::findOrFail($id);
        $sub->status = $status;
        $sub->save();
    }

    public function deleteSubcategory(int $id): void
    {
        AthkarSubCategory::findOrFail($id)->delete();
    }

    public function getAthkarPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return (new Athkar())->getModel($limit, $start, $search, $column, $order);
    }

    public function findAthkarById(int $id)
    {
        return Athkar::findOrFail($id);
    }

    public function createAthkar(array $data): void
    {
        Athkar::create($data);
    }

    public function updateAthkar(int $id, array $data): void
    {
        Athkar::findOrFail($id)->update($data);
    }

    public function updateAthkarStatus(int $id, int $status): void
    {
        $athkar = Athkar::findOrFail($id);
        $athkar->status = $status;
        $athkar->save();
    }

    public function deleteAthkar(int $id): void
    {
        Athkar::findOrFail($id)->delete();
    }

    public function getApiCategories()
    {
        return AthkarCategory::where('status', 1)->orderBy('sort', 'asc')->get();
    }

    public function getApiSubcategories(int $categoryId)
    {
        return AthkarSubCategory::where('status', 1)
            ->where('athkar_category_id', $categoryId)
            ->orderBy('sort', 'asc')
            ->get();
    }

    public function getApiAthkar(int $subcategoryId)
    {
        return Athkar::where('status', 1)
            ->where('athkar_subcategory_id', $subcategoryId)
            ->get();
    }

    public function toggleFavourite(int $athkarId, int $userId): array
    {
        // Implemented in subclass or service if FavouriteModel is needed
        return [];
    }

    public function getFavourites(int $userId)
    {
        return collect([]);
    }
}

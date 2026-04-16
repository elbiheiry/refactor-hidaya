<?php

namespace Modules\Dua\Repositories;

use Modules\Dua\Entities\{DuaCategory, DuaSubCategory, Dua};
use Modules\Dua\Interfaces\DuaInterface;

class DuaRepository implements DuaInterface
{
    public function getCategoriesPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return (new DuaCategory())->getModel($limit, $start, $search, $column, $order);
    }

    public function findCategoryById(int $id)
    {
        return DuaCategory::findOrFail($id);
    }

    public function createCategory(array $data): void
    {
        DuaCategory::create($data);
    }

    public function updateCategory(int $id, array $data): void
    {
        DuaCategory::findOrFail($id)->update($data);
    }

    public function updateCategoryStatus(int $id, int $status): void
    {
        $cat = DuaCategory::findOrFail($id);
        $cat->status = $status;
        $cat->save();
    }

    public function deleteCategory(int $id): void
    {
        DuaCategory::findOrFail($id)->delete();
    }

    public function getSubcategoriesPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return (new DuaSubCategory())->getModel($limit, $start, $search, $column, $order);
    }

    public function findSubcategoryById(int $id)
    {
        return DuaSubCategory::findOrFail($id);
    }

    public function createSubcategory(array $data): void
    {
        DuaSubCategory::create($data);
    }

    public function updateSubcategory(int $id, array $data): void
    {
        DuaSubCategory::findOrFail($id)->update($data);
    }

    public function updateSubcategoryStatus(int $id, int $status): void
    {
        $sub = DuaSubCategory::findOrFail($id);
        $sub->status = $status;
        $sub->save();
    }

    public function deleteSubcategory(int $id): void
    {
        DuaSubCategory::findOrFail($id)->delete();
    }

    public function getDuaPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return (new Dua())->getModel($limit, $start, $search, $column, $order);
    }

    public function findDuaById(int $id)
    {
        return Dua::findOrFail($id);
    }

    public function createDua(array $data): void
    {
        Dua::create($data);
    }

    public function updateDua(int $id, array $data): void
    {
        Dua::findOrFail($id)->update($data);
    }

    public function updateDuaStatus(int $id, int $status): void
    {
        $dua = Dua::findOrFail($id);
        $dua->status = $status;
        $dua->save();
    }

    public function deleteDua(int $id): void
    {
        Dua::findOrFail($id)->delete();
    }

    public function getApiCategories()
    {
        return DuaCategory::where('status', 1)->orderBy('sort', 'asc')->get();
    }

    public function getApiSubcategories(int $categoryId)
    {
        return DuaSubCategory::where('status', 1)
            ->where('dua_category_id', $categoryId)
            ->orderBy('sort', 'asc')
            ->get();
    }

    public function getApiDua(int $subcategoryId)
    {
        return Dua::where('status', 1)
            ->where('dua_subcategory_id', $subcategoryId)
            ->get();
    }
}

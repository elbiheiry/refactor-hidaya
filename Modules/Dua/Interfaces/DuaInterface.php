<?php

namespace Modules\Dua\Interfaces;

interface DuaInterface
{
    // Categories
    public function getCategoriesPaginated(int $limit, int $start, string $search, string $column, string $order);
    public function findCategoryById(int $id);
    public function createCategory(array $data): void;
    public function updateCategory(int $id, array $data): void;
    public function updateCategoryStatus(int $id, int $status): void;
    public function deleteCategory(int $id): void;

    // Subcategories
    public function getSubcategoriesPaginated(int $limit, int $start, string $search, string $column, string $order);
    public function findSubcategoryById(int $id);
    public function createSubcategory(array $data): void;
    public function updateSubcategory(int $id, array $data): void;
    public function updateSubcategoryStatus(int $id, int $status): void;
    public function deleteSubcategory(int $id): void;

    // Dua items
    public function getDuaPaginated(int $limit, int $start, string $search, string $column, string $order);
    public function findDuaById(int $id);
    public function createDua(array $data): void;
    public function updateDua(int $id, array $data): void;
    public function updateDuaStatus(int $id, int $status): void;
    public function deleteDua(int $id): void;

    // API
    public function getApiCategories();
    public function getApiSubcategories(int $categoryId);
    public function getApiDua(int $subcategoryId);
}

<?php

namespace Modules\Athkar\Interfaces;

interface AthkarInterface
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

    // Athkar items
    public function getAthkarPaginated(int $limit, int $start, string $search, string $column, string $order);
    public function findAthkarById(int $id);
    public function createAthkar(array $data): void;
    public function updateAthkar(int $id, array $data): void;
    public function updateAthkarStatus(int $id, int $status): void;
    public function deleteAthkar(int $id): void;

    // API
    public function getApiCategories();
    public function getApiSubcategories(int $categoryId);
    public function getApiAthkar(int $subcategoryId);
    public function toggleFavourite(int $athkarId, int $userId): array;
    public function getFavourites(int $userId);
}

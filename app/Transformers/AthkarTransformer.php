<?php

namespace App\Transformers;

class AthkarTransformer extends TranslationTransformer
{
    /**
     * Transform Athkar Category
     * 
     * @param mixed $category AthkarCategory model
     * @return array Transformed category data
     */
    public function transformCategory($category): array
    {
        if (!$category) {
            return [];
        }

        return array_merge(
            $this->transform($category, ['id', 'image'], ['title']),
            [
                'favorite_count' => $category->favorite_count ?? 0,
                'subcategory_count' => $category->subcategory_count ?? 0,
            ]
        );
    }

    /**
     * Transform Athkar Subcategory
     * 
     * @param mixed $subcategory AthkarSubcategory model
     * @return array Transformed subcategory data
     */
    public function transformSubcategory($subcategory): array
    {
        if (!$subcategory) {
            return [];
        }

        $data = $this->transform($subcategory, ['id', 'type', 'audio', 'reciter_id', 'ar_description', 'athkar_category_id'], ['title', 'description']);

        // Add category if loaded
        if ($subcategory->relationLoaded('category')) {
            $data['category'] = $this->transformRelation($subcategory, 'category', ['id', 'image'], ['title']);
        }

        return $data;
    }

    /**
     * Transform collection of categories
     * 
     * @param mixed $categories Collection of AthkarCategory models
     * @return array Transformed categories
     */
    public function transformCategories($categories): array
    {
        if (!$categories || $categories->isEmpty()) {
            return [];
        }

        return $categories->map(fn($category) => $this->transformCategory($category))->all();
    }

    /**
     * Transform collection of subcategories
     * 
     * @param mixed $subcategories Collection of AthkarSubcategory models
     * @return array Transformed subcategories
     */
    public function transformSubcategories($subcategories): array
    {
        if (!$subcategories || $subcategories->isEmpty()) {
            return [];
        }

        return $subcategories->map(fn($subcategory) => $this->transformSubcategory($subcategory))->all();
    }
}

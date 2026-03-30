<?php

namespace App\Transformers;

class DuaTransformer extends TranslationTransformer
{
    /**
     * Transform Dua Category
     * 
     * @param mixed $category DuaCategory model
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
     * Transform collection of Dua categories
     * 
     * @param mixed $categories Collection of DuaCategory models
     * @return array Transformed categories
     */
    public function transformCategories($categories): array
    {
        if (!$categories || $categories->isEmpty()) {
            return [];
        }

        return $categories->map(fn($category) => $this->transformCategory($category))->all();
    }
}

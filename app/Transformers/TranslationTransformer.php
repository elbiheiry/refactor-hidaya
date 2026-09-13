<?php

namespace App\Transformers;

use Illuminate\Support\Facades\App;

/**
 * Base transformer class for handling translatable models
 * Extracts translations for current locale and formats response
 */
class TranslationTransformer
{
    protected string $locale;

    public function __construct()
    {
        $this->locale = App::getLocale();
    }

    /**
     * Transform translatable model to include locale-specific fields
     * Extracts title/description from translations array based on current locale
     * 
     * @param mixed $item Model with translations relationship
     * @param array $fields Fields to extract from model (non-translatable)
     * @param array $translatableFields Fields to extract from translations
     * @return array Transformed data with locale-specific translations
     */
    public function transform($item, array $fields = [], array $translatableFields = ['title', 'description']): array
    {
        if (!$item) {
            return [];
        }

        $data = [];

        // Add base fields
        foreach ($fields as $field) {
            $data[$field] = $item->getAttribute($field);
        }

        // Add translated fields
        if ($item->relationLoaded('translations')) {
            $currentLocale = App::getLocale();
            $fallbackLocale = config('app.fallback_locale', 'en');

            $translation = $item->translations->firstWhere('locale', $currentLocale)
                ?? $item->translations->firstWhere('locale', $fallbackLocale)
                ?? $item->translations->first();

            foreach ($translatableFields as $field) {
                $data[$field] = $translation?->$field ?? null;
            }
        } else {
            foreach ($translatableFields as $field) {
                $data[$field] = $item->getAttribute($field);
            }
        }

        return $data;
    }

    /**
     * Transform a collection of translatable models
     * 
     * @param mixed $collection Collection of models
     * @param array $fields Base fields to include
     * @param array $translatableFields Translatable fields to extract
     * @return array Transformed collection
     */
    public function transformCollection($collection, array $fields = [], array $translatableFields = ['title', 'description']): array
    {
        if (!$collection || $collection->isEmpty()) {
            return [];
        }

        return $collection->map(function ($item) use ($fields, $translatableFields) {
            return $this->transform($item, $fields, $translatableFields);
        })->all();
    }

    /**
     * Transform nested relationship with translations
     * 
     * @param mixed $item Parent model
     * @param string $relationName Name of the relationship
     * @param array $fields Base fields from relation
     * @param array $translatableFields Translatable fields from relation
     * @return array|null Transformed relation data
     */
    public function transformRelation($item, string $relationName, array $fields = [], array $translatableFields = ['title', 'description']): ?array
    {
        if (!$item || !$item->relationLoaded($relationName)) {
            return null;
        }

        $relation = $item->$relationName;

        if (!$relation) {
            return null;
        }

        return $this->transform($relation, $fields, $translatableFields);
    }
}

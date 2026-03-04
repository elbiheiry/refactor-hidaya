<?php

namespace App\Transformers;

class FaqTransformer extends TranslationTransformer
{
    /**
     * Transform FAQ
     * 
     * @param mixed $faq Faq model
     * @return array Transformed FAQ data
     */
    public function transformFaq($faq): array
    {
        if (!$faq) {
            return [];
        }

        return $this->transform($faq, ['id', 'ar_description'], ['title', 'description']);
    }

    /**
     * Transform collection of FAQs
     * 
     * @param mixed $faqs Collection of Faq models
     * @return array Transformed FAQs
     */
    public function transformFaqs($faqs): array
    {
        if (!$faqs || $faqs->isEmpty()) {
            return [];
        }

        return $faqs->map(fn($faq) => $this->transformFaq($faq))->all();
    }
}

<?php

namespace Tests\Unit;

use App\Services\CommonSearchService;
use App\Support\ArabicSearchNormalizer;
use PHPUnit\Framework\TestCase;

class QuranArabicSearchNormalizationTest extends TestCase
{
    public function test_search_and_index_normalizers_match_hamza_on_yeh_to_yeh(): void
    {
        $service = new class extends CommonSearchService {
            public function normalizeForTest(string $value): string
            {
                return $this->normalizeArabicForSearch($value);
            }
        };

        foreach ([
            'المطمئنة' => 'المطمينه',
            'سنقرئك' => 'سنقريك',
        ] as $query => $expected) {
            $this->assertSame($expected, $service->normalizeForTest($query));
            $this->assertSame($expected, ArabicSearchNormalizer::normalizeForSearch($query));
            $this->assertSame($expected, normalizedArabic($query));
        }
    }
}

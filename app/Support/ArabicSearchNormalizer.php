<?php

namespace App\Support;

class ArabicSearchNormalizer
{
    public static function normalizeForSearch(string $value): string
    {
        $normalized = (string) $value;

        if (!mb_check_encoding($normalized, 'UTF-8')) {
            $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $normalized);
            if ($converted !== false) {
                $normalized = (string) $converted;
            }
        }

        $normalized = str_replace(["\u{0622}", "\u{0623}", "\u{0625}", "\u{0671}"], "\u{0627}", $normalized);
        $normalized = str_replace("\u{0626}", "\u{064A}", $normalized);
        $normalized = str_replace("\u{0621}", "\u{0627}", $normalized);
        $normalized = str_replace("\u{0624}", "\u{0648}", $normalized);
        $normalized = str_replace("\u{0629}", "\u{0647}", $normalized);
        $normalized = str_replace("\u{0649}", "\u{064A}", $normalized);
        $normalized = str_replace("\u{FDF2}", "\u{0627}\u{0644}\u{0644}\u{0647}", $normalized);

        $normalized = preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $normalized) ?? $normalized;
        $normalized = str_replace("\u{0640}", '', (string) $normalized);
        $normalized = preg_replace('/\p{Cf}+/u', '', (string) $normalized) ?? $normalized;

        $normalized = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', (string) $normalized) ?? $normalized;
        $normalized = preg_replace('/\s+/u', ' ', (string) $normalized) ?? $normalized;
        $normalized = preg_replace('/\x{0627}{2,}/u', 'ا', (string) $normalized) ?? $normalized;

        $normalized = trim((string) $normalized);

        if ($normalized === '' && function_exists('normalizedArabic')) {
            $legacy = trim((string) normalizedArabic($value));
            if ($legacy !== '') {
                return $legacy;
            }
        }

        return $normalized;
    }
}

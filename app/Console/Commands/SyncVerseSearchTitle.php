<?php

namespace App\Console\Commands;

use App\Support\ArabicSearchNormalizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncVerseSearchTitle extends Command
{
    protected $signature = 'quran:sync-verse-search-title
                            {--chunk=1000 : Number of verses to process per chunk}
                            {--dry-run : Show how many rows would change without writing}';

    protected $description = 'Sync verses.search_title from Arabic verse_translations.title with improved normalization';

    public function handle(): int
    {
        $chunk = max(100, (int) $this->option('chunk'));
        $dryRun = (bool) $this->option('dry-run');

        $this->info('Starting verse search_title sync from verse_translations(locale=ar)...');

        $total = (int) DB::table('verses')->count();
        if ($total === 0) {
            $this->warn('No rows found in verses table.');
            return self::SUCCESS;
        }

        $scanned = 0;
        $changed = 0;
        $missingArabicTranslation = 0;

        DB::table('verses')
            ->select(['id', 'search_title'])
            ->orderBy('id')
            ->chunkById($chunk, function ($rows) use (&$scanned, &$changed, &$missingArabicTranslation, $dryRun) {
                $verseIds = $rows->pluck('id')->all();

                $arabicTranslations = DB::table('verse_translations')
                    ->select(['verse_id', 'title'])
                    ->where('locale', 'ar')
                    ->whereIn('verse_id', $verseIds)
                    ->get()
                    ->keyBy('verse_id');

                foreach ($rows as $verse) {
                    $scanned++;

                    $translation = $arabicTranslations->get($verse->id);
                    if (!$translation) {
                        $missingArabicTranslation++;
                        continue;
                    }

                    $normalized = ArabicSearchNormalizer::normalizeForSearch((string) $translation->title);
                    $current = trim((string) ($verse->search_title ?? ''));

                    if ($normalized !== $current) {
                        $changed++;
                        if (!$dryRun) {
                            DB::table('verses')
                                ->where('id', $verse->id)
                                ->update([
                                    'search_title' => $normalized,
                                    'updated_at' => now(),
                                ]);
                        }
                    }
                }

                $this->line("Progress: {$scanned} scanned, {$changed} changed" . ($dryRun ? ' (dry-run)' : ''));
            }, 'id');

        $this->newLine();
        $this->info('Sync complete.');
        $this->line("Total verses: {$total}");
        $this->line("Scanned: {$scanned}");
        $this->line("Changed: {$changed}" . ($dryRun ? ' (dry-run, not written)' : ''));
        $this->line("Missing Arabic translation rows: {$missingArabicTranslation}");

        return self::SUCCESS;
    }
}

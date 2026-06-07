<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class IndexQuranVersesToElastic extends Command
{
    protected $signature = 'quran:es-index
                            {--reset : Delete and recreate the index before importing}
                            {--chunk=1000 : Number of DB rows per batch}
                            {--index= : Override ES index name}';

    protected $description = 'Bulk index Quran verses into Elasticsearch from MySQL';

    public function handle(): int
    {
        $enabled = (bool) config('services.elasticsearch.enabled', false);
        $host = rtrim((string) config('services.elasticsearch.host', ''), '/');
        $index = (string) ($this->option('index') ?: config('services.elasticsearch.quran_verses_index', 'verses'));
        $chunk = max(100, (int) $this->option('chunk'));

        if (!$enabled) {
            $this->error('Elasticsearch is disabled. Set ELASTICSEARCH_ENABLED=true in .env');
            return self::FAILURE;
        }

        if ($host === '' || $index === '') {
            $this->error('Missing ELASTICSEARCH_HOST or ELASTICSEARCH_QURAN_VERSES_INDEX configuration.');
            return self::FAILURE;
        }

        if ($this->option('reset')) {
            if (!$this->resetIndex($host, $index)) {
                return self::FAILURE;
            }
        }

        $this->info("Indexing to {$host}/{$index} with chunk size {$chunk}...");

        $totalRows = (int) DB::table('verses')->where('status', 1)->count();
        if ($totalRows === 0) {
            $this->warn('No active verses found (status=1).');
            return self::SUCCESS;
        }

        $indexed = 0;
        $failed = 0;

        DB::table('verses')
            ->select(['id', 'chapter_id', 'verse_number', 'search_title'])
            ->where('status', 1)
            ->orderBy('id')
            ->chunkById($chunk, function ($rows) use (&$indexed, &$failed, $host, $index) {
                $ndjson = '';

                foreach ($rows as $row) {
                    $ndjson .= json_encode([
                        'index' => [
                            '_index' => $index,
                            '_id' => (int) $row->id,
                        ],
                    ], JSON_UNESCAPED_UNICODE) . "\n";

                    $ndjson .= json_encode([
                        'id' => (int) $row->id,
                        'chapter_id' => (int) $row->chapter_id,
                        'verse_number' => (int) $row->verse_number,
                        'search_title' => (string) ($row->search_title ?? ''),
                    ], JSON_UNESCAPED_UNICODE) . "\n";
                }

                $response = Http::withBody($ndjson, 'application/x-ndjson')
                    ->timeout(30)
                    ->post("{$host}/_bulk");

                if (!$response->successful()) {
                    $failed += count($rows);
                    $this->error('Bulk request failed: HTTP ' . $response->status());
                    return;
                }

                $body = $response->json();
                $items = is_array($body['items'] ?? null) ? $body['items'] : [];

                if (($body['errors'] ?? false) === true && !empty($items)) {
                    foreach ($items as $item) {
                        $status = (int) ($item['index']['status'] ?? 500);
                        if ($status >= 200 && $status < 300) {
                            $indexed++;
                        } else {
                            $failed++;
                        }
                    }
                } else {
                    $indexed += count($rows);
                }

                $this->line("Progress: {$indexed} indexed, {$failed} failed...");
            }, 'id');

        // Refresh once at the end so docs are immediately searchable.
        Http::post("{$host}/{$index}/_refresh");

        $this->newLine();
        $this->info("Done. Indexed: {$indexed}, Failed: {$failed}, Source rows: {$totalRows}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    protected function resetIndex(string $host, string $index): bool
    {
        $this->warn("Reset enabled. Recreating index: {$index}");

        // Ignore delete failures for missing index.
        Http::timeout(15)->delete("{$host}/{$index}");

        $create = Http::timeout(15)->put("{$host}/{$index}", [
            'settings' => [
                'analysis' => [
                    'analyzer' => [
                        'arabic_custom' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => ['lowercase', 'decimal_digit', 'arabic_normalization'],
                        ],
                    ],
                ],
            ],
            'mappings' => [
                'properties' => [
                    'id' => ['type' => 'integer'],
                    'chapter_id' => ['type' => 'integer'],
                    'verse_number' => ['type' => 'integer'],
                    'search_title' => [
                        'type' => 'text',
                        'analyzer' => 'arabic_custom',
                    ],
                ],
            ],
        ]);

        if (!$create->successful()) {
            $this->error('Failed to create index: HTTP ' . $create->status());
            $this->line((string) $create->body());
            return false;
        }

        return true;
    }
}

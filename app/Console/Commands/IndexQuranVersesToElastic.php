<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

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

        if (!$this->checkConnection($host)) {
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

                try {
                    $response = $this->esRequest(30)
                        ->withBody($ndjson, 'application/x-ndjson')
                        ->post("{$host}/_bulk");
                } catch (Throwable $e) {
                    $failed += count($rows);
                    $this->error('Bulk request connection failed: ' . $e->getMessage());
                    return;
                }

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
        try {
            $this->esRequest(15)->post("{$host}/{$index}/_refresh");
        } catch (Throwable $e) {
            $this->warn('Index refresh request failed: ' . $e->getMessage());
        }

        $this->newLine();
        $this->info("Done. Indexed: {$indexed}, Failed: {$failed}, Source rows: {$totalRows}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    protected function resetIndex(string $host, string $index): bool
    {
        $this->warn("Reset enabled. Recreating index: {$index}");

        // Ignore delete failures for missing index, but surface connection failures.
        try {
            $this->esRequest(15)->delete("{$host}/{$index}");
        } catch (Throwable $e) {
            $this->error('Failed to reach Elasticsearch for index delete: ' . $e->getMessage());
            $this->line('Check ELASTICSEARCH_HOST and that Elasticsearch is listening on that address.');
            return false;
        }

        try {
            $create = $this->esRequest(15)->put("{$host}/{$index}", [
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
        } catch (Throwable $e) {
            $this->error('Failed to reach Elasticsearch for index create: ' . $e->getMessage());
            return false;
        }

        if (!$create->successful()) {
            $this->error('Failed to create index: HTTP ' . $create->status());
            $this->line((string) $create->body());
            return false;
        }

        return true;
    }

    protected function checkConnection(string $host): bool
    {
        try {
            $response = $this->esRequest(8)->get($host);
            if (!$response->successful()) {
                $this->error('Elasticsearch health check failed: HTTP ' . $response->status());
                $this->line('Host checked: ' . $host);
                return false;
            }

            $this->info('Elasticsearch connection OK: ' . $host);
            return true;
        } catch (Throwable $e) {
            $this->error('Cannot connect to Elasticsearch: ' . $e->getMessage());
            $this->line('Host checked: ' . $host);
            $this->line('If ES runs on another server, update ELASTICSEARCH_HOST in .env and run php artisan config:clear.');
            return false;
        }
    }

    protected function esRequest(int $timeout)
    {
        $request = Http::timeout($timeout)->acceptJson();

        if (!(bool) config('services.elasticsearch.verify_ssl', true)) {
            $request = $request->withoutVerifying();
        }

        $username = (string) config('services.elasticsearch.username', '');
        if ($username !== '') {
            $request = $request->withBasicAuth(
                $username,
                (string) config('services.elasticsearch.password', '')
            );
        }

        return $request;
    }
}

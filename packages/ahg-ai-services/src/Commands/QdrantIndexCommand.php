<?php

/**
 * QdrantIndexCommand - rebuilds the Qdrant vector index from the
 * information_object catalogue.
 *
 * For each row:
 *   1. Build a text representation: title + scope_and_content (+ creator names).
 *   2. Send the text to the embedding service via the AHG AI gateway (#1247)
 *      for a vector - never a direct GPU node port.
 *   3. Upsert the vector + payload (slug, title, parent_id, has_scope, etc.)
 *      into the configured Qdrant collection.
 *
 * Configurable via flags or ahg_settings:
 *   --db-name=atom              source database to read from
 *   --collection=anc_records    Qdrant collection to write to
 *   --reset                     recreate the collection (drops + recreates with the
 *                               vector size announced by the embedding model)
 *   --offset / --limit          pagination for resumable runs
 *   --batch=64                  upsert batch size (Qdrant /points)
 *   --prune                     only delete points whose record is no longer
 *                               publicly disclosable, then exit
 *
 * Only records DisclosureGate allows are embedded: published, and not
 * ICIP/ODRL-restricted, embargoed or classified. The vector store feeds the
 * chatbot, so anything in it can end up quoted in an answer.
 *
 * @copyright  Johan Pieterse / Plain Sailing Information Systems
 * @license    AGPL-3.0-or-later
 */

namespace AhgAiServices\Commands;

use AhgAiServices\Support\AiServicesSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use AhgCore\Support\I18nFallback;

class QdrantIndexCommand extends Command
{
    protected $signature = 'ahg:qdrant-index
        {--db-name=                 : Source database to read from (defaults to current connection)}
        {--collection=anc_records   : Qdrant collection name}
        {--reset                    : Drop + recreate the collection}
        {--offset=0                 : Skip the first N rows}
        {--limit=0                  : Stop after N rows (0 = unbounded)}
        {--batch=64                 : Upsert batch size}
        {--dry-run                  : Embed + count, but do not write to Qdrant}
        {--prune                    : Only delete points whose record is no longer publicly disclosable}';

    protected $description = 'Rebuild Qdrant vector index from information_object rows';

    public function handle(): int
    {
        $sourceDb     = (string) ($this->option('db-name') ?: DB::connection()->getDatabaseName());
        $collection   = (string) $this->option('collection');
        $offset       = (int) $this->option('offset');
        $limit        = (int) $this->option('limit');
        $batchSize    = max(1, (int) $this->option('batch'));
        $dryRun       = (bool) $this->option('dry-run');

        // #1247: embeddings route through the AHG AI gateway, never a direct
        // GPU node port. The gateway proxies Ollama transparently at
        // {base}/ollama/{path}, preserving the /api/embeddings request +
        // 'embedding' response shape. KEEP the model + collection unchanged so
        // index-side and query-side stay aligned (anc_records = 384-dim all-minilm).
        $embeddingBase  = $this->gatewayBase();
        $embeddingKey   = $this->resolveApiKey();
        $embeddingModel = $this->setting('semantic_embedding_model', 'all-minilm');
        $qdrantUrl      = $this->setting('semantic_qdrant_url',      'http://localhost:6333');
        $cultureDefault = 'en';

        if ($this->option('prune')) {
            return $this->prune($qdrantUrl, $collection, $dryRun);
        }

        $this->info("Qdrant index rebuild");
        $this->line("  source DB:     {$sourceDb}");
        $this->line("  collection:    {$collection}");
        $this->line("  embedding:     {$embeddingBase} ({$embeddingModel}) [gateway]");
        $this->line("  qdrant:        {$qdrantUrl}");
        $this->line("  batch / dry?:  {$batchSize} / " . ($dryRun ? 'YES' : 'no'));

        // Pre-flight - confirm both backends are reachable (embedding via gateway).
        if (! $this->ping($embeddingBase . '/ollama/api/version', 2000, $embeddingKey)) {
            $this->error('Embedding gateway unreachable: ' . $embeddingBase);
            return self::FAILURE;
        }
        if (! $this->ping($qdrantUrl . '/collections', 2000)) {
            $this->error('Qdrant unreachable: ' . $qdrantUrl);
            return self::FAILURE;
        }

        // Determine vector size by embedding a probe string.
        $probe = $this->embed($embeddingBase, $embeddingModel, 'probe', $embeddingKey);
        if ($probe === null) {
            $this->error('Probe embedding failed - check the embedding model is pulled.');
            return self::FAILURE;
        }
        $vectorSize = count($probe);
        $this->line("  vector size:   {$vectorSize}");

        // Reset collection if requested.
        if ($this->option('reset') && ! $dryRun) {
            $this->ensureCollection($qdrantUrl, $collection, $vectorSize, true);
            $this->line("  collection reset (vector_size={$vectorSize}, distance=Cosine)");
        } else {
            $this->ensureCollection($qdrantUrl, $collection, $vectorSize, false);
        }

        // Walk rows.
        $cn   = DB::connection();
        $totalRows = (int) $cn->table('information_object')
            ->where('id', '!=', 1)
            ->count();
        $this->line("  total IOs:     " . number_format($totalRows));

        $cap = $limit > 0 ? min($limit, max(0, $totalRows - $offset)) : ($totalRows - $offset);
        if ($cap <= 0) {
            $this->info('Nothing to do (offset/limit produces empty range).');
            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($cap);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%%  %message%');
        $bar->setMessage('starting');
        $bar->start();

        $batch = [];
        $indexed = 0;
        $skipped = 0;
        $errors  = 0;
        $rowOffset = $offset;
        $remaining = $cap;

        // #1406 P3 - AI fence (#1388 Principle 5): community-restricted material
        // must never be embedded/vectorised (the vector store is an AI surface).
        // Computed once; the restricted set is small (sacred/secret/gendered/etc.).
        $restrictedSet = array_flip(\AhgCore\Services\TermProtocolService::restrictedRecordIds());
        $gate = app(\AhgCore\Services\DisclosureGate::class);
        $withheld = 0;

        $chunkSize = 500;
        while ($remaining > 0) {
            $take = min($chunkSize, $remaining);
            $rows = $cn->table('information_object as io')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $cultureDefault))
                ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
                ->where('io.id', '!=', 1)
                ->orderBy('io.id')
                ->offset($rowOffset)
                ->limit($take)
                ->select(
                    'io.id', 'io.parent_id',
                    I18nFallback::col('ioi', 'title', 'title'), I18nFallback::col('ioi', 'scope_and_content', 'scope_and_content'),
                    'slug.slug'
                )
                ->get();

            if ($rows->isEmpty()) {
                break;
            }

            // Fail closed: if disclosure cannot be decided, embed nothing.
            try {
                $allowed = array_flip($gate->filterIds($rows->pluck('id')->all()));
            } catch (Throwable $e) {
                $bar->finish();
                $this->newLine();
                $this->error('Disclosure check failed, nothing more indexed: ' . $e->getMessage());

                return self::FAILURE;
            }

            foreach ($rows as $row) {
                $bar->setMessage('id=' . $row->id);

                // Unpublished, embargoed, classified or ICIP/ODRL-restricted,
                // or flagged "No AI processing" (heratio#1803).
                if (! isset($allowed[(int) $row->id]) || \AhgCore\Services\AiOptOutService::isExcluded((int) $row->id)) {
                    $withheld++;
                    $bar->advance();
                    continue;
                }

                // #1406 P3 - skip community-restricted records (never embed them).
                if (isset($restrictedSet[(int) $row->id])) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                $text = $this->buildText($row);
                if ($text === '') {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                $vec = $this->embed($embeddingBase, $embeddingModel, $text, $embeddingKey);
                if ($vec === null) {
                    $errors++;
                    // Name the record, or a repeat of CH-000110 cannot be traced:
                    // the count alone says nothing, and the http reason is debug-only.
                    Log::warning('Qdrant index: embedding failed for record id=' . (int) $row->id);
                    $bar->advance();
                    continue;
                }

                $batch[] = [
                    'id'      => (int) $row->id,
                    'vector'  => $vec,
                    'payload' => [
                        'database'      => $sourceDb,
                        'title'         => $row->title,
                        'slug'          => $row->slug,
                        // Canonical RiC entity IRI (governance pin / #1319) - the
                        // join key into the Fuseki graph for GraphRAG grounding (#1320).
                        'entity_iri'    => $row->slug
                            ? rtrim(config('ric.base_uri', 'https://ric.theahg.co.za/ric'), '/') . '/informationobject/' . $row->slug
                            : null,
                        'parent_id'     => $row->parent_id ? (int) $row->parent_id : null,
                        'has_scope'     => ! empty($row->scope_and_content),
                        'has_transcript'=> false,
                    ],
                ];

                if (! $dryRun && count($batch) >= $batchSize) {
                    if ($this->upsert($qdrantUrl, $collection, $batch)) {
                        $indexed += count($batch);
                    } else {
                        $errors += count($batch);
                    }
                    $batch = [];
                }
                $bar->advance();
            }

            $rowOffset += $rows->count();
            $remaining -= $rows->count();
        }

        // Flush.
        if (! $dryRun && ! empty($batch)) {
            if ($this->upsert($qdrantUrl, $collection, $batch)) {
                $indexed += count($batch);
            } else {
                $errors += count($batch);
            }
        } elseif ($dryRun) {
            $indexed += count($batch);
            $batch = [];
        }

        $bar->setMessage('done');
        $bar->finish();
        $this->newLine();

        $this->info(sprintf('Indexed: %s, withheld (not public): %s, skipped: %s, errors: %s',
            number_format($indexed), number_format($withheld), number_format($skipped), number_format($errors)));
        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Delete the points whose record DisclosureGate no longer allows - drafts,
     * new embargoes, new classifications, or records indexed before the
     * indexer filtered at all. Point ids are information_object ids. Scrolls
     * the collection 1000 points at a time; with --dry-run it only counts.
     *
     * Only points whose payload says they were indexed from THIS database are
     * judged. A point from another catalogue (anc_records holds an AtoM
     * database) carries an id that means nothing here, so it is counted as
     * foreign and left alone - pruning it against this database would delete
     * that catalogue's index.
     */
    protected function prune(string $qdrantUrl, string $collection, bool $dryRun): int
    {
        $base = $qdrantUrl . '/collections/' . urlencode($collection);
        $gate = app(\AhgCore\Services\DisclosureGate::class);
        $here = DB::connection()->getDatabaseName();
        $seen = 0;
        $foreign = 0;
        $removed = 0;
        $offset = null;

        do {
            $page = $this->httpJson('POST', $base . '/points/scroll', array_filter([
                'limit' => 1000,
                'with_payload' => ['database'],
                'with_vector' => false,
                'offset' => $offset,
            ], fn ($v) => $v !== null));
            if ($page === null) {
                $this->error("Could not read collection {$collection}.");

                return self::FAILURE;
            }

            $points = $page['result']['points'] ?? [];
            $seen += count($points);
            $ours = array_filter($points, fn ($p) => ($p['payload']['database'] ?? null) === $here);
            $foreign += count($points) - count($ours);
            $ids = array_map(fn ($p) => (int) $p['id'], array_values($ours));
            try {
                $allowed = array_flip($gate->filterIds($ids));
            } catch (Throwable $e) {
                $this->error('Disclosure check failed, prune stopped: ' . $e->getMessage());

                return self::FAILURE;
            }
            $drop = array_values(array_filter($ids, fn ($id) => ! isset($allowed[$id])));

            if ($drop !== [] && ! $dryRun
                && $this->httpJson('POST', $base . '/points/delete?wait=true', ['points' => $drop]) === null) {
                $this->error('Delete failed for ' . count($drop) . ' points.');

                return self::FAILURE;
            }
            $removed += count($drop);
            $offset = $page['result']['next_page_offset'] ?? null;
        } while ($offset !== null);

        $this->info(sprintf('%s %s: %s points, %s from another database left alone, %s %s.',
            $dryRun ? 'DRY-RUN' : 'Pruned', $collection, number_format($seen), number_format($foreign),
            number_format($removed), $dryRun ? 'would be removed' : 'removed'));

        return self::SUCCESS;
    }

    protected function buildText(object $row): string
    {
        $parts = [];
        if (! empty($row->title)) {
            $parts[] = (string) $row->title;
        }
        if (! empty($row->scope_and_content)) {
            // Strip simple HTML/PHP tags and collapse whitespace; cap to ~3000 chars.
            $clean = preg_replace('/\s+/', ' ', strip_tags((string) $row->scope_and_content));
            $parts[] = mb_substr($clean, 0, 3000);
        }
        return trim(implode("\n\n", $parts));
    }

    protected function ensureCollection(string $url, string $collection, int $vectorSize, bool $reset): void
    {
        $exists = $this->httpJson('GET', $url . '/collections/' . urlencode($collection)) !== null;
        if ($exists && $reset) {
            $this->httpJson('DELETE', $url . '/collections/' . urlencode($collection));
            $exists = false;
        }
        if (! $exists) {
            $this->httpJson('PUT', $url . '/collections/' . urlencode($collection), [
                'vectors' => ['size' => $vectorSize, 'distance' => 'Cosine'],
            ]);
        }
    }

    protected function upsert(string $url, string $collection, array $batch): bool
    {
        $resp = $this->httpJson('PUT',
            $url . '/collections/' . urlencode($collection) . '/points?wait=true',
            ['points' => $batch]
        );
        if ($resp === null) {
            return false;
        }
        return ($resp['status'] ?? '') === 'ok' || ! empty($resp['result']);
    }

    protected function embed(string $base, string $model, string $text, ?string $key = null): ?array
    {
        // A small embedding model (all-minilm reads ~256 tokens) is refused with
        // "the input length exceeds the context length" when the text is longer;
        // the gateway no longer truncates for us. Retry on shorter openings of the
        // text - title and the start of the description carry most of the meaning.
        foreach (self::embeddingAttempts($text) as $attempt) {
            // #1247: transparent Ollama passthrough on the gateway preserves the
            // /api/embeddings request + 'embedding' response shape.
            $resp = $this->httpJson('POST', rtrim($base, '/') . '/ollama/api/embeddings', [
                'model'  => $model,
                'prompt' => $attempt,
            ], 30000, $key);
            if (is_array($resp) && ! empty($resp['embedding']) && is_array($resp['embedding'])) {
                return array_map('floatval', $resp['embedding']);
            }
        }

        return null;
    }

    /** The text, then shorter openings of it (whole words), for models with a short context. */
    public static function embeddingAttempts(string $text): array
    {
        $out = [$text];
        foreach ([1000, 600, 300] as $max) {
            if (mb_strlen($text) > $max) {
                $cut = mb_substr($text, 0, $max);
                $sp = mb_strrpos($cut, ' ');
                $out[] = $sp > $max / 2 ? mb_substr($cut, 0, $sp) : $cut;
            }
        }

        return array_values(array_unique($out));
    }

    protected function ping(string $url, int $timeoutMs, ?string $key = null): bool
    {
        return $this->httpJson('GET', $url, null, $timeoutMs, $key) !== null;
    }

    /**
     * Resolve the AI gateway base URL (#1247).
     *
     * Gateway is the default and canonical embedding door. A stale
     * semantic_embedding_url pointing at a :11434 node port is IGNORED so it
     * cannot re-introduce the bypass this issue closes.
     */
    protected function gatewayBase(): string
    {
        $gateway = rtrim(AiServicesSettings::apiUrl() ?: \AhgCore\Support\AiGateway::base(), '/');

        $override = $this->setting('semantic_embedding_url', '');
        if ($override !== '') {
            $override = rtrim($override, '/');
            $isNode = str_contains($override, ':11434')
                || preg_match('~//192\.168\.~', $override)
                || preg_match('~/api/embeddings?$~', $override);
            if (! $isNode) {
                return $override;
            }
        }

        return $gateway;
    }

    /**
     * Resolve the gateway API key the same way QdrantRetriever / NER / HTR do.
     */
    protected function resolveApiKey(): ?string
    {
        return AiServicesSettings::gatewayKey();
    }

    protected function httpJson(string $method, string $url, ?array $body = null, int $timeoutMs = 30000, ?string $key = null): ?array
    {
        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($key !== null && $key !== '') {
            $headers[] = 'Authorization: Bearer ' . $key;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => max(500, $timeoutMs),
            CURLOPT_CONNECTTIMEOUT_MS => max(500, min(3000, $timeoutMs)),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CUSTOMREQUEST  => $method,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($resp === false || $code < 200 || $code >= 300) {
            if ($err) {
                Log::debug("Qdrant index http {$method} {$url}: {$err}");
            }
            return null;
        }
        $decoded = json_decode((string) $resp, true);
        return is_array($decoded) ? $decoded : null;
    }

    protected function setting(string $key, string $default): string
    {
        try {
            $row = DB::table('ahg_settings')->where('setting_key', $key)->value('setting_value');
            if ($row !== null && $row !== '') {
                return (string) $row;
            }
        } catch (Throwable $e) {
            // setting table may not exist
        }
        return $default;
    }
}

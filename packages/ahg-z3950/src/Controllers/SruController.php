<?php

/**
 * SruController - HTTP entry point for the SRU 2.0 server.
 *
 * Routes:
 *   GET /sru?operation=explain
 *   GET /sru?operation=searchRetrieve&query=...&startRecord=&maximumRecords=&recordSchema=
 *
 * Returns SRU 2.0 XML responses. Federated discovery is anonymous; no auth.
 * Responses are CORS-enabled (discovery layers consume them cross-origin) and
 * each searchRetrieve is best-effort logged to library_sru_log (an X-API-Key,
 * if supplied, is logged only as a SHA-256 hint, never the key itself).
 *
 * Copyright (C) 2026 Johan Pieterse - Plain Sailing Information Systems - AGPL-3.0
 */

namespace AhgZ3950\Controllers;

use AhgZ3950\Services\SruService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SruController extends Controller
{
    public function __construct(private SruService $sru)
    {
    }

    public function handle(Request $request): Response
    {
        $operation = (string) $request->query('operation', 'explain');
        // The response states the version actually served (always 2.0); it used
        // to echo whatever the client sent, so ?version=9.9 claimed 9.9.
        $version = SruService::SRU_VERSION;

        return match ($operation) {
            'searchRetrieve' => $this->searchRetrieve($request, $version),
            'explain' => $this->explain($version),
            default => $this->diagnostic('unsupportedOperation', $operation, $version),
        };
    }

    private function searchRetrieve(Request $request, string $version): Response
    {
        $query = (string) $request->query('query', '');
        $startRecord = (int) $request->query('startRecord', 1);
        $maximumRecords = (int) $request->query('maximumRecords', 10);
        $recordSchema = (string) $request->query('recordSchema', 'marcxml');
        $recordPacking = (string) $request->query('recordPacking', 'xml');

        if ($query === '') {
            return $this->diagnostic('mandatoryParameterNotSupplied', 'query', $version);
        }
        if (! SruService::supportsSchema($recordSchema)) {
            return $this->diagnostic('unknownSchemaForRetrieval', $recordSchema, $version);
        }

        $start = microtime(true);
        $result = $this->sru->searchRetrieve($query, $startRecord, $maximumRecords, $recordSchema);
        $durationMs = round((microtime(true) - $start) * 1000, 1);

        $this->logSearch($request, $durationMs, $result['diagnostic'] ?? null);

        if ($result['diagnostic'] !== null) {
            return $this->diagnostic('queryFeatureUnsupported', $result['diagnostic'], $version);
        }

        $body = '<?xml version="1.0" encoding="UTF-8"?>';
        $body .= '<searchRetrieveResponse xmlns="http://docs.oasis-open.org/ns/search-ws/sruResponse">';
        $body .= '<version>' . htmlspecialchars($version, ENT_XML1) . '</version>';
        $body .= '<numberOfRecords>' . (int) $result['count'] . '</numberOfRecords>';
        if (!empty($result['records'])) {
            $body .= '<records>';
            $position = $startRecord;
            foreach ($result['records'] as $marc) {
                $packed = $recordPacking === 'string'
                    ? '<recordData>' . htmlspecialchars($marc, ENT_XML1) . '</recordData>'
                    : '<recordData>' . $marc . '</recordData>';

                $body .= '<record>'
                    . '<recordSchema>' . htmlspecialchars($recordSchema, ENT_XML1) . '</recordSchema>'
                    . '<recordPacking>' . htmlspecialchars($recordPacking, ENT_XML1) . '</recordPacking>'
                    . $packed
                    . '<recordPosition>' . $position . '</recordPosition>'
                    . '</record>';
                $position++;
            }
            $body .= '</records>';
        }
        $body .= '<echoedSearchRetrieveRequest>';
        $body .= '<version>' . htmlspecialchars($version, ENT_XML1) . '</version>';
        $body .= '<query>' . htmlspecialchars($query, ENT_XML1) . '</query>';
        $body .= '<startRecord>' . $startRecord . '</startRecord>';
        $body .= '<maximumRecords>' . $maximumRecords . '</maximumRecords>';
        $body .= '</echoedSearchRetrieveRequest>';
        $body .= '</searchRetrieveResponse>';

        return $this->xml($body);
    }

    private function explain(string $version): Response
    {
        $body = '<?xml version="1.0" encoding="UTF-8"?>';
        $body .= '<explainResponse xmlns="http://docs.oasis-open.org/ns/search-ws/sruResponse">';
        $body .= '<version>' . htmlspecialchars($version, ENT_XML1) . '</version>';
        $body .= '<record>';
        $body .= '<recordSchema>http://explain.z3950.org/dtd/2.0/</recordSchema>';
        $body .= '<recordPacking>xml</recordPacking>';
        $body .= '<recordData>' . $this->sru->explain() . '</recordData>';
        $body .= '</record>';
        $body .= '</explainResponse>';
        return $this->xml($body);
    }

    private function diagnostic(string $code, string $details, string $version): Response
    {
        $body = '<?xml version="1.0" encoding="UTF-8"?>';
        $body .= '<searchRetrieveResponse xmlns="http://docs.oasis-open.org/ns/search-ws/sruResponse">';
        $body .= '<version>' . htmlspecialchars($version, ENT_XML1) . '</version>';
        $body .= '<numberOfRecords>0</numberOfRecords>';
        $body .= '<diagnostics><diagnostic xmlns="http://docs.oasis-open.org/ns/search-ws/diagnostic">';
        // SRU diagnostics are numbered (info:srw/diagnostic/1/N); the names
        // used in this controller map onto the standard list.
        $number = [
            'unsupportedOperation' => 4,
            'mandatoryParameterNotSupplied' => 7,
            'queryFeatureUnsupported' => 10, // only raised for CQL parse errors: "Query syntax error"
            'unknownSchemaForRetrieval' => 66,
        ][$code] ?? 1;
        $message = [
            'unknownSchemaForRetrieval' => 'Unknown schema for retrieval',
        ][$code] ?? $code;
        $body .= '<uri>info:srw/diagnostic/1/' . $number . '</uri>';
        $body .= '<details>' . htmlspecialchars($details, ENT_XML1) . '</details>';
        $body .= '<message>' . htmlspecialchars($message, ENT_XML1) . '</message>';
        $body .= '</diagnostic></diagnostics>';
        $body .= '</searchRetrieveResponse>';
        return $this->xml($body);
    }

    /** XML response with CORS headers (discovery layers consume cross-origin). */
    private function xml(string $body): Response
    {
        return response($body, 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'X-API-Key, Content-Type');
    }

    /**
     * Best-effort searchRetrieve request log (never breaks the response; the
     * library_sru_log table lives in ahg-library and may not exist yet). An
     * X-API-Key, if supplied, is stored only as a SHA-256 prefix.
     */
    private function logSearch(Request $request, float $durationMs, ?string $error): void
    {
        try {
            if (! Schema::hasTable('library_sru_log')) {
                return;
            }
            $apiKey = (string) ($request->header('X-API-Key') ?? $request->query('api_key', ''));
            DB::table('library_sru_log')->insert([
                'query' => mb_substr((string) $request->query('query', ''), 0, 2000),
                'cql_query' => mb_substr($this->sru->lastCql, 0, 2000),
                'result_count' => max(0, $this->sru->lastResultCount),
                'duration_ms' => $durationMs,
                'error' => $error !== null ? mb_substr($error, 0, 2000) : null,
                'remote_addr' => $request->ip(),
                'api_key_hint' => $apiKey !== '' ? substr(hash('sha256', $apiKey), 0, 16) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::debug('[ahg-z3950] SRU log insert skipped: ' . $e->getMessage());
        }
    }
}

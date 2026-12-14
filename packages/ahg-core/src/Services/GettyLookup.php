<?php

namespace AhgCore\Services;

/**
 * Name search in the Getty vocabularies (AAT, ULAN, TGN), best match first.
 *
 * Uses the Getty's own reconciliation service. The SPARQL address Heratio used
 * before (vocab.getty.edu/sparql.json) answered 404 by December 2026, so every
 * lookup came back empty.
 */
class GettyLookup
{
    public const ENDPOINT = 'https://services.getty.edu/vocab/reconcile/';

    public function __construct(private SsrfGuard $http) {}

    /**
     * @param  string  $vocabulary  aat, ulan or tgn
     * @return list<array{id:string,uri:string,label:string,score:float}>
     *
     * @throws \RuntimeException when the service does not answer
     */
    public function search(string $vocabulary, string $query, int $limit = 10): array
    {
        $response = $this->http->http(self::ENDPOINT)->timeout(10)->acceptJson()->get(self::ENDPOINT, [
            'queries' => json_encode(['q0' => ['query' => $query, 'type' => '/'.$vocabulary, 'limit' => $limit]]),
        ]);
        if (! $response->successful()) {
            throw new \RuntimeException('Getty lookup answered '.$response->status());
        }

        $out = [];
        foreach ((array) $response->json('q0.result', []) as $r) {
            $id = basename((string) ($r['id'] ?? ''));
            if ($id === '' || ! ctype_digit($id)) {
                continue;
            }
            $out[] = ['id' => $id, 'uri' => 'http://vocab.getty.edu/'.$vocabulary.'/'.$id,
                'label' => (string) ($r['name'] ?? $id), 'score' => (float) ($r['score'] ?? 0)];
        }

        return array_slice($out, 0, $limit);
    }
}

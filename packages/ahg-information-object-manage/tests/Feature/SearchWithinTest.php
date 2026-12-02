<?php

/**
 * SearchWithinTest - the record page's "Search within" box sends its term as
 * subquery to /informationobject/browse; the redirect to GLAM browse must carry
 * it as query (the only search parameter GLAM browse reads), or the term is lost.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use Tests\TestCase;

class SearchWithinTest extends TestCase
{
    private function redirectQuery(string $qs): array
    {
        $res = $this->get('/informationobject/browse?'.$qs);
        $res->assertRedirect();
        $url = $res->headers->get('Location');
        $this->assertStringContainsString('/glam/browse', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        return $q;
    }

    public function test_search_within_term_reaches_glam_browse_as_query(): void
    {
        $q = $this->redirectQuery('collection=5&subquery=pretoria&sort=alphabetic&view=card');

        $this->assertSame('pretoria', $q['query'] ?? null);
        $this->assertSame('5', $q['ancestor'] ?? null);
        $this->assertArrayNotHasKey('subquery', $q);
        $this->assertArrayNotHasKey('collection', $q);
        $this->assertSame('alphabetic', $q['sort'] ?? null);   // the other parameters pass through unchanged
        $this->assertSame('card', $q['view'] ?? null);
    }

    public function test_an_explicit_query_wins_over_subquery(): void
    {
        $q = $this->redirectQuery('collection=5&query=smuts&subquery=pretoria');

        $this->assertSame('smuts', $q['query'] ?? null);
        $this->assertArrayNotHasKey('subquery', $q);
    }

    public function test_a_browse_without_subquery_is_unchanged(): void
    {
        $q = $this->redirectQuery('collection=5&topLod=0');

        $this->assertArrayNotHasKey('query', $q);
        $this->assertSame('0', $q['topLevel'] ?? null);
    }
}

<?php

namespace Tests\Feature;

use Database\Factories\InformationObjectFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MintsApiAdmin;
use Tests\TestCase;

/**
 * QA tick lists 14 and 15: every screen opens, and every link on it that
 * points inside the application opens too (no 404 or 500 behind a button).
 * Links are followed once each across all screens.
 */
class HeritageScreenLinksTest extends TestCase
{
    use DatabaseTransactions;
    use MintsApiAdmin;

    private array $seen = [];

    private array $broken = [];

    private function fixtures(): array
    {
        $io = InformationObjectFactory::new()->withI18n(['title' => 'QA link record'])->create();
        $slug = 'qa-link-'.uniqid();
        DB::table('slug')->updateOrInsert(['object_id' => $io->id], ['slug' => $slug]);
        $asset = (int) DB::table('heritage_asset')->insertGetId(['information_object_id' => $io->id, 'recognition_status' => 'recognised', 'current_carrying_amount' => 100, 'initial_carrying_amount' => 100, 'created_at' => now()]);
        $valuer = (int) DB::table('ahg_valuer')->insertGetId(['name' => 'QA Valuer', 'active' => 1, 'created_at' => now()]);
        $rule = (int) (DB::table('heritage_compliance_rule')->value('id') ?? 0);
        $standard = (int) (DB::table('heritage_accounting_standard')->value('id') ?? 0);
        $region = (string) DB::table('heritage_regional_config')->value('region_code');
        $period = (int) (DB::table('heritage_timeline_period')->value('id') ?? 0);
        $contributor = (int) DB::table('heritage_contributor')->insertGetId(['email' => uniqid('qa', true).'@example.test', 'display_name' => 'QA Contributor', 'password_hash' => 'x', 'is_active' => 1, 'created_at' => now()]);
        $type = (int) DB::table('heritage_contribution_type')->value('id');
        $contribution = (int) DB::table('heritage_contribution')->insertGetId(['contributor_id' => $contributor, 'information_object_id' => $io->id, 'contribution_type_id' => $type, 'content' => '{"text":"QA"}', 'status' => 'pending', 'created_at' => now()]);
        $node = (int) DB::table('heritage_entity_graph_node')->insertGetId(['entity_type' => 'person', 'canonical_value' => 'QA Link Person', 'normalized_value' => 'qa link person', 'occurrence_count' => 1]);
        DB::table('heritage_entity_graph_object')->insert(['node_id' => $node, 'object_id' => $io->id, 'mention_count' => 1, 'confidence' => 0.9]);

        return compact('io', 'slug', 'asset', 'valuer', 'rule', 'standard', 'region', 'period', 'contributor', 'contribution', 'node');
    }

    private function follow(string $from, string $html): void
    {
        preg_match_all('/<a\b[^>]*\bhref="([^"#][^"]*)"/i', $html, $m);
        foreach ($m[1] as $href) {
            $href = html_entity_decode($href);
            $parts = parse_url($href);
            $host = $parts['host'] ?? null;
            if (($host && $host !== parse_url(config('app.url'), PHP_URL_HOST) && $host !== 'localhost') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'javascript:')) {
                continue;
            }
            $path = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
            if (str_starts_with($path, '?')) {
                $path = parse_url($from, PHP_URL_PATH).$path;
            }
            // Theme chrome (static pages, help articles and the language switch,
            // which the test database does not seed) and URL templates inside
            // scripts are not this package's links.
            if (isset($this->seen[$path]) || preg_match('#/(logout|heritage/logout)\b|^/(about|privacy|terms|help/article)\b|sf_culture=|\'\+#', $path)) {
                continue;
            }
            $this->seen[$path] = true;
            $status = $this->get($path)->getStatusCode();
            if ($status >= 400 && $status !== 403) {
                $this->broken[] = "$status $path (linked from $from)";
            }
        }
    }

    public function test_every_screen_opens_and_its_links_resolve(): void
    {
        $this->actingAs(\AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id));
        $f = $this->fixtures();
        $screens = [
            '/admin/heritage/oci', '/admin/heritage/oci/create', '/admin/heritage/valuers', '/admin/heritage/valuers/create', '/admin/heritage/valuers/'.$f['valuer'].'/edit',
            '/grap/national-treasury-report', '/heritage', '/heritage/index', '/heritage/access/request/'.$f['slug'],
            '/heritage/accounting', '/heritage/accounting/add', '/heritage/accounting/add-impairment/'.$f['asset'], '/heritage/accounting/add-journal/'.$f['asset'],
            '/heritage/accounting/add-movement/'.$f['asset'], '/heritage/accounting/add-valuation/'.$f['asset'], '/heritage/accounting/browse',
            '/heritage/accounting/settings', '/heritage/accounting/'.$f['asset'], '/heritage/accounting/'.$f['asset'].'/edit',
            '/heritage/admin', '/heritage/admin/access-requests', '/heritage/admin/config', '/heritage/admin/embargoes', '/heritage/admin/featured-collections',
            '/heritage/admin/features', '/heritage/admin/hero-slides', '/heritage/admin/popia', '/heritage/admin/users',
            '/heritage/analytics', '/heritage/analytics/alerts', '/heritage/analytics/content', '/heritage/analytics/search',
            '/heritage/collections', '/heritage/contribute/'.$f['slug'], '/heritage/contributor/profile', '/heritage/contributor/'.$f['contributor'],
            '/heritage/custodian', '/heritage/custodian/batch', '/heritage/custodian/history', '/heritage/custodian/item/'.$f['io']->id, '/heritage/custodian/'.$f['slug'],
            '/heritage/entity/'.$f['node'], '/heritage/entity/person/QA%20Link%20Person', '/heritage/error', '/heritage/grap', '/heritage/grap/batch-check',
            '/heritage/grap/check/'.$f['asset'], '/heritage/grap/national-treasury-report', '/heritage/graph', '/heritage/hadmin', '/heritage/hadmin/regions',
'/heritage/hadmin/rule/add', '/heritage/hadmin/rules', '/heritage/hadmin/standard/add', '/heritage/hadmin/standards',
            '/heritage/leaderboard', '/heritage/my/access-requests', '/heritage/my/contributions', '/heritage/register', '/heritage/reports',
            '/heritage/reports/asset-register', '/heritage/reports/movement', '/heritage/reports/roll-forward', '/heritage/reports/valuation',
            '/heritage/review', '/heritage/review-queue', '/heritage/review/'.$f['contribution'], '/heritage/search', '/heritage/search?q=QA', '/heritage/search-error',
            '/heritage/timeline',
            // display (list 15)
            '/glam', '/glam/browse', '/glam/browse?type=museum', '/glam/browse-embedded', '/glam/bulkSetType', '/glam/fields', '/glam/levels', '/glam/print', '/glam/profiles',
            '/glam/settings', '/glam/treeview', '/explore/'.$f['slug'],
        ];
        if ($f['rule']) {
            $screens[] = '/heritage/hadmin/rule/'.$f['rule'].'/edit';
        }
        if ($f['standard']) {
            $screens[] = '/heritage/hadmin/standard/'.$f['standard'].'/edit';
        }
        if ($f['region'] !== '') {
            $screens[] = '/heritage/hadmin/region/'.$f['region'];
        }
        if ($f['period']) {
            $screens[] = '/heritage/timeline/'.$f['period'];
        }

        foreach ($screens as $url) {
            $this->seen[$url] = true;
            $res = $this->get($url);
            $status = $res->getStatusCode();
            if ($status >= 400) {
                $this->broken[] = "$status $url (screen)";
                continue;
            }
            if ($status === 200 && str_contains((string) $res->headers->get('Content-Type'), 'html')) {
                $this->follow($url, (string) $res->getContent());
            }
        }

        $this->assertSame([], $this->broken, implode("\n", $this->broken));
        $this->assertGreaterThan(150, count($this->seen), 'links followed');
    }
}

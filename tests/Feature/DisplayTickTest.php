<?php

/**
 * DisplayTickTest - the Display tick-list: a search survives every link on the
 * browse page, each filter narrows, the user's own browse settings are kept and
 * obeyed, saved searches come back, and setting object types reaches the records.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AhgSettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DisplayTickTest extends TestCase
{
    use DatabaseTransactions;

    private string $w;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
        $this->w = 'zzdt'.substr(uniqid(), -7);
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'ahg_display_count_cache_ttl'], ['setting_value' => '0']);
        AhgSettingsService::clearCache();
    }

    protected function tearDown(): void
    {
        AhgSettingsService::clearCache();
        parent::tearDown();
    }

    private function object(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(string $title, array $io = [], array $i18n = [], string $culture = 'en'): int
    {
        $id = $this->object('QubitInformationObject');
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert($io + ['id' => $id, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert($i18n + ['id' => $id, 'culture' => $culture, 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'dtt-'.$id]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);

        return $id;
    }

    private function term(int $taxonomy, string $name): int
    {
        $id = $this->object('QubitTerm');
        DB::table('term')->insert(['id' => $id, 'taxonomy_id' => $taxonomy, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name]);

        return $id;
    }

    private function hits(string $qs): int
    {
        $html = $this->get('/glam/browse?type=all&topLevel=0&'.$qs)->assertOk()->getContent();

        return preg_match('/Showing ([\d,]+) results/', $html, $m) ? (int) str_replace(',', '', $m[1]) : 0;
    }

    private function admin()
    {
        $id = $this->object('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => 'Tick admin']);
        DB::table('user')->insert(['id' => $id, 'username' => 'dtt-'.$id, 'email' => uniqid('dtt-', true).'@example.test', 'password_hash' => 'x', 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        \Illuminate\Support\Facades\Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    public function test_every_link_and_form_keeps_the_search(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->record("{$this->w} {$i}");
        }
        $title = 'title='.$this->w;
        $html = $this->get("/glam/browse?type=all&limit=10&query={$this->w}&{$title}&rangeType=exact&startDate=&sq[]={$this->w}&so[]=and&sf[]=&view=card")->assertOk()->getContent();

        preg_match_all('#href="([^"]*/glam/browse\?[^"]*)"#', $html, $m);
        $links = array_map('html_entity_decode', $m[1]);
        $pages = array_values(array_filter($links, fn ($u) => str_contains($u, 'page=2')));
        $this->assertNotEmpty($pages);
        foreach (['page=2', 'view=grid', 'limit=50', 'sort=identifier', 'sortDir=desc', 'topLevel=1'] as $want) {
            $hit = array_values(array_filter($links, fn ($u) => str_contains($u, $want) && ! str_contains($u, 'view=graph')));
            $this->assertNotEmpty($hit, $want);
            parse_str(parse_url($hit[0], PHP_URL_QUERY), $q);
            $this->assertSame([$this->w, $this->w, [$this->w], ['']], [$q['query'] ?? null, $q['title'] ?? null, $q['sq'] ?? null, $q['sf'] ?? null], $want);
        }
        $this->get($pages[0])->assertOk()->assertSee('Showing 12 results')->assertSee('Results 11 to 12 of 12');
        $this->assertStringContainsString('name="sq[]" value="'.$this->w.'"', $html, 'the search box form carries the criteria');
        $this->assertStringNotContainsString('sort=relevance', $pages[0], 'an unchosen sort does not travel');
        // Each field has a chip that drops only that field.
        $this->assertMatchesRegularExpression('#Title: '.$this->w.'#', $html);
    }

    public function test_each_filter_narrows_the_list(): void
    {
        $w = $this->w;
        $a = $this->record("{$w} alpha", ['identifier' => "{$w}-ID1"], [
            'scope_and_content' => "{$w} scope", 'extent_and_medium' => "{$w} extent", 'archival_history' => "{$w} history", 'acquisition' => "{$w} gift"]);
        $b = $this->record("{$w} beta", ['identifier' => 'other']);
        foreach ([35 => 'subjectSearch', 42 => 'placeSearch', 78 => 'genreSearch'] as $tax => $param) {
            $t = $this->term($tax, "{$w} term{$tax}");
            DB::table('object_term_relation')->insert(['id' => $this->object('QubitObjectTermRelation'), 'object_id' => $a, 'term_id' => $t]);
            $this->assertSame(1, $this->hits("{$param}={$w}+term{$tax}"), $param);
            $this->assertSame(1, $this->hits("sq[]={$w}+term{$tax}&sf[]={$param}"), "criterion {$param}");
        }
        $actor = $this->object('QubitActor');
        DB::table('actor')->insert(['id' => $actor, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $actor, 'culture' => 'en', 'authorized_form_of_name' => "{$w} maker"]);
        $event = fn (int $o, array $r) => DB::table('event')->insert($r + ['id' => $this->object('QubitEvent'), 'object_id' => $o, 'type_id' => 111, 'source_culture' => 'en']);
        $event($a, ['actor_id' => $actor, 'start_date' => '1901-02-03', 'end_date' => '1903-04-05']);
        $event($b, []);

        foreach (['title' => "{$w}+alpha", 'identifier' => "{$w}-ID1", 'referenceCode' => "{$w}-ID1", 'scopeAndContent' => "{$w}+scope",
            'extentAndMedium' => "{$w}+extent", 'archivalHistory' => "{$w}+history", 'acquisition' => "{$w}+gift", 'creatorSearch' => "{$w}+maker"] as $p => $v) {
            $this->assertSame(1, $this->hits("{$p}={$v}"), $p);
            $this->assertSame(1, $this->hits("sq[]={$v}&sf[]={$p}"), "criterion {$p}");
            $this->assertSame(0, $this->hits("{$p}={$v}&title={$w}+beta".($p === 'title' ? '&identifier=nothing' : '')), "{$p} combined");
        }

        // Dates: overlap or contained; an undated event belongs to no period; nonsense is ignored.
        $this->assertSame(1, $this->hits("title={$w}&startDate=1902-01-01&endDate=1902-12-31"));
        $this->assertSame(0, $this->hits("title={$w}&startDate=1902-01-01&endDate=1902-12-31&rangeType=exact"));
        $this->assertSame(1, $this->hits("title={$w}&startDate=1901-01-01&endDate=1903-12-31&rangeType=exact"));
        $this->assertSame(0, $this->hits("title={$w}&startDate=1950-01-01"));
        $this->assertSame(2, $this->hits("title={$w}&startDate=nonsense"));

        // With and without digital objects.
        DB::table('digital_object')->insert(['id' => $this->object('QubitDigitalObject'), 'object_id' => $a, 'name' => 'x.jpg', 'path' => '/uploads/r/', 'mime_type' => 'image/jpeg']);
        $this->assertSame([1, 1, 2], [$this->hits("title={$w}&hasDigital=1"), $this->hits("title={$w}&hasDigital=0"), $this->hits("title={$w}&hasDigital=")]);

        // A book is found by its ISBN, which the library form labels ISBN / ISSN.
        DB::table('library_item')->insert(['information_object_id' => $b, 'isbn' => "{$w}isbn"]);
        $this->assertSame(1, $this->hits("sq[]={$w}isbn&sf[]=referenceCode"));
        $this->assertSame(1, $this->hits("referenceCode={$w}isbn"));
    }

    public function test_titles_are_escaped_once(): void
    {
        $this->record("{$this->w} Smith & Sons");
        foreach (['card', 'grid', 'table', 'full', 'tile'] as $view) {
            $this->get("/glam/browse?type=all&title={$this->w}&view={$view}")->assertOk()
                ->assertSee('Smith &amp; Sons', false)->assertDontSee('&amp;amp;', false);
        }
    }

    public function test_browse_settings_are_saved_and_obeyed(): void
    {
        $user = $this->admin();
        $this->actingAs($user);
        DB::table('user_browse_settings')->where('user_id', $user->id)->delete();
        $this->postJson('/glam/resetBrowseSettings')->assertJson(['success' => true]); // nothing saved is not a failure

        $form = ['default_view' => 'grid', 'items_per_page' => 10, 'default_sort_field' => 'identifier', 'default_sort_direction' => 'desc', 'remember_filters' => 1];
        $this->post('/glam/settings', $form)->assertRedirect(route('glam.browse.settings'));
        $page = $this->get('/glam/settings')->assertOk()->assertSee('Browse settings saved')->getContent();
        foreach (['grid', '10', 'identifier', 'desc'] as $v) {
            $this->assertMatchesRegularExpression('/<option value="'.$v.'"\s+selected/', $page, $v);
        }
        $this->assertMatchesRegularExpression('/id="remember_filters"[^>]*checked/s', $page);
        $this->assertDoesNotMatchRegularExpression('/id="show_facets"[^>]*checked/s', $page);
        $this->post('/glam/settings', ['default_view' => 'nope'] + $form)->assertSessionHasErrors('default_view');

        for ($i = 1; $i < 13; $i++) {
            $this->record("{$this->w} {$i}", ['identifier' => sprintf('%s-%02d', $this->w, $i)]);
        }
        $list = $this->get("/glam/browse?type=all&title={$this->w}")->assertOk()->assertSee('10/page')->assertSee('Sort: Identifier')->assertSee('Descending')
            ->assertSee('grid-img-wrapper"', false)->getContent();
        $this->assertLessThan(strpos($list, $this->w.' 3'), strpos($list, $this->w.' 12'), 'identifier, descending');
        $this->assertStringNotContainsString('id="facetType"', $this->get("/glam/browse?type=all&title={$this->w}")->getContent());

        // The bare page goes back to the last filters; Clear all is remembered as clear.
        $to = $this->get('/glam/browse')->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString('title='.$this->w, $to);
        $this->get('/glam/browse?type=all')->assertOk();
        $this->assertStringEndsWith('/glam/browse?type=all', $this->get('/glam/browse')->headers->get('Location'));

        $this->postJson('/glam/resetBrowseSettings')->assertJson(['success' => true]);
        $this->get('/glam/browse')->assertOk()->assertSee('id="facetType"', false);
    }

    public function test_a_saved_search_is_listed_and_runs_again(): void
    {
        $user = $this->admin();
        $this->actingAs($user);
        $rid = DB::table('research_researcher')->where('user_id', $user->id)->value('id')
            ?: DB::table('research_researcher')->insertGetId(['user_id' => $user->id, 'first_name' => 'T', 'last_name' => 'T', 'email' => 't@example.test', 'status' => 'approved']);
        $this->record("{$this->w} saved");
        $qs = "type=all&title={$this->w}";
        $this->postJson('/research/saved-searches', ['name' => "Mine {$this->w}", 'search_params' => $qs])->assertJson(['success' => true]);
        $this->postJson('/research/saved-searches', ['name' => '', 'search_params' => $qs])->assertStatus(422);

        $this->get('/glam/browse?type=all')->assertOk()->assertSee("Mine {$this->w}")->assertSee(e('/glam/browse?'.$qs), false);
        $id = DB::table('research_saved_search')->where('researcher_id', $rid)->where('name', "Mine {$this->w}")->value('id');
        $to = $this->get("/research/saved-searches/{$id}/run")->assertRedirect()->headers->get('Location');
        $this->assertStringEndsWith('/glam/browse?'.$qs, $to);
        $this->get($to)->assertSee('Showing 1 results');
    }

    public function test_a_public_saved_search_opens_for_anyone_until_made_private(): void
    {
        $this->actingAs($owner = $this->admin());
        $researcher = fn ($u) => DB::table('research_researcher')->insertGetId(['user_id' => $u->id, 'first_name' => 'T', 'last_name' => 'T', 'email' => $u->email, 'status' => 'approved']);
        $researcher($owner);
        $this->record("{$this->w} shared");
        $hidden = $this->record("{$this->w} draft");
        DB::table('status')->where('object_id', $hidden)->update(['status_id' => 159]);
        $save = fn (int $public) => $this->postJson('/research/saved-searches', ['name' => "S{$public}", 'search_params' => "type=all&title={$this->w}", 'is_public' => $public])->assertJson(['success' => true])->json('share_url');
        $this->assertNull($save(0));
        $private = route('research.savedSearches.run', DB::table('research_saved_search')->where('name', 'S0')->max('id'));
        $url = $save(1);
        $this->get('/research/savedSearches')->assertOk()->assertSee($url)->assertDontSee($private);

        auth()->logout();
        $this->get($private)->assertRedirect(route('login'));
        $to = $this->get($url)->assertRedirect()->headers->get('Location');
        $this->get($to)->assertOk()->assertSee('Showing 1 results')->assertDontSee("{$this->w} draft");

        // Another researcher can open it, not change it.
        $this->actingAs($other = $this->admin());
        $researcher($other);
        $this->get($private)->assertNotFound();
        $toggle = str_replace('/run', '/public', $url);
        $this->post($toggle)->assertNotFound();

        $this->actingAs($owner);
        $this->post($toggle)->assertRedirect();
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_print_and_csv_hold_the_same_records_as_the_list(): void
    {
        $this->actingAs($this->admin());
        $repo = $this->object('QubitRepository');
        DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $repo, 'culture' => 'en', 'authorized_form_of_name' => "{$this->w} Archive"]);
        DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);
        $this->record("{$this->w} one", ['identifier' => 'csv-1', 'repository_id' => $repo]);
        $this->record("{$this->w} two", ['identifier' => 'csv-2']);
        $this->get("/glam/print?type=all&title={$this->w}")->assertOk()->assertSee("{$this->w} one")->assertSee("{$this->w} two")->assertSee('window.print()', false);

        foreach (['en', 'af'] as $locale) { // an untranslated record keeps its title in another language
            app()->setLocale($locale);
            session(['locale' => $locale]);
            $csv = $this->withSession(['locale' => $locale])->get("/glam/exportCsv?type=all&title={$this->w}")->assertOk()->streamedContent();
            $rows = array_map('str_getcsv', array_filter(explode("\n", $csv)));
            $this->assertCount(3, $rows, $locale);
            $this->assertStringContainsString("{$this->w} one", $csv, $locale);
            $this->assertStringContainsString("{$this->w} Archive", $csv, $locale);
        }
    }

    public function test_object_types_are_set_on_the_collection_and_everything_below(): void
    {
        $this->actingAs($this->admin());
        $top = $this->record("{$this->w} top");
        $child = $this->record("{$this->w} child", ['parent_id' => $top]);
        $type = fn (int $id) => DB::table('display_object_config')->where('object_id', $id)->value('object_type');

        $this->get('/glam/bulkSetType')->assertOk()->assertSee("{$this->w} top")->assertSee('value="museum"', false);
        $this->post('/glam/bulkSetType', ['collection_id' => $top])->assertSessionHasErrors('type');
        $this->post('/glam/bulkSetType', ['collection_id' => $top, 'type' => 'museum'])->assertRedirect(route('glam.index'))->assertSessionHas('success');
        $this->assertSame(['museum', 'museum'], [$type($top), $type($child)]);

        $this->post('/glam/changeType', ['id' => $child, 'type' => 'library']);
        $this->post('/glam/changeType', ['id' => $child, 'type' => 'nonsense'])->assertSessionHas('error');
        $this->assertSame(['museum', 'library'], [$type($top), $type($child)]);
        $this->post('/glam/setType', ['object_id' => $top, 'type' => 'gallery', 'recursive' => 1]);
        $this->assertSame(['gallery', 'gallery'], [$type($top), $type($child)]);
        $this->post('/glam/setType', ['object_id' => $top, 'type' => 'nonsense'])->assertSessionHas('error');
        $this->assertSame('gallery', $type($top));

        foreach (['setType', 'changeType', 'assignProfile'] as $write) {
            $this->assertContains($this->get("/glam/{$write}?object_id={$top}&id={$top}&type=dam")->status(), [404, 405], $write);
        }
        $this->assertSame('gallery', $type($top));
    }

    public function test_admin_pages_open_and_old_addresses_lead_somewhere(): void
    {
        $this->actingAs($this->admin());
        $this->get('/glam')->assertOk();
        foreach (['profiles', 'fields', 'levels', 'bulkSetType', 'settings'] as $p) {
            $this->get("/glam/{$p}")->assertOk()->assertSee(route('glam.index'), false);
        }
        foreach (DB::table('display_level')->distinct()->pluck('domain') as $domain) {
            $n = DB::table('display_level')->where('domain', $domain)->count();
            $this->get("/glam/levels?domain={$domain}")->assertOk()->assertSee('<span class="badge bg-primary ms-2">'.$n.'</span>', false);
        }
        $this->get('/glam/reindex')->assertRedirect(route('glam.index'));
        $this->assertStringContainsString('query=boat', $this->get('/glam/search?query=boat')->headers->get('Location'));
        $this->assertStringContainsString('topLevel=1', $this->get('/glam/treeview')->headers->get('Location'));
        $this->get('/glam/browseAjax?type=all')->assertOk()->assertSee('results');
    }

    public function test_a_record_without_an_address_is_shown_to_administrators_and_fixed(): void
    {
        $id = $this->record("{$this->w} broken");
        DB::table('slug')->where('object_id', $id)->delete();
        $url = "/glam/browse?type=all&title={$this->w}";
        $this->get($url)->assertOk()->assertDontSee('name="object_id"', false);
        $this->actingAs($this->admin());
        $this->get($url)->assertOk()->assertSee('name="object_id" value="'.$id.'"', false);
        $this->post(route('admin.fix-missing-slug'), ['object_id' => $id])->assertRedirect();
        $this->assertNotNull(DB::table('slug')->where('object_id', $id)->value('slug'));
        $this->get($url)->assertDontSee('name="object_id"', false);
    }

    public function test_a_profile_is_assigned_and_results_are_cited(): void
    {
        $this->actingAs($this->admin());
        $id = $this->record("{$this->w} cited");
        $profile = (int) DB::table('display_profile')->value('id') ?: (int) DB::table('display_profile')->insertGetId(['code' => $this->w, 'domain' => 'archive']);
        $this->post('/glam/assignProfile', ['object_id' => $id, 'profile_id' => $profile, 'primary' => 1])->assertSessionHas('success');
        $this->assertTrue(DB::table('display_object_profile')->where(['object_id' => $id, 'profile_id' => $profile])->exists());
        $this->getJson('/glam/getBrowseSettings')->assertOk()->assertJsonPath('settings.items_per_page', 30);

        $res = $this->post(route('results.cite.browse'), ['params' => ['type' => 'all', 'title' => $this->w]]);
        $res->assertRedirect();
        $this->get($res->headers->get('Location'))->assertOk()->assertSee($this->w);
    }
}

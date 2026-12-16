<?php

/*
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\FillsRenderedForms;
use Tests\TestCase;

/** Tick list 01: the gallery screens around the artwork form (artists, browse, valuations, reports, dashboard). */
class GalleryScreensTickTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'gst-'.$id, 'email' => uniqid('gst-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        $this->admin = User::findOrFail($id);
    }

    private function web()
    {
        return $this->actingAs($this->admin)->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function html(string $url): string
    {
        return (string) preg_replace('#<script\b.*?</script>#is', '', $this->web()->get($url)->assertOk()->getContent());
    }

    private function artwork(string $title, array $extra = []): array
    {
        $this->web()->post('/gallery/store', $extra + ['title' => $title, 'saveAnyway' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');

        return [$id, (string) DB::table('slug')->where('object_id', $id)->value('slug')];
    }

    private function actor(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-actor-'.$id]);

        return $id;
    }

    /** Every link inside the page's own content (#main-column) opens. */
    private function assertContentLinksOpen(string $url): array
    {
        $doc = new \DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$this->html($url));
        libxml_clear_errors();
        $xp = new \DOMXPath($doc);
        $root = $xp->query('//*[@id="main-column"]')->item(0) ?? $xp->query('//main')->item(0);
        $this->assertNotNull($root, 'content area of '.$url);
        $links = [];
        foreach ($xp->query('.//a[@href]|//*[@id="sidebar"]//a[@href]', $root) as $a) {
            $href = preg_replace('#^'.preg_quote(url('/'), '#').'#', '', $a->getAttribute('href'));
            if (str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
                $links[strtok($href, '#')] = trim($a->textContent);
            }
        }
        foreach ($links as $href => $text) {
            $res = $this->web()->get($href);
            $this->assertContains($res->getStatusCode(), [200, 302], $url.' -> '.$href.' ('.$text.')');
            if ($res->isRedirect()) {
                $this->assertStringNotContainsString('/login', (string) $res->headers->get('Location'), $href);
                $this->web()->followingRedirects()->get($href)->assertOk();
            }
        }

        return $links;
    }

    public function test_artist_create_saves_every_field_and_the_page_shows_them(): void
    {
        $actor = $this->actor('QA authority');
        $form = $this->formFromHtml($this->html('/gallery/artists/create'), '/gallery/artists/store', 'QA');
        $data = array_merge($form['fields'], ['actor_id' => (string) $actor, 'birth_date' => '1901-02-03', 'death_date' => '1980-04-05', 'represented' => '1', 'is_active' => '1',
            'website' => 'https://qa-artist.example.test', 'phone' => '+27 11 555 0101']);
        $this->assertCount(25, $data, 'all inputs of the form: '.implode(', ', array_keys($data)));

        $res = $this->web()->post('/gallery/artists/store', $data)->assertSessionHasNoErrors();
        $row = DB::table('gallery_artist')->where('display_name', $data['display_name'])->first();
        $this->assertNotNull($row);
        foreach ($data as $col => $value) {
            $this->assertSame((string) $value, (string) $row->{$col}, $col);
        }
        $res->assertRedirect(route('gallery.artists.show', $row->id));
        $page = $this->web()->followingRedirects()->get(route('gallery.artists.show', $row->id))->getContent();
        $type = \AhgCore\Support\DropdownOptions::resolve('artist_type', [])[$data['artist_type']];
        foreach (array_merge(array_diff_key($data, array_flip(['actor_id', 'represented', 'is_active', 'artist_type'])), [$type, 'QA authority', 'Represented by the gallery']) as $k => $shown) {
            $this->assertStringContainsString(e($shown), $page, $k.' shown');
        }
        $this->assertStringContainsString('/actor/qa-actor-'.$actor, $page);
        $this->assertStringContainsString('href="mailto:'.$data['email'].'"', $page);
        $this->assertStringContainsString('href="https://qa-artist.example.test"', $page);
        $this->assertContentLinksOpen('/gallery/artists/'.$row->id);
        $this->assertContentLinksOpen('/gallery/artists/create');

        // Success message once; unticked Active saves off through the hidden 0.
        $html = $this->web()->followingRedirects()->post('/gallery/artists/store', ['display_name' => 'QA inactive', 'is_active' => '0'])->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('#class="alert alert-success#', $html), 'one success message');
        $this->assertSame(0, (int) DB::table('gallery_artist')->where('display_name', 'QA inactive')->value('is_active'));
    }

    public function test_artist_edit_reloads_each_value_changes_alone_clears_and_can_be_undone(): void
    {
        $fill = fn (string $seed) => array_merge($this->formFromHtml($this->html('/gallery/artists/create'), '/gallery/artists/store', $seed)['fields'], [
            'actor_id' => (string) $this->actor($seed.' authority'), 'birth_date' => '1901-02-03', 'death_date' => '1980-04-05', 'represented' => '1', 'is_active' => '1']);
        $data = $fill('QA');
        $this->web()->post('/gallery/artists/store', $data)->assertSessionHasNoErrors();
        $id = (int) DB::table('gallery_artist')->where('display_name', $data['display_name'])->value('id');
        $this->assertStringContainsString('/gallery/artists/'.$id.'/edit', $this->html('/gallery/artists/'.$id), 'Edit button');
        $read = fn () => $this->formFromHtml($this->html("/gallery/artists/$id/edit"), '/gallery/artists/'.$id, 'X', true)['fields'];
        $this->assertEquals($data, $read(), 'every value reloads');

        $types = array_map('strval', array_keys(\AhgCore\Support\DropdownOptions::resolve('artist_type', [])));
        $changes = array_merge($fill('QB'), ['birth_date' => '1902-01-01', 'death_date' => '1990-01-01', 'represented' => '0', 'is_active' => '0', 'artist_type' => $types[0]]);
        $this->assertNotSame($data['artist_type'], $changes['artist_type']);
        foreach ($changes as $name => $new) {
            $before = $read();
            $this->web()->put('/gallery/artists/'.$id, [$name => $new] + $before)->assertRedirect(route('gallery.artists.show', $id))->assertSessionHasNoErrors();
            $this->assertEquals(array_merge($before, [$name => $new]), $read(), $name.' changed alone');
        }

        // Made inactive: hidden from visitors, still found by staff.
        $list = '/gallery/artists?subquery='.urlencode($changes['display_name']);
        $this->assertStringContainsString('/gallery/artists/'.$id, $this->html($list));
        $this->assertStringContainsString('Inactive', $this->html($list));

        $blank = array_fill_keys(array_diff(array_keys($data), ['display_name', 'sort_name', 'represented', 'is_active']), '');
        $this->web()->put('/gallery/artists/'.$id, $blank + $read())->assertSessionHasNoErrors();
        $this->assertEquals($blank, array_intersect_key($read(), $blank), 'cleared fields stay empty');
        $this->web()->put('/gallery/artists/'.$id, ['sort_name' => ''] + $read())->assertSessionHasNoErrors();
        $this->assertSame($changes['display_name'], $read()['sort_name'], 'a blank sort name follows the display name');

        // A type no longer in the Dropdown Manager is kept, an unknown one refused.
        DB::table('gallery_artist')->where('id', $id)->update(['artist_type' => 'qa_old_type']);
        $this->web()->put('/gallery/artists/'.$id, $read())->assertSessionHasNoErrors();
        $this->assertSame('qa_old_type', $read()['artist_type']);
        $this->web()->put('/gallery/artists/'.$id, ['artist_type' => 'qa_unknown'] + $read())->assertSessionHasErrors('artist_type');

        $same = $read();
        $html = $this->web()->followingRedirects()->put('/gallery/artists/'.$id, ['artist_type' => 'qa_old_type'] + $same)->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('#class="alert alert-success#', $html), 'one success message');
        $this->web()->get('/gallery/artists/999999999/edit')->assertNotFound();

        auth()->logout();
        \AhgCore\Services\AclService::forgetUser();
        $this->assertStringNotContainsString('/gallery/artists/'.$id.'"', $this->get($list)->assertOk()->getContent());
        // The artist's own edit link only: demo sites' guided tour names an /edit address too.
        $this->assertStringNotContainsString('/gallery/artists/'.$id.'/edit"', $this->get('/gallery/artists/'.$id)->getContent());
        $this->get("/gallery/artists/$id/edit")->assertRedirect();
        $this->withoutMiddleware(VerifyCsrfToken::class)->put('/gallery/artists/'.$id, ['display_name' => 'QA guest'])->assertRedirect();
        $this->assertFalse(DB::table('gallery_artist')->where('display_name', 'QA guest')->exists());
    }

    public function test_artist_edit_needs_the_update_right(): void
    {
        $id = DB::table('gallery_artist')->insertGetId(['display_name' => 'QA guarded', 'sort_name' => 'QA', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('acl_user_group')->where('user_id', $this->admin->id)->delete();   // signed in, no group
        Cache::forget('acl_groups_'.$this->admin->id);
        \AhgCore\Services\AclService::forgetUser();
        $this->web()->get("/gallery/artists/$id/edit")->assertForbidden();
        $this->web()->put('/gallery/artists/'.$id, ['display_name' => 'QA taken'])->assertForbidden();
        $this->assertStringNotContainsString("/gallery/artists/$id/edit", $this->html('/gallery/artists/'.$id));
    }

    public function test_artist_form_keeps_input_and_names_the_error(): void
    {
        $html = $this->web()->from('/gallery/artists/create')->followingRedirects()
            ->post('/gallery/artists/store', ['display_name' => 'QA kept', 'birth_date' => 'ca. 1900'])->assertOk()->getContent();
        $this->assertStringContainsString('value="QA kept"', $html);
        $this->assertStringContainsString('birth date', strtolower($html));
        $this->assertFalse(DB::table('gallery_artist')->where('display_name', 'QA kept')->exists());
    }

    public function test_artist_page_lists_works_linked_through_the_authority_record(): void
    {
        $actor = $this->actor('QA Linked Painter');
        [$id, $slug] = $this->artwork('QA linked work '.uniqid(), ['creator' => $actor]);
        $artist = DB::table('gallery_artist')->insertGetId(['display_name' => 'QA other spelling', 'sort_name' => 'QA', 'actor_id' => $actor, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->assertStringContainsString('/gallery/'.$slug, $this->html('/gallery/artists/'.$artist));

        // Without an authority record the name typed on the form links both ways.
        [, $named] = $this->artwork('QA named work '.uniqid(), ['creator_display' => 'QA Named Painter']);
        $byName = DB::table('gallery_artist')->insertGetId(['display_name' => 'QA Named Painter', 'sort_name' => 'QA', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->assertStringContainsString('/gallery/'.$named, $this->html('/gallery/artists/'.$byName));
        $this->assertStringContainsString('/gallery/artists/'.$byName, $this->html('/gallery/'.$named));
    }

    public function test_artist_list_search_and_sorts(): void
    {
        foreach ([['QA Aa', 'Zimbabwean', '2020-01-01'], ['QA Bb', 'Angolan', '2030-01-01']] as [$n, $nat, $at]) {
            DB::table('gallery_artist')->insert(['display_name' => $n, 'sort_name' => $n, 'nationality' => $nat, 'is_active' => 1, 'created_at' => $at, 'updated_at' => $at]);
        }
        $first = function (string $sort) {
            $h = $this->html('/gallery/artists?subquery=QA&sort='.$sort);
            $this->assertStringContainsString('QA Aa', $h);

            return strpos($h, 'QA Aa') < strpos($h, 'QA Bb') ? 'Aa' : 'Bb';
        };
        $this->assertSame(['Aa', 'Bb', 'Bb'], [$first('alphabetic'), $first('lastUpdated'), $first('nationality')]);
        $one = $this->html('/gallery/artists?subquery=QA+Bb');
        $this->assertStringContainsString('QA Bb', $one);
        $this->assertStringNotContainsString('QA Aa', $one);
        $this->assertStringContainsString('QA Aa', $this->html('/gallery/artists?subquery='), 'clearing the search restores the list');
        $this->assertContentLinksOpen('/gallery/artists?subquery=QA');
    }

    public function test_artwork_browse_search_repository_and_sorts(): void
    {
        $repo = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $repo, 'culture' => 'en', 'authorized_form_of_name' => 'QA Repo']);
        DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);
        DB::table('slug')->insert(['object_id' => $repo, 'slug' => 'qa-repo-'.$repo]);
        [$a] = $this->artwork('QA Alpha work', ['object_number' => 'QA-9', 'creator_display' => 'Zed Painter', 'materials_display' => 'QAoil', 'repository' => (string) $repo]);
        [$b] = $this->artwork('QA Beta work', ['object_number' => 'QA-1', 'creator_display' => 'Abe Painter']);
        DB::table('object')->where('id', $a)->update(['updated_at' => '2020-01-01']);
        DB::table('object')->where('id', $b)->update(['updated_at' => '2030-01-01']);

        $first = function (string $sort) {
            $h = $this->html('/gallery/browse?subquery=QA&sort='.$sort);

            return strpos($h, 'QA Alpha work') < strpos($h, 'QA Beta work') ? 'a' : 'b';
        };
        $this->assertSame('a', $first('alphabetic'));
        $this->assertSame('b', $first('lastUpdated'));
        $this->assertSame('b', $first('identifier'));
        $this->assertSame('b', $first('artist'), 'sort by artist');

        foreach (['Zed Painter' => 'the artist', 'QA-9' => 'the object number', 'QAoil' => 'the materials'] as $q => $what) {
            $h = $this->html('/gallery/browse?subquery='.urlencode($q));
            $this->assertStringContainsString('QA Alpha work', $h, 'search by '.$what);
            $this->assertStringNotContainsString('QA Beta work', $h);
        }
        $h = $this->html('/gallery/browse?repository='.$repo);
        $this->assertStringContainsString('QA Alpha work', $h);
        $this->assertStringNotContainsString('QA Beta work', $h);
        $this->assertStringNotContainsString('QA Alpha work', $this->html('/gallery/browse?subquery=QA+Beta&repository='.$repo), 'search and repository combined');
        $this->assertStringContainsString('QA Beta work', $this->html('/gallery/browse?subquery=QA'));
        $this->assertContentLinksOpen('/gallery/browse?subquery=QA');
    }

    public function test_valuation_edit_reloads_each_value_changes_alone_and_clears(): void
    {
        [$id, $slug] = $this->artwork('QA valued '.uniqid());
        $data = ['object_id' => (string) $id, 'valuation_type' => 'insurance', 'value_amount' => '100.50', 'currency' => 'ZAR', 'valuation_date' => '2026-01-01',
            'valid_until' => '2027-01-01', 'appraiser_name' => 'QA appraiser', 'appraiser_organization' => 'QA org', 'notes' => 'QA notes', 'is_current' => '1'];
        $this->web()->post('/gallery/valuations/store', $data)->assertRedirect()->assertSessionHasNoErrors();
        $vid = (int) DB::table('gallery_valuation')->where('object_id', $id)->value('id');
        $read = fn () => array_diff_key($this->formFromHtml($this->html("/gallery/valuations/$vid/edit"), "/valuations/$vid/update", 'X', true)['fields'], ['_submitted' => 1]);
        $this->assertEquals($data, $read());
        $list = $this->html('/gallery/valuations?object_id='.$id);
        foreach (['100.50', '2026-01-01', '2027-01-01', 'QA appraiser', 'QA org', 'QA notes', '/gallery/'.$slug] as $shown) {
            $this->assertStringContainsString($shown, $list);
        }
        $changes = ['valuation_type' => 'market', 'value_amount' => '222.00', 'currency' => 'USD', 'valuation_date' => '2026-02-02', 'valid_until' => '2028-02-02',
            'appraiser_name' => 'QA two', 'appraiser_organization' => 'QA org two', 'notes' => 'QA notes two'];
        foreach ($changes as $name => $new) {
            $before = $read();
            $this->web()->post("/gallery/valuations/$vid/update", ['_submitted' => '1', $name => $new] + $before)->assertRedirect()->assertSessionHasNoErrors();
            $this->assertEquals(array_merge($before, [$name => $new]), $read(), $name.' changed alone');
        }
        $cleared = ['valid_until' => '', 'appraiser_name' => '', 'appraiser_organization' => '', 'notes' => ''];
        $this->web()->post("/gallery/valuations/$vid/update", ['_submitted' => '1'] + $cleared + $read())->assertSessionHasNoErrors();
        $this->assertEquals($cleared, array_intersect_key($read(), $cleared));
        $same = $read();
        $html = $this->web()->followingRedirects()->post("/gallery/valuations/$vid/update", ['_submitted' => '1'] + $same)->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('#class="alert alert-success#', $html), 'one success message');
        foreach (['/gallery/valuations', '/gallery/valuations?object_id='.$id, "/gallery/valuations/$vid/edit", '/gallery/valuations/create'] as $u) {
            $this->assertContentLinksOpen($u);
        }
    }

    public function test_dashboard_report_and_venue_links_open(): void
    {
        [$id] = $this->artwork('QA dash '.uniqid());
        $this->web()->post('/gallery/valuations/store', ['object_id' => $id, 'valuation_type' => 'insurance', 'value_amount' => 5, 'currency' => 'ZAR', 'valuation_date' => '2026-01-01', 'is_current' => 1]);
        $loan = DB::table('ahg_loan')->insertGetId(['loan_number' => 'QA-'.uniqid(), 'loan_type' => 'out', 'sector' => 'gallery', 'status' => 'on_loan', 'partner_institution' => 'QA Partner', 'created_at' => now(), 'updated_at' => now()]);
        $venue = DB::table('gallery_venue')->insertGetId(['name' => 'QA Venue', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('gallery_space')->insert(['venue_id' => $venue, 'name' => 'QA Space', 'created_at' => now()]);
        $seen = [];
        foreach (['/gallery/dashboard', '/gallery/index', '/gallery-reports', '/gallery-reports/exhibitions', '/gallery-reports/facility-reports', '/gallery-reports/loans',
            '/gallery-reports/spaces', '/gallery-reports/valuations', '/gallery/venues', '/gallery/venues/create', '/gallery/venues/'.$venue] as $u) {
            $seen[$u] = $this->assertContentLinksOpen($u);
        }
        foreach (['exhibitions', 'loans', 'valuations', 'facility-reports', 'spaces'] as $r) {
            $this->assertArrayHasKey('/gallery-reports/'.$r, $seen['/gallery-reports']);
            $this->assertArrayHasKey('/gallery-reports', $seen['/gallery-reports/'.$r], 'back link on '.$r);
        }
        $this->assertArrayHasKey('/loan/'.$loan, $seen['/gallery-reports/loans']);
        $this->assertStringContainsString('QA Venue', $this->html('/gallery-reports/spaces'));
        foreach (['/gallery/add', '/gallery/browse', '/gallery/artists', '/gallery/loans', '/gallery/valuations', '/gallery/venues', '/gallery-reports', '/glam/search?displayStandard=gallery'] as $href) {
            $this->assertArrayHasKey($href, $seen['/gallery/dashboard']);
        }
    }

    public function test_exhibitions_report_status_filter(): void
    {
        foreach (['open' => 'QA Open show', 'closed' => 'QA Closed show'] as $status => $title) {
            DB::table('exhibition')->insert(['title' => $title, 'slug' => 'qa-'.$status.'-'.uniqid(), 'exhibition_type' => 'temporary', 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
        }
        $open = $this->html('/gallery-reports/exhibitions?status=open');
        $this->assertStringContainsString('QA Open show', $open);
        $this->assertStringNotContainsString('QA Closed show', $open);
        $all = $this->html('/gallery-reports/exhibitions?status=');
        $this->assertStringContainsString('QA Open show', $all);
        $this->assertStringContainsString('QA Closed show', $all);
    }
}

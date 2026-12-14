<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgDonorManage\Services\DonorService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\FillsRenderedForms;
use Tests\TestCase;

/**
 * The accession form posted exactly as the browser posts it: donors, events and
 * custom fields changed one by one, kept by another save, and cleared.
 */
class AccessionRecordTickTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;

    private const CONTACT = ['contact_person' => 'ART Person', 'telephone' => '011 1', 'fax' => '011 2', 'email' => 'art@example.test',
        'url' => 'https://art.example.test', 'street_address' => '1 ART Street', 'region' => 'ART Region', 'country' => 'ZA', 'postal_code' => '0001',
        'city' => 'ART City', 'latitude' => '-25.7', 'longitude' => '28.2', 'contact_type' => 'ART Type', 'note' => 'ART donor note'];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class]);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'art-'.$id, 'email' => uniqid('art-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        $this->admin = User::findOrFail($id);
    }

    private function get200(string $url): string
    {
        return $this->actingAs($this->admin)->get($url)->assertOk()->getContent();
    }

    /** The edit form's fields as a nested array, the way PHP receives them. */
    private function form(string $slug): array
    {
        $html = $this->get200(route('accession.edit', $slug));
        $f = $this->formFromHtml($html, '/accession/'.$slug, 'ART', true)['fields'];
        parse_str(http_build_query($f), $out);

        return $out;
    }

    private function save(string $slug, array $fields): void
    {
        $this->actingAs($this->admin)->post(route('accession.update', $slug), $fields)->assertRedirect()->assertSessionHasNoErrors();
    }

    private function make(array $extra = []): array
    {
        $identifier = 'ART-'.uniqid();
        $this->actingAs($this->admin)->post(route('accession.store'), $extra + ['identifier' => $identifier, 'title' => 'ART accession'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $id = (int) DB::table('accession')->where('identifier', $identifier)->value('id');

        return [$id, (string) DB::table('slug')->where('object_id', $id)->value('slug'), $identifier];
    }

    private function donorRow(string $slug): array
    {
        return array_values($this->form($slug)['donors'] ?? [])[0] ?? [];
    }

    public function test_each_donor_field_changes_keeps_the_others_and_clears(): void
    {
        [$id, $slug, $identifier] = $this->make(['donors_present' => '1', 'donors' => [['name' => 'ART Donor '.uniqid()] + self::CONTACT]]);
        $donor = DB::table('relation')->where('subject_id', $id)->where('type_id', \AhgCore\Constants\TermId::RELATION_DONOR)->value('object_id');
        $row = $this->donorRow($slug);
        $this->assertSame((string) $donor, $row['id']);
        $this->assertSame(DB::table('slug')->where('object_id', $donor)->value('slug'), $row['slug']);
        $this->assertSame($identifier, $this->form($slug)['identifier'], 'the read-only number is shown and carried');

        $expected = self::CONTACT;
        foreach (self::CONTACT as $field => $old) {
            $new = match ($field) { 'latitude' => '-30.1', 'longitude' => '20.5', 'email' => 'new@example.test', 'url' => 'https://new.example.test', 'country' => 'ZW', default => 'ART2 '.substr($field, 0, 8) };
            foreach ([$new, ''] as $value) {
                $f = $this->form($slug);
                $f['donors'][0][$field] = $value;
                $this->save($slug, $f);
                $expected[$field] = $value;
                $row = $this->donorRow($slug);
                foreach ($expected as $k => $v) {
                    $is = in_array($k, ['latitude', 'longitude'], true) && $v !== '' ? (float) $v === (float) $row[$k] : $v === $row[$k];
                    $this->assertTrue($is, "{$field} set to '{$value}': {$k} should be '{$v}', is '{$row[$k]}'");
                }
            }
            $f = $this->form($slug);
            $f['donors'][0][$field] = $expected[$field] = $old;   // back, so the contact never becomes empty
            $this->save($slug, $f);
        }

        // A changed name under the same donor; another field's save keeps it.
        $f = $this->form($slug);
        $f['donors'][0]['name'] = 'ART Donor renamed';
        $this->save($slug, $f);
        $this->save($slug, ['title' => 'ART other title'] + $this->form($slug));
        $this->assertSame(['ART Donor renamed', (string) $donor], [$this->donorRow($slug)['name'], $this->donorRow($slug)['id']]);
        $this->assertStringContainsString('ART Donor renamed', $this->get200(route('accession.show', $slug)));
    }

    public function test_deleting_the_only_donor_row_unlinks_it_and_leaves_its_contact_alone(): void
    {
        [$id, $slug] = $this->make(['donors_present' => '1', 'donors' => [['name' => 'ART Gone '.uniqid()] + self::CONTACT]]);
        $link = fn () => DB::table('relation')->where('subject_id', $id)->where('type_id', \AhgCore\Constants\TermId::RELATION_DONOR)->value('object_id');
        $donor = $link();
        $f = $this->form($slug);
        unset($f['donors']);
        $this->save($slug, $f);
        $this->assertNull($link(), 'the donor does not come back');
        $contact = (new DonorService('en'))->getContacts((int) $donor)->first();
        $this->assertSame(['art@example.test', 'ART City'], [$contact->email, $contact->city]);
    }

    public function test_a_refused_save_keeps_the_donors_as_entered(): void
    {
        [, $slug, $identifier] = $this->make();
        $this->actingAs($this->admin)->from(route('accession.edit', $slug))->post(route('accession.update', $slug), [
            'identifier' => $identifier, 'date' => 'not a date', 'donors_present' => '1', 'donors' => [3 => ['name' => 'ART Typed', 'telephone' => '011 7']],
        ])->assertSessionHasErrors('date');
        $html = $this->get200(route('accession.edit', $slug));
        $this->assertStringContainsString('ART Typed', $html);
        $this->assertStringContainsString('name="donors[3][telephone]" value="011 7"', $html);
    }

    public function test_second_event_changes_keeps_and_clears(): void
    {
        $types = DB::table('term')->where('taxonomy_id', 83)->orderBy('id')->pluck('id');
        $ev = fn ($d, $x) => ['eventType' => $types[0], 'date' => $d, 'agent' => "ART agent {$x}", 'note' => "ART note {$x}"];
        [$id, $slug] = $this->make(['events' => [$ev('2026-02-01', 'one'), $ev('2026-02-02', 'two')]]);
        $row = fn () => $this->form($slug)['events'][1];
        $before = $row();
        $this->assertNotEmpty($before['id']);
        foreach (['date' => '2026-02-09', 'agent' => 'ART agent changed', 'note' => 'ART note changed', 'eventType' => (string) ($types[1] ?? $types[0])] as $k => $v) {
            $f = $this->form($slug);
            $f['events'][1][$k] = $v;
            $this->save($slug, $f);
            $before[$k] = $v;
            $this->assertEquals($before, $row(), $k.' changed, the rest kept, same row');
        }
        foreach (['agent', 'note'] as $k) {
            $f = $this->form($slug);
            $f['events'][1][$k] = '';
            $this->save($slug, $f);
            $before[$k] = '';
            $this->assertEquals($before, $row(), $k.' cleared');
        }
        // type and date are what make an event: clearing one removes the row
        $f = $this->form($slug);
        $f['events'][1]['date'] = '';
        $this->save($slug, $f);
        $this->assertSame(1, DB::table('accession_event')->where('accession_id', $id)->count());
    }

    public function test_dropdown_and_multi_select_custom_fields_change_keep_and_clear(): void
    {
        foreach (['a' => 'ART Alpha', 'b' => 'ART Beta', 'c' => 'ART Gamma'] as $c => $l) {
            DB::table('ahg_dropdown')->insert(['taxonomy' => 'art_tax', 'taxonomy_label' => 'ART', 'code' => $c, 'label' => $l, 'is_active' => 1, 'sort_order' => ord($c)]);
        }
        foreach (['dropdown', 'multiselect'] as $type) {
            DB::table('custom_field_definition')->insert(['field_key' => 'art_'.$type, 'field_label' => 'ART '.$type, 'field_type' => $type, 'dropdown_taxonomy' => 'art_tax',
                'entity_type' => 'accession', 'is_active' => 1, 'is_visible_edit' => 1, 'is_visible_public' => 1]);
        }
        [, $slug] = $this->make(['cf_present' => '1', 'cf' => ['art_dropdown' => 'a', 'art_multiselect' => ['a', 'b']]]);
        $shown = fn () => array_values(array_filter(['ART Alpha', 'ART Beta', 'ART Gamma'], fn ($l) => str_contains(strip_tags($this->get200(route('accession.show', $slug))), $l)));
        $this->assertSame(['ART Alpha', 'ART Beta'], $shown());
        $html = $this->get200(route('accession.edit', $slug));
        $this->assertMatchesRegularExpression('/name="cf\[art_multiselect\]\[\]".*?value="a"\s+selected.*?value="b"\s+selected/s', $html);

        $this->save($slug, ['cf' => ['art_dropdown' => 'c', 'art_multiselect' => ['b']]] + $this->form($slug));
        $this->assertSame(['ART Beta', 'ART Gamma'], $shown());
        // every choice removed: the browser sends nothing for the multi-select
        $this->save($slug, ['cf' => ['art_dropdown' => 'c']] + $this->form($slug));
        $this->assertSame(['ART Gamma'], $shown());
        $this->save($slug, ['cf' => ['art_dropdown' => '']] + $this->form($slug));
        $this->assertSame([], $shown());
    }

    public function test_caais_fields_round_trip_and_bulk_export(): void
    {
        $this->assertNotEmpty($this->make()[1]);
        [$id, $slug, $identifier] = $this->make();
        $f = $this->form($slug);
        if (! isset($f['caais']['_profile'])) {
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'accession_caais_enabled'], ['setting_value' => '1']);
            Cache::flush();
            $f = $this->form($slug);
        }
        $repo = (int) DB::table('repository')->where('id', '!=', 6)->value('id');
        $this->assertArrayHasKey('repository_id', $f['caais']);
        foreach ([(string) ($repo ?: ''), ''] as $value) {
            $f = $this->form($slug);
            $f['caais']['repository_id'] = $value;
            $f['caais']['rules_or_conventions'] = $value === '' ? '' : 'ART rules';
            $this->save($slug, $f);
            $this->assertSame([$value, $value === '' ? '' : 'ART rules'], [$this->form($slug)['caais']['repository_id'], $this->form($slug)['caais']['rules_or_conventions'] ?? '']);
        }
        $all = $this->actingAs($this->admin)->get(route('accession.caais-export-all'))->assertOk();
        $this->assertStringContainsString($identifier, $all->baseResponse instanceof \Symfony\Component\HttpFoundation\StreamedResponse ? $all->streamedContent() : $all->getContent());
    }

    public function test_donor_lookups_return_the_donor(): void
    {
        $name = 'ART Lookup '.uniqid();
        [$id] = $this->make(['donors_present' => '1', 'donors' => [['name' => $name]]]);
        $donor = (int) DB::table('relation')->where('subject_id', $id)->where('type_id', \AhgCore\Constants\TermId::RELATION_DONOR)->value('object_id');
        $slug = DB::table('slug')->where('object_id', $donor)->value('slug');
        $want = ['id' => $donor, 'name' => $name, 'slug' => $slug];
        $this->actingAs($this->admin)->getJson(route('accession.donor-search', ['query' => $name]))->assertOk()->assertExactJson([$want]);
        $this->actingAs($this->admin)->getJson('/accession/related-donor/'.$slug)->assertOk()->assertExactJson($want);
        $this->actingAs($this->admin)->getJson('/accession/related-donor/no-such-donor-'.uniqid())->assertNotFound();
    }

    public function test_finalise_says_what_is_missing_then_accepts_once(): void
    {
        foreach (['accession_require_donor_agreement' => '0', 'accession_require_appraisal' => '1'] as $k => $v) {
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => $k], ['setting_value' => $v]);
        }
        Cache::flush();
        [$id, $slug] = $this->make();
        $go = fn () => $this->actingAs($this->admin)->post(route('accession.finalise', $slug))->assertRedirect(route('accession.show', $slug));
        $status = fn () => DB::table('accession_v2')->where('accession_id', $id)->value('status');
        $go()->assertSessionHas('error');
        $this->assertNotSame('accepted', $status());
        DB::table('ahg_settings')->where('setting_key', 'accession_require_appraisal')->update(['setting_value' => '0']);
        Cache::flush();
        $go()->assertSessionHas('success');
        $this->assertSame('accepted', $status());
        $this->assertNotNull(DB::table('accession_v2')->where('accession_id', $id)->value('accepted_at'));
        $this->assertStringContainsString('Finalised', $this->get200(route('accession.show', $slug)));
        $go()->assertSessionHas('info');
    }

    public function test_view_switch_stores_the_choice_for_this_accession(): void
    {
        [$id, $slug] = $this->make();
        foreach (['ric', 'heratio'] as $mode) {
            $this->actingAs($this->admin)->post(route('ric.set-view-mode'), ['mode' => $mode, 'entity_type' => 'accession', 'object_id' => $id])->assertRedirect();
            $this->assertSame($mode, \AhgRic\Services\RicViewModeService::mode('accession', $id));
            $html = $this->get200(route('accession.show', $slug));
            $this->assertStringContainsString('name="object_id" value="'.$id.'"', $html);
        }
    }

    public function test_create_description_in_the_menu_links_the_new_record(): void
    {
        [$id, $slug] = $this->make(['scope_and_content' => 'ART scope']);
        $html = $this->get200(route('accession.show', $slug));
        $at = strpos($html, '<button type="submit" class="dropdown-item">');
        $this->assertNotFalse($at);
        $this->assertStringContainsString('action="'.route('accession.create-io', $slug).'"', substr($html, $at - 600, 600));
        $this->actingAs($this->admin)->post(route('accession.create-io', $slug))->assertRedirect()->assertSessionHas('success');
        $io = (int) DB::table('relation')->where('object_id', $id)->where('type_id', \AhgCore\Constants\TermId::RELATION_ACCESSION)->value('subject_id');
        $row = DB::table('information_object_i18n')->where('id', $io)->first();
        $this->assertSame(['ART accession', 'ART scope'], [$row->title, $row->scope_and_content]);
    }

    public function test_date_modified_sorts_newest_first_and_can_be_turned_round(): void
    {
        $key = 'ARTS'.uniqid();
        [$old] = $this->make(['title' => $key.' old']);
        [$new] = $this->make(['title' => $key.' new']);
        DB::table('object')->where('id', $old)->update(['updated_at' => '2030-01-01 10:00:00']);
        DB::table('object')->where('id', $new)->update(['updated_at' => '2030-01-02 10:00:00']);
        foreach (['' => [$key.' new', $key.' old'], 'asc' => [$key.' old', $key.' new']] as $dir => $want) {
            $h = $this->get200(route('accession.browse', ['sort' => 'lastUpdated', 'subquery' => $key] + ($dir ? ['sortDir' => $dir] : [])));
            $this->assertLessThan(strpos($h, $want[1]), strpos($h, $want[0]), 'order '.$dir);
        }
    }
}

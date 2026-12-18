<?php

/**
 * StandardsManageCharacterisationTest - pins what the five per-standard
 * description editors (DACS, RAD, RiC-O, Dublin Core, MODS) do today, so the
 * shared scaffolding behind them can be refactored without changing a thing a
 * cataloguer sees or a row that lands in the database (private audit H-25).
 *
 * Every case builds the same richly-linked record, drives the editor as a
 * staff (editor-group) user, and compares an id-normalised snapshot of the
 * view data or of the resulting database state with a golden file under
 * tests/fixtures/standards-manage/. Record new goldens with
 * RECORD_SNAPSHOTS=1; without it a missing golden fails.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StandardsManageCharacterisationTest extends TestCase
{
    use DatabaseTransactions;

    private const STANDARDS = [
        'dacs' => ['route' => 'ahgdacsmanage.edit', 'controller' => \AhgDacsManage\Controllers\DacsManageController::class],
        'rad' => ['route' => 'ahgradmanage.edit', 'controller' => \AhgRadManage\Controllers\RadManageController::class],
        'ric' => ['route' => 'ahgricmanage.edit', 'controller' => \AhgRicManage\Controllers\RicManageController::class],
        'dc' => ['route' => 'ahgdcmanage.edit', 'controller' => \AhgDcManage\Controllers\DcManageController::class],
        'mods' => ['route' => 'ahgmodsmanage.edit', 'controller' => \AhgModsManage\Controllers\ModsManageController::class],
    ];

    /** Dropdown keys and the taxonomy each one must be drawn from. */
    private const DROPDOWN_TAXONOMIES = [
        'levels' => 34, 'descriptionStatuses' => 44, 'descriptionDetails' => 43,
        'eventTypes' => 40, 'materialTypeOptions' => 50, 'dcTypeOptions' => 62, 'modsTypeOptions' => 63,
    ];

    private const I18N = [
        'title', 'alternate_title', 'edition', 'extent_and_medium', 'archival_history', 'acquisition',
        'scope_and_content', 'appraisal', 'accruals', 'arrangement', 'access_conditions',
        'reproduction_conditions', 'physical_characteristics', 'finding_aids', 'location_of_originals',
        'location_of_copies', 'related_units_of_description', 'institution_responsible_identifier',
        'rules', 'sources', 'revision_history',
    ];

    /** id => label, used to normalise generated ids out of the snapshots. */
    private array $map = [];

    private array $ids = [];

    public static function standards(): array
    {
        return array_combine(array_keys(self::STANDARDS), array_map(fn ($k) => [$k], array_keys(self::STANDARDS)));
    }

    // ---------------------------------------------------------------- tests

    #[DataProvider('standards')]
    public function test_edit_form_view_data(string $std): void
    {
        $this->fixture();
        // The response body is post-processed to a string, so read the data the
        // edit view was rendered with as it is composed.
        $data = null;
        \Illuminate\Support\Facades\View::composer("$std-manage::edit", function ($view) use (&$data) {
            $data ??= $view->getData();
        });
        $this->actingAs($this->staff())->get(route(self::STANDARDS[$std]['route'], ['slug' => 'h25-main']))->assertOk();
        $this->assertIsArray($data);
        $this->assertDropdowns($std, $data);
        $this->assertSnapshot($std, 'edit', $this->viewSnapshot($data));
    }

    #[DataProvider('standards')]
    public function test_edit_unknown_slug_is_404(string $std): void
    {
        $this->actingAs($this->staff())->get(route(self::STANDARDS[$std]['route'], ['slug' => 'h25-no-such-record']))->assertNotFound();
    }

    #[DataProvider('standards')]
    public function test_fields_partial_view_data(string $std): void
    {
        $this->fixture();
        $this->actingAs($this->staff());
        $ctl = app(self::STANDARDS[$std]['controller']);
        $filled = $ctl->fieldsPartial(Request::create('/'), 'h25-main');
        $empty = $ctl->fieldsPartial(Request::create('/'), null);
        $this->assertSame($filled->name(), $empty->name());
        $this->assertDropdowns($std, $filled->getData());
        $this->assertSnapshot($std, 'partial', [
            'view' => $filled->name(),
            'filled' => $this->viewSnapshot($filled->getData()),
            'empty' => $this->viewSnapshot($empty->getData()),
        ]);
    }

    #[DataProvider('standards')]
    public function test_post_full_payload(string $std): void
    {
        $this->fixture();
        $this->assertSnapshot($std, 'post_full', $this->postAndCapture($std, $this->fullPayload()));
    }

    #[DataProvider('standards')]
    public function test_post_with_term_access_points(string $std): void
    {
        $this->fixture();
        $this->assertSnapshot($std, 'post_terms', $this->postAndCapture($std, [
            'title' => 'Terms only',
            'subjectAccessPointIds' => [$this->ids['subj2']],
            'placeAccessPointIds' => [$this->ids['place2']],
            'genreAccessPointIds' => [$this->ids['genre2']],
            'materialTypeIds' => [$this->ids['mt2']],
            'dcTypeIds' => [$this->ids['dc2']],
            'modsTypeIds' => [$this->ids['mods2']],
        ]));
    }

    #[DataProvider('standards')]
    public function test_post_title_only_leaves_ungated_blocks(string $std): void
    {
        $this->fixture();
        $this->assertSnapshot($std, 'post_minimal', $this->postAndCapture($std, ['title' => 'Only a title']));
    }

    #[DataProvider('standards')]
    public function test_post_without_title_is_rejected(string $std): void
    {
        $this->fixture();
        $res = $this->actingAs($this->staff())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route(self::STANDARDS[$std]['route'], ['slug' => 'h25-main']), ['identifier' => 'NOPE']);
        $res->assertStatus(302)->assertSessionHasErrors('title');
        $this->assertSame('H25-MAIN', DB::table('information_object')->where('id', $this->ids['main'])->value('identifier'));
    }

    // -------------------------------------------------------------- helpers

    private function postAndCapture(string $std, array $payload): array
    {
        $res = $this->actingAs($this->staff())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route(self::STANDARDS[$std]['route'], ['slug' => 'h25-main']), $payload);

        return [
            'status' => $res->getStatusCode(),
            'location' => $res->isRedirect() ? parse_url($res->headers->get('Location'), PHP_URL_PATH) : null,
            'success' => session('success'),
            'db' => $this->dbState($this->ids['main']),
        ];
    }

    private function fullPayload(): array
    {
        $p = ['identifier' => 'H25-NEW', 'description_identifier' => 'DI-NEW',
            'level_of_description_id' => $this->ids['level'], 'collection_type_id' => '',
            'repository_id' => '', 'description_status_id' => $this->ids['descStatus'],
            'description_detail_id' => $this->ids['descDetail'], 'display_standard_id' => $this->ids['displayStd'],
            'publication_status_id' => 159];
        foreach (self::I18N as $f) {
            $p[$f] = "$f new";
        }
        foreach (['languageNotes', 'languageOfDescription', 'technicalAccess', 'standardNumber', 'statementOfScaleCartographic', 'titleProperOfPublishersSeries'] as $prop) {
            $p[$prop] = "$prop new";
        }

        return $p + [
            'materialLanguages' => ['en', 'fr'], 'materialScripts' => ['Latn'],
            'languagesOfDescription' => ['af'], 'scriptsOfDescription' => ['Latn'],
            '_creatorsIncluded' => '1', 'creatorIds' => [$this->ids['actor2'], ''],
            'subjectAccessPointIds' => [], 'placeAccessPointIds' => [], 'genreAccessPointIds' => [],
            'materialTypeIds' => [], 'dcTypeIds' => [], 'modsTypeIds' => [],
            'nameAccessPointIds' => [$this->ids['actor2']],
            'relatedMaterialDescriptionIds' => [$this->ids['related2']],
            'alternativeIdentifiers' => ['ALT-NEW'],
            '_eventsIncluded' => '1',
            'events' => [['type_id' => 113, 'actor_id' => $this->ids['actor2'], 'start_date' => '1900-01-01',
                'end_date' => '1910-12-31', 'date_display' => '1900-1910', 'event_name' => 'Ev name',
                'agent' => 'Agent label', 'description' => 'Event note']],
            'creation_date' => 'c. 1900', 'creation_start_date' => '1900-01-01',
            'publication_date' => '1950', 'publication_start_date' => '1950-01-01',
            'publisher_id' => $this->ids['actor2'], 'publisher_name' => 'Free Pub',
            'place_of_publication_id' => $this->ids['place2'], 'mods_note' => 'A MODS note',
        ];
    }

    private function staff(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'h25-'.$id, 'email' => "h25-$id@example.test", 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 101]); // editor
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function io(string $key, string $slug, ?int $parent = null): int
    {
        $id = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parent ?? 1, 'source_culture' => 'en', 'identifier' => strtoupper($slug)]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => "Title of $key"]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return $this->ids[$key] = $this->remember($id, $key);
    }

    private function term(string $key, int $taxonomy): int
    {
        $id = $this->obj('QubitTerm');
        DB::table('term')->insert(['id' => $id, 'taxonomy_id' => $taxonomy, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => "Term $key"]);

        return $this->ids[$key] = $this->remember($id, $key);
    }

    private function actor(string $key): int
    {
        $id = $this->obj('QubitActor');
        DB::table('actor')->insert(['id' => $id, 'entity_type_id' => 132, 'parent_id' => 3, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => "Actor $key"]);

        return $this->ids[$key] = $this->remember($id, $key);
    }

    private function remember(int $id, string $label): int
    {
        $this->map[$id] = $label;

        return $id;
    }

    private function relation(int $subject, int $object, int $type): void
    {
        $id = $this->obj('QubitRelation');
        DB::table('relation')->insert(['id' => $id, 'subject_id' => $subject, 'object_id' => $object, 'type_id' => $type, 'source_culture' => 'en']);
    }

    private function event(string $key, int $io, int $type, ?int $actor, ?string $start, string $date): void
    {
        $id = $this->obj('QubitEvent');
        DB::table('event')->insert(['id' => $id, 'object_id' => $io, 'type_id' => $type, 'actor_id' => $actor, 'start_date' => $start, 'source_culture' => 'en']);
        DB::table('event_i18n')->insert(['id' => $id, 'culture' => 'en', 'date' => $date, 'name' => "Name $key"]);
        $this->remember($id, $key);
    }

    private function property(int $io, string $name, string $value): void
    {
        $pid = DB::table('property')->insertGetId(['object_id' => $io, 'name' => $name, 'source_culture' => 'en']);
        DB::table('property_i18n')->insert(['id' => $pid, 'culture' => 'en', 'value' => $value]);
    }

    private function pick(string $key, int $taxonomy): void
    {
        $id = (int) DB::table('term')->where('taxonomy_id', $taxonomy)->orderBy('id')->value('id');
        $this->ids[$key] = $this->remember($id, $key);
    }

    private function fixture(): void
    {
        $parent = $this->io('parent', 'h25-parent');
        $main = $this->io('main', 'h25-main', $parent);
        $this->io('related1', 'h25-related1');
        $this->io('related2', 'h25-related2');
        DB::table('information_object_i18n')->where('id', $main)->update(['scope_and_content' => 'Old scope', 'extent_and_medium' => 'Old extent', 'rules' => 'Old rules']);
        DB::table('object')->where('id', $main)->update(['updated_at' => '2000-01-01 00:00:00']);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $main, 'type_id' => 158, 'status_id' => 160]);

        foreach ([['subj', 35], ['place', 42], ['genre', 78], ['mt', 50], ['dc', 62], ['mods', 63]] as [$k, $tax]) {
            $this->term($k.'1', $tax);
            $this->term($k.'2', $tax);
            DB::table('object_term_relation')->insert(['id' => $this->obj('QubitObjectTermRelation'), 'object_id' => $main, 'term_id' => $this->ids[$k.'1']]);
        }
        $a1 = $this->actor('actor1');
        $this->actor('actor2');
        $this->relation($main, $a1, 161);
        $this->relation($main, $this->ids['related1'], 173);
        $this->relation($main, $this->ids['place1'], 162);
        $this->event('evCreation', $main, 111, $a1, '1890-01-01', 'c1890');
        $this->event('evPublication', $main, 114, $a1, '1920-01-01', '1920');
        $this->event('evCustody', $main, 113, null, null, 'custody');
        // Publication 120, archivist 124, language 174 and general 125 notes.
        // Only the types the schema has are seeded (the note FK refuses others).
        foreach ([120 => 'Publication note', 124 => 'Archivist note', 174 => 'Language note', 125 => 'General note'] as $type => $text) {
            if (! DB::table('term')->where('id', $type)->exists()) {
                continue;
            }
            // Note ids are numbered apart from record ids; in an empty test
            // database they coincide, and the labeller (keyed by number) would
            // then call the main record '@note120'. Keep them clear of each other.
            $nid = max((int) DB::table('note')->max('id'), (int) DB::table('object')->max('id')) + 1000;
            DB::table('note')->insert(['id' => $nid, 'object_id' => $main, 'type_id' => $type, 'source_culture' => 'en']);
            DB::table('note_i18n')->insert(['id' => $nid, 'culture' => 'en', 'content' => $text]);
            $this->remember($nid, 'note'.$type);
        }
        $this->property($main, 'alternativeIdentifiers', 'ALT-1');
        $this->property($main, 'language', serialize(['en']));
        $this->property($main, 'script', serialize(['Latn']));
        $this->property($main, 'languageNotes', 'Old language notes');
        $this->property($main, 'languageOfDescription', 'Old LOD');
        $this->property($main, 'technicalAccess', 'Old technical');
        $this->property($main, 'scriptOfDescription', serialize(['Cyrl']));
        $this->property($main, 'standardNumber', 'ISBN-OLD');
        $this->property($main, 'mods:publisher', serialize(['Old Pub']));
        $this->property($main, 'mods:note', serialize(['Old note']));

        $this->pick('level', 34);
        $this->pick('descStatus', 44);
        $this->pick('descDetail', 43);
        $this->pick('displayStd', 70);
    }

    private function dbState(int $io): array
    {
        $ioRow = (array) DB::table('information_object')->where('id', $io)->first([
            'identifier', 'level_of_description_id', 'collection_type_id', 'repository_id', 'parent_id',
            'description_status_id', 'description_detail_id', 'description_identifier', 'source_standard', 'display_standard_id',
        ]);
        $i18n = (array) DB::table('information_object_i18n')->where('id', $io)->where('culture', 'en')->first(self::I18N);
        $props = DB::table('property')->join('property_i18n', 'property.id', '=', 'property_i18n.id')
            ->where('property.object_id', $io)->orderBy('property.name')->orderBy('property.id')
            ->get(['property.name', 'property.source_culture', 'property_i18n.culture', 'property_i18n.value']);
        $terms = DB::table('object_term_relation')->where('object_id', $io)->orderBy('term_id')->pluck('term_id');
        $rels = DB::table('relation')->where('subject_id', $io)->orderBy('type_id')->orderBy('object_id')->get(['type_id', 'object_id', 'source_culture']);
        $events = DB::table('event')
            ->leftJoin('event_i18n', function ($j) {
                $j->on('event.id', '=', 'event_i18n.id')->where('event_i18n.culture', 'en');
            })
            ->where('event.object_id', $io)->orderBy('event.type_id')->orderBy('event.id')
            ->get(['event.type_id', 'event.actor_id', 'event.start_date', 'event.end_date', 'event.source_culture',
                'event_i18n.date', 'event_i18n.name', 'event_i18n.description']);
        $audit = DB::table('security_audit_log')->where('object_id', $io)->orderBy('id')->get(['action', 'details'])
            ->map(fn ($r) => ['action' => $r->action, 'changed' => json_decode((string) $r->details, true)['changed_fields'] ?? null]);
        $orphanEventObjects = DB::table('object')->where('class_name', 'QubitEvent')
            ->whereIn('id', array_keys($this->map))->whereNotIn('id', DB::table('event')->select('id'))->count();

        return $this->norm([
            'information_object' => $ioRow,
            'i18n' => $i18n,
            'properties' => $props,
            'term_ids' => $terms,
            'relations' => $rels,
            'events' => $events,
            'status' => DB::table('status')->where('object_id', $io)->where('type_id', 158)->pluck('status_id'),
            'audit' => $audit,
            'touched' => DB::table('object')->where('id', $io)->value('updated_at') !== '2000-01-01 00:00:00',
            'fixture_event_objects_removed' => $orphanEventObjects,
        ]);
    }

    private function viewSnapshot(array $data): array
    {
        $out = [];
        ksort($data);
        foreach ($data as $k => $v) {
            if (isset(self::DROPDOWN_TAXONOMIES[$k]) || in_array($k, ['repositories', 'displayStandards', 'ricJsonLd', 'ricValidation', 'errors'], true)) {
                $out[$k] = '<'.get_debug_type($v).'>';

                continue;
            }
            $out[$k] = $this->norm($v);
        }

        return $out;
    }

    /** Each dropdown holds exactly the terms of its taxonomy (display standards: taxonomy 70). */
    private function assertDropdowns(string $std, array $data): void
    {
        $tax = self::DROPDOWN_TAXONOMIES + ['displayStandards' => 70];
        foreach ($tax as $key => $taxonomy) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            $got = collect($data[$key])->pluck('id')->map(fn ($v) => (int) $v)->sort()->values()->all();
            $want = $key === 'levels' && \Illuminate\Support\Facades\Schema::hasTable('level_of_description_sector')
                ? DB::table('level_of_description_sector')->join('term', 'term.id', '=', 'level_of_description_sector.term_id')
                    ->where('level_of_description_sector.sector', 'archive')->where('term.taxonomy_id', 34)
                    ->whereExists(fn ($q) => $q->from('term_i18n')->whereColumn('term_i18n.id', 'term.id'))
                    ->distinct()->pluck('term.id')
                : DB::table('term')->where('taxonomy_id', $taxonomy)
                    ->whereExists(fn ($q) => $q->from('term_i18n')->whereColumn('term_i18n.id', 'term.id'))->pluck('id');
            $this->assertSame($want->map(fn ($v) => (int) $v)->sort()->values()->all(), $got, "$std $key");
        }
        if (array_key_exists('repositories', $data)) {
            $this->assertSame(DB::table('repository')->count(), collect($data['repositories'])->count(), "$std repositories");
        }
        $present = array_values(array_intersect(array_keys($data), array_merge(array_keys($tax), ['repositories'])));
        sort($present);
        $this->assertSnapshot($std, 'dropdown_keys', $present);
    }

    private function norm($v, ?string $key = null)
    {
        if ($v instanceof Collection) {
            $v = $v->all();
        }
        if (is_object($v)) {
            $v = get_object_vars($v);
        }
        if (is_array($v)) {
            $o = [];
            foreach ($v as $k => $x) {
                $o[$k] = $this->norm($x, is_string($k) ? $k : $key);
            }

            return $o;
        }
        if ($key !== null && (str_ends_with($key, '_at') || in_array($key, ['lft', 'rgt', 'oai_local_identifier'], true))) {
            return $v === null ? null : '<ts>';
        }
        if ((is_int($v) || (is_string($v) && ctype_digit($v))) && isset($this->map[(int) $v])) {
            return '@'.$this->map[(int) $v];
        }

        return $v;
    }

    private function assertSnapshot(string $std, string $case, $actual): void
    {
        $file = base_path("tests/fixtures/standards-manage/$std.json");
        $all = is_file($file) ? json_decode(file_get_contents($file), true) : [];
        $actual = json_decode(json_encode($actual), true);
        if (getenv('RECORD_SNAPSHOTS')) {
            $all[$case] = $actual;
            ksort($all);
            @mkdir(dirname($file), 0775, true);
            file_put_contents($file, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        }
        $this->assertArrayHasKey($case, $all, "No golden for $std/$case - run with RECORD_SNAPSHOTS=1");
        $this->assertSame($all[$case], $actual, "$std/$case differs from its golden");
    }
}

<?php

/**
 * ImportEndToEndTest - a whole migration run through the classic import
 * screens (heratio#1807). Each file in tests/fixtures/import is uploaded
 * through the real form route as an administrator, the queued import job is
 * run, and every field the source file carries is looked up where Heratio
 * stores it; the record's own page must then open and show it. The CSV files
 * are the standard example import files, in the order a migration loads
 * them (descriptions, authorities, relationships, events, repositories,
 * accessions, terms), then EAD, EAC-CPF, MODS, Dublin Core and SKOS.
 *
 * Every missing or wrong field is collected, so one run lists all gaps.
 * Search indexing is not exercised (the reindex step is stubbed), and the
 * digital object URIs in the files are not fetched.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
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

use AhgCore\Constants\TermId;
use App\Jobs\ImportJob;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportEndToEndTest extends TestCase
{
    use DatabaseTransactions;

    private const DIR = __DIR__.'/../fixtures/import/';

    /** [area, check, expected, actual] for every failed check. */
    private array $gaps = [];

    private int $checks = 0;

    private int $ran = 0;

    // ─── Running an import ──────────────────────────────────────────

    /** Upload through the form and run the queued job. Returns the job log, or why it was refused. */
    private function import(string $file, string $importType, string $objectType): string
    {
        $upload = UploadedFile::fake()->createWithContent($file, file_get_contents(self::DIR.$file));
        $response = $importType === 'skos'
            ? $this->post(route('sfSkosPlugin.import'), ['taxonomy' => 35, 'file' => $upload])
            : $this->post(route('informationobject.import.process'), ['importType' => $importType, 'objectType' => $objectType, 'updateType' => 'import-as-new', 'file' => $upload]);

        $errors = session('errors');
        if ($errors && $errors->any()) {
            return 'REFUSED: '.implode(' ', $errors->all());
        }
        $jobs = Queue::pushed(ImportJob::class)->values();
        if ($jobs->count() <= $this->ran) {
            return 'REFUSED: no job queued (HTTP '.$response->getStatusCode().')';
        }
        $job = $jobs[$this->ran++];
        $job->handle();
        Storage::disk('local')->delete((new \ReflectionProperty($job, 'filePath'))->getValue($job));

        return (string) DB::table('job')->orderByDesc('id')->value('output');
    }

    private function check(string $area, string $what, mixed $expected, mixed $actual): void
    {
        $this->checks++;
        $norm = fn ($v) => is_array($v) ? array_values(array_map('strval', $v)) : (is_null($v) ? null : trim((string) $v));
        $e = $norm($expected);
        $a = $norm($actual);
        if (is_array($e) && is_array($a)) {
            sort($e);
            sort($a);
        }
        if ($e !== $a) {
            $this->gaps[] = [$area, $what, json_encode($e, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
        }
    }

    /** The page at /{slug} (or a named route) opens and shows the text. */
    private function page(string $area, ?string $url, string $text): void
    {
        $this->checks++;
        if (! $url) {
            $this->gaps[] = [$area, 'page', 'opens', 'no record'];

            return;
        }
        $r = $this->get($url);
        if ($r->getStatusCode() !== 200 || ! str_contains(html_entity_decode((string) $r->getContent(), ENT_QUOTES), $text)) {
            $this->gaps[] = [$area, 'page '.$url, "200 showing '{$text}'", 'HTTP '.$r->getStatusCode()];
        }
    }

    // ─── Lookups ────────────────────────────────────────────────────

    private function slug(?int $id): ?string
    {
        return $id ? DB::table('slug')->where('object_id', $id)->value('slug') : null;
    }

    private function termName(?int $id): ?string
    {
        return $id ? DB::table('term_i18n')->where('id', $id)->where('culture', 'en')->value('name') : null;
    }

    private function io(string $identifier): ?object
    {
        return DB::table('information_object as io')->leftJoin('information_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'io.id')->where('i.culture', 'en'))
            ->where('io.identifier', $identifier)->orderByDesc('io.id')->select('io.*', 'i.*', 'io.id as id')->first();
    }

    private function ioByTitle(string $title): ?object
    {
        $id = DB::table('information_object_i18n')->where('title', $title)->orderByDesc('id')->value('id');

        return $id ? DB::table('information_object as io')->join('information_object_i18n as i', 'i.id', '=', 'io.id')->where('io.id', $id)->select('io.*', 'i.*', 'io.id as id')->first() : null;
    }

    private function accessPoints(int $id, int $taxonomy): array
    {
        return DB::table('object_term_relation as r')->join('term', 'term.id', '=', 'r.term_id')->join('term_i18n as t', fn ($j) => $j->on('t.id', '=', 'term.id')->where('t.culture', 'en'))
            ->where('r.object_id', $id)->where('term.taxonomy_id', $taxonomy)->pluck('t.name')->all();
    }

    private function notes(int $id, int $type): array
    {
        return DB::table('note')->join('note_i18n', 'note_i18n.id', '=', 'note.id')->where('note.object_id', $id)->where('note.type_id', $type)->pluck('note_i18n.content')->all();
    }

    private function nameAccessPoints(int $id): array
    {
        return DB::table('relation')->join('actor_i18n as a', 'a.id', '=', 'relation.object_id')->where('relation.subject_id', $id)
            ->where('relation.type_id', TermId::RELATION_NAME_ACCESS_POINT)->pluck('a.authorized_form_of_name')->all();
    }

    /** Events as "Type|Actor|start|end". */
    private function events(int $id): array
    {
        return DB::table('event as e')->leftJoin('actor_i18n as a', fn ($j) => $j->on('a.id', '=', 'e.actor_id')->where('a.culture', 'en'))
            ->leftJoin('term_i18n as t', fn ($j) => $j->on('t.id', '=', 'e.type_id')->where('t.culture', 'en'))
            ->where('e.object_id', $id)->get()
            ->map(fn ($e) => "{$e->name}|{$e->authorized_form_of_name}|{$e->start_date}|{$e->end_date}")->all();
    }

    private function eventDates(int $id): array
    {
        return DB::table('event_i18n')->join('event', 'event.id', '=', 'event_i18n.id')->where('event.object_id', $id)->pluck('event_i18n.date')->filter()->values()->all();
    }

    private function property(int $id, string $name): array
    {
        $values = [];
        foreach (DB::table('property')->join('property_i18n', 'property_i18n.id', '=', 'property.id')->where('property.object_id', $id)->where('property.name', $name)->pluck('property_i18n.value') as $v) {
            $u = @unserialize((string) $v);
            $values = array_merge($values, is_array($u) ? $u : [$v]);
        }

        return $values;
    }

    private function pubStatus(int $id): ?string
    {
        return $this->termName(DB::table('status')->where('object_id', $id)->where('type_id', TermId::STATUS_TYPE_PUBLICATION)->value('status_id'));
    }

    private function physicalObjects(int $id): array
    {
        return DB::table('relation')->join('physical_object_i18n as p', 'p.id', '=', 'relation.subject_id')
            ->where('relation.object_id', $id)->where('relation.type_id', TermId::RELATION_HAS_PHYSICAL_OBJECT)
            ->get()->map(fn ($p) => "{$p->name}|{$p->location}")->all();
    }

    private function actor(string $name, string $class = 'QubitActor'): ?object
    {
        $id = DB::table('actor_i18n')->join('object', 'object.id', '=', 'actor_i18n.id')->where('object.class_name', $class)
            ->where('actor_i18n.authorized_form_of_name', $name)->orderByDesc('actor_i18n.id')->value('actor_i18n.id');

        return $id ? DB::table('actor')->join('actor_i18n as i', 'i.id', '=', 'actor.id')->where('actor.id', $id)->select('actor.*', 'i.*', 'actor.id as id')->first() : null;
    }

    private function otherNames(int $id, int $type): array
    {
        return DB::table('other_name')->join('other_name_i18n as n', 'n.id', '=', 'other_name.id')->where('other_name.object_id', $id)->where('other_name.type_id', $type)->pluck('n.name')->all();
    }

    // ─── The run ────────────────────────────────────────────────────

    public function test_a_full_migration_through_the_import_screens(): void
    {
        $user = app(\AhgUserManage\Services\UserService::class)->create(['username' => 'e2e'.bin2hex(random_bytes(4)), 'email' => 'e2e'.bin2hex(random_bytes(4)).'@test.invalid',
            'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => 'Import E2E user', 'active' => 1, 'groups' => []]);
        DB::table('acl_user_group')->insert(['user_id' => $user, 'group_id' => \AhgCore\Models\AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$user}");
        $this->actingAs(\AhgCore\Models\User::query()->findOrFail($user));
        Queue::fake();
        Artisan::partialMock()->shouldReceive('call')->andReturn(0);

        $this->descriptionsCsv();
        $this->authoritiesCsv();
        $this->relationshipsCsv();
        $this->eventsCsv();
        $this->repositoriesCsv();
        $this->accessionsCsv();
        $this->termsCsv();
        $this->eadXml();
        $this->eacXml();
        $this->modsXml();
        $this->dcXml();
        $this->skos();

        $report = sprintf("%d checks, %d gaps\n", $this->checks, count($this->gaps));
        foreach ($this->gaps as [$area, $what, $exp, $act]) {
            $report .= sprintf("  %-22s %-40s expected %s, got %s\n", $area, $what, mb_strimwidth($exp, 0, 70, '...'), mb_strimwidth($act, 0, 70, '...'));
        }
        if ($path = getenv('IMPORT_E2E_REPORT')) {
            file_put_contents($path, $report);
        }
        $this->assertSame([], $this->gaps, $report);
    }

    private function descriptionsCsv(): void
    {
        $a = 'CSV description';
        $log = $this->import('information_objects.csv', 'csv', 'informationObject');
        $this->check($a, 'job', 'Import complete. 2 record(s) imported.', preg_match('/Import (complete|finished)[^\n]*/', $log, $m) ? $m[0] : $log);

        $f = $this->io('F1');
        $this->check($a, 'fonds created', true, (bool) $f);
        if (! $f) {
            return;
        }
        foreach ([
            'title' => 'Example fonds', 'extent_and_medium' => 'Example fonds Extent and medium (ISAD 3.1.5)',
            'archival_history' => 'Example fonds Archival history (ISAD 3.2.3)', 'acquisition' => 'Immediate source of acquisition or transfer (ISAD 3.2.4)',
            'scope_and_content' => 'Example fonds Scope and content (ISAD 3.3.1)', 'appraisal' => 'Example fonds Appraisal, destruction and scheduling (ISAD 3.3.2)',
            'accruals' => 'Example fonds Accruals (ISAD 3.3.3)', 'arrangement' => 'Example fonds System of arrangement (ISAD 3.3.4)',
            'access_conditions' => 'Example fonds Conditions governing access (ISAD, 3.4.1)', 'reproduction_conditions' => 'Example fonds Conditions governing reproduction (ISAD 3.4.2)',
            'physical_characteristics' => 'Example fonds Physical characteristics and technical requirements (ISAD 3.4.4)', 'finding_aids' => 'Example fonds Finding aids (ISAD 3.4.5)',
            'location_of_originals' => 'Example fonds Existence and location of originals (ISAD 3.5.1)', 'location_of_copies' => 'Example fonds Existence and location of copies (ISAD 3.5.2)',
            'related_units_of_description' => 'Example fonds Related units of description (ISAD 3.5.3)', 'rules' => 'Example fondsRules or conventions (ISAD 3.7.2)',
            'sources' => 'Example fonds Sources (Control area)', 'revision_history' => 'Example fonds Dates of creation, revision and deletion (Control area)',
            'institution_responsible_identifier' => 'Example fonds Institution identifier (Control area)', 'description_identifier' => 'Example fonds Description identifier (Control area)',
        ] as $col => $want) {
            $this->check($a, $col, $want, $f->{$col} ?? null);
        }
        $this->check($a, 'level', 'Fonds', $this->termName($f->level_of_description_id));
        $this->check($a, 'repository', 'Example Repository', $f->repository_id ? DB::table('actor_i18n')->where('id', $f->repository_id)->value('authorized_form_of_name') : null);
        $this->check($a, 'language', ['en', 'fr'], $this->property($f->id, 'language'));
        $this->check($a, 'script', ['Latn', 'Cyrl'], $this->property($f->id, 'script'));
        $this->check($a, 'languageOfDescription', ['en', 'fr'], $this->property($f->id, 'languageOfDescription'));
        $this->check($a, 'language note', ['Language and script notes (ISAD 3.4.3)'], $this->notes($f->id, TermId::NOTE_LANGUAGE));
        $this->check($a, 'general notes', ['Example fonds General note (ISAD 3.6.1)', 'Example fonds General note 2'], $this->notes($f->id, TermId::NOTE_GENERAL));
        $this->check($a, 'publication notes', ['Example fonds Publication notes (ISAD 3.5.4)', 'Example fonds Publication note 2'], $this->notes($f->id, TermId::NOTE_PUBLICATION));
        $this->check($a, 'archivist note', ["Example fonds Archivist's notes (ISAD 3.7.1)"], $this->notes($f->id, TermId::NOTE_ARCHIVIST));
        $this->check($a, 'subjects', ['Subject access point 1', 'Subject access point 2'], $this->accessPoints($f->id, 35));
        $this->check($a, 'places', ['Place access point 1', 'Place access point 2'], $this->accessPoints($f->id, 42));
        $this->check($a, 'genres', ['Genre access point 1', 'Genre access point 2'], $this->accessPoints($f->id, 78));
        $this->check($a, 'name access points', ['Name access point 1', 'Name access point 2'], $this->nameAccessPoints($f->id));
        $this->check($a, 'events', ['Creation|Creator (ISAD 3.2.1)|2015-01-01|2016-12-31', 'Accumulation|Accumulator (ISAD 3.2.1)|2016-01-01|2016-12-31'], $this->events($f->id));
        $this->check($a, 'event dates text', ['January 1, 2015 - December 31, 2016', '2016'], $this->eventDates($f->id));
        $creator = $this->actor('Creator (ISAD 3.2.1)');
        $this->check($a, 'creator history', true, $creator && str_starts_with((string) $creator->history, 'Example fonds Creator history (ISAD 3.2.2)'));
        $this->check($a, 'publication status', 'Published', $this->pubStatus($f->id));
        $this->check($a, 'description status', 'Draft', $this->termName($f->description_status_id));
        $this->check($a, 'level of detail', 'Full', $this->termName($f->description_detail_id));
        $this->check($a, 'alternative identifiers', ['ALT-ID1', 'ALT-ID2'], DB::table('property')->join('property_i18n', 'property_i18n.id', '=', 'property.id')->where('object_id', $f->id)->where('name', 'alternativeIdentifiers')->pluck('value')->all());
        $this->check($a, 'physical object', ['Example Shelf|Example Shelf Location'], $this->physicalObjects($f->id));

        $item = $this->io('IT-1');
        $this->check($a, 'item under fonds', $f->id, $item->parent_id ?? null);
        $this->check($a, 'item level', 'Item', $this->termName($item->level_of_description_id ?? null));
        $this->check($a, 'item publication status', 'Draft', $item ? $this->pubStatus($item->id) : null);
        $this->check($a, 'item genre', ['Textual record'], $item ? $this->accessPoints($item->id, 78) : null);
        $this->page($a, $this->slug($f->id) ? '/'.$this->slug($f->id) : null, 'Example fonds Scope and content (ISAD 3.3.1)');
    }

    private function authoritiesCsv(): void
    {
        $a = 'CSV authority';
        $log = $this->import('authority_records.csv', 'csv', 'authorityRecord');
        $this->check($a, 'job', true, str_contains($log, '2 record(s) imported'));
        $p = $this->actor('Example person (ISAAR 5.1.2)');
        $this->check($a, 'person created', true, (bool) $p);
        if (! $p) {
            return;
        }
        $this->check($a, 'entity type', 'Person', $this->termName($p->entity_type_id));
        foreach ([
            'dates_of_existence' => '1940 - 2020 (ISAAR 5.2.1)', 'places' => 'Example Places (ISAAR 5.2.3)', 'legal_status' => 'Example Legal status (ISAAR 5.2.4)',
            'functions' => 'Example Functions, occupations and activities (ISAAR 5.2.5)', 'mandates' => 'Example Mandates/sources of authority (ISAAR 5.2.6)',
            'internal_structures' => 'Example Internal structures/genealogy (ISAAR 5.2.7)', 'general_context' => 'Example General context (ISAAR 5.2.8)',
            'description_identifier' => 'EX-1 (ISAAR 5.4.1)', 'institution_responsible_identifier' => 'EX-REPO  (ISAAR 5.4.2)', 'rules' => 'Example Rules and/or conventions used (ISAAR 5.4.3)',
            'revision_history' => 'Example Dates of creation, revision and deletion (ISAAR 5.4.6)', 'sources' => 'Example Sources (ISAAR 5.4.8)',
        ] as $col => $want) {
            $this->check($a, $col, $want, $p->{$col} ?? null);
        }
        $this->check($a, 'history', true, str_starts_with((string) $p->history, 'Example History (ISAAR 5.2.2)'));
        $this->check($a, 'status', 'Final', $this->termName($p->description_status_id));
        $this->check($a, 'level of detail', 'Full', $this->termName($p->description_detail_id));
        $this->check($a, 'parallel names', ['Example Parallel forms of name (ISAAR 5.1.3)', 'Example second parallel form'], $this->otherNames($p->id, TermId::OTHER_NAME_PARALLEL));
        $this->check($a, 'standardized names', ['Example Standardized forms of name according to other rules (ISAAR 5.1.4)', 'Example second standardized form'], $this->otherNames($p->id, TermId::OTHER_NAME_STANDARDIZED));
        $this->check($a, 'other names', ['Example Other forms of name (ISAAR 5.1.5)', 'Example second other form'], $this->otherNames($p->id, TermId::OTHER_NAME_OTHER_FORM));
        $this->check($a, 'maintenance notes', ['Example Maintenance notes (ISAAR 5.4.9)'], $this->notes($p->id, TermId::NOTE_MAINTENANCE));
        $this->check($a, 'maintenance note read back', 'Example Maintenance notes (ISAAR 5.4.9)', (new \AhgActorManage\Services\ActorService('en'))->getMaintenanceNotes($p->id));
        $this->check($a, 'occupations', ['Occupation access point 1', 'Occupation access point 2'], $this->accessPoints($p->id, 80));
        $this->check($a, 'subjects', ['Subject access point 1', 'Subject access  point 2'], $this->accessPoints($p->id, 35));
        $this->check($a, 'places access', ['Place access point 1', 'Place access point 2'], $this->accessPoints($p->id, 42));
        $c = $this->actor('Example Corporation (ISAAR 5.1.2)');
        $this->check($a, 'corporate body type', 'Corporate body', $c ? $this->termName($c->entity_type_id) : null);
        $this->page($a, $this->slug($p->id) ? '/actor/'.$this->slug($p->id) : null, 'Example Legal status (ISAAR 5.2.4)');
    }

    private function relationshipsCsv(): void
    {
        $a = 'CSV relationship';
        $log = $this->import('authority_record_relationships.csv', 'csv', 'authorityRecordRelationship');
        $this->check($a, 'job', true, str_contains($log, '1 record(s) imported'));
        $p = $this->actor('Example person (ISAAR 5.1.2)');
        $c = $this->actor('Example Corporation (ISAAR 5.1.2)');
        $rel = ($p && $c) ? DB::table('relation')->leftJoin('relation_i18n as i', 'i.id', '=', 'relation.id')
            ->where(fn ($q) => $q->where(['subject_id' => $p->id, 'object_id' => $c->id])->orWhere(['subject_id' => $c->id, 'object_id' => $p->id]))->first() : null;
        $this->check($a, 'relation created', true, (bool) $rel);
        if ($rel) {
            $this->check($a, 'type', 'is controlled by', $this->termName($rel->type_id));
            $this->check($a, 'description', 'Example Person worked at Example Corporation (ISAAR 5.3.3)', $rel->description);
            $this->check($a, 'date', '2010 - 2015 (ISAAR 5.3.4)', $rel->date);
            $this->check($a, 'start/end', '2010-01-01|2015-12-31', "{$rel->start_date}|{$rel->end_date}");
        }
    }

    private function eventsCsv(): void
    {
        $a = 'CSV event';
        $log = $this->import('events.csv', 'csv', 'event');
        $this->check($a, 'job', true, str_contains($log, '2 record(s) imported'));
        $f = $this->io('F1');
        $ev = $f ? $this->events($f->id) : [];
        $this->check($a, 'published event', true, (bool) preg_grep('/^Published\|Example Event Actor 1\|/', $ev));
        $this->check($a, 'second event actor', true, (bool) preg_grep('/\|Example Event Actor 2\|/', $ev));
    }

    private function repositoriesCsv(): void
    {
        $a = 'CSV repository';
        $log = $this->import('repositories.csv', 'csv', 'repository');
        $this->check($a, 'job', 'Import complete. 2 record(s) imported.', preg_match('/Import (complete|finished)[^\n]*/', $log, $m) ? $m[0] : $log);
        $r = $this->actor('Example Archives', 'QubitRepository');
        $this->check($a, 'repository created', true, (bool) $r);
        if (! $r) {
            return;
        }
        $repo = DB::table('repository')->join('repository_i18n as i', 'i.id', '=', 'repository.id')->where('repository.id', $r->id)->first();
        $this->check($a, 'identifier', 'REPOID-01', $repo->identifier ?? null);
        $this->check($a, 'upload limit', '2', $repo->upload_limit ?? null);
        $this->check($a, 'history', true, str_starts_with((string) $r->history, 'History (ISDIAH 5.3.1)'));
        foreach (['geocultural_context' => 'Geographical and cultural context', 'collecting_policies' => 'Records management', 'buildings' => 'Buildings (ISDIAH', 'holdings' => 'Archival and other holdings',
            'opening_times' => 'Opening times', 'disabled_access' => 'Accessibility', 'research_services' => 'Research services', 'reproduction_services' => 'Reproduction services', 'public_facilities' => 'Public areas'] as $col => $start) {
            $this->check($a, $col, true, str_starts_with((string) ($repo->{$col} ?? ''), $start));
        }
        $contact = (new \AhgRepositoryManage\Services\RepositoryService('en'))->getContacts($r->id)->first();
        $this->check($a, 'contact', 'Sample Archivist|123 Example Street|Beverly Hills|California|90210|archivist@example.com', $contact ? "{$contact->contact_person}|{$contact->street_address}|{$contact->city}|{$contact->region}|{$contact->postal_code}|{$contact->email}" : null);
        $this->check($a, 'parallel names', ['Parallel name form 1'], $this->otherNames($r->id, TermId::OTHER_NAME_PARALLEL));
        $this->check($a, 'other names', ['Other form of name 1', 'Other form of name 2'], $this->otherNames($r->id, TermId::OTHER_NAME_OTHER_FORM));
        $this->check($a, 'thematic areas', ['Education 1', 'Communication'], $this->accessPoints($r->id, 72));
        $this->check($a, 'geographic subregions', ['Subregion 1', 'Subregion 2'], $this->accessPoints($r->id, 73));
        $this->page($a, $this->slug($r->id) ? '/repository/'.$this->slug($r->id) : null, 'Sample Archivist');

        $r2 = $this->actor('Artefactual Archives', 'QubitRepository');
        $c2 = $r2 ? (new \AhgRepositoryManage\Services\RepositoryService('en'))->getContacts($r2->id)->first() : null;
        $this->check($a, 'second: country code', 'CA', $c2->country_code ?? null);
        $this->check($a, 'second: upload limit', '-1', $r2 ? DB::table('repository')->where('id', $r2->id)->value('upload_limit') : null);
        $this->check($a, 'second: types', ['International', 'Private'], $r2 ? $this->accessPoints($r2->id, 38) : null);
        $this->check($a, 'second: status', 'Draft', $r2 ? $this->termName(DB::table('repository')->where('id', $r2->id)->value('desc_status_id')) : null);
    }

    private function accessionsCsv(): void
    {
        $a = 'CSV accession';
        $log = $this->import('accessions.csv', 'csv', 'accession');
        $this->check($a, 'job', 'Import complete. 2 record(s) imported.', preg_match('/Import (complete|finished)[^\n]*/', $log, $m) ? $m[0] : $log);
        $acc = DB::table('accession')->join('accession_i18n as i', 'i.id', '=', 'accession.id')->where('accession.identifier', 'Example Accession Number')->first();
        $this->check($a, 'accession created', true, (bool) $acc);
        if (! $acc) {
            return;
        }
        foreach (['title' => 'Example Title', 'date' => '2010-01-29', 'source_of_acquisition' => 'Example Source of Acquisition', 'location_information' => 'Example Location Information',
            'archival_history' => 'Example Archival History', 'scope_and_content' => 'Example Scope and Content', 'appraisal' => 'Example Appraisal',
            'physical_characteristics' => 'Example Physical Condition', 'received_extent_units' => 'Example Received Extent Units', 'processing_notes' => 'Example Processing Notes'] as $col => $want) {
            $this->check($a, $col, $want, $acc->{$col});
        }
        $this->check($a, 'acquisition type', 'Transfer', $this->termName($acc->acquisition_type_id));
        $this->check($a, 'resource type', 'Public transfer', $this->termName($acc->resource_type_id));
        $this->check($a, 'processing status', 'Complete', $this->termName($acc->processing_status_id));
        $this->check($a, 'processing priority', 'High', $this->termName($acc->processing_priority_id));
        $donor = DB::table('relation')->join('actor_i18n as d', 'd.id', '=', 'relation.object_id')->where('relation.subject_id', $acc->id)->where('relation.type_id', TermId::RELATION_DONOR)->first();
        $this->check($a, 'donor', 'Example Donor Name', $donor->authorized_form_of_name ?? null);
        $this->check($a, 'donor city', 'New Westminster', $donor ? (new \AhgRepositoryManage\Services\RepositoryService('en'))->getContacts($donor->id)->first()?->city : null);
        $this->check($a, 'creators', ['Test Creator 1', 'Test Creator 2'], (new \AhgAccessionManage\Services\AccessionService('en'))->getCreators($acc->id)->pluck('name')->all());
        $this->check($a, 'creator dates', ['Creation|Test Creator 1|2000-01-01|2001-12-31', 'Creation|Test Creator 2|2010-01-01|2011-12-31'], $this->events($acc->id));
        $this->check($a, 'accession event', ['Physical transfer|2010-01-02|Example Agent A|Example Note A'], (new \AhgAccessionManage\Services\AccessionService('en'))->getAccessionEvents($acc->id)->map(fn ($e) => "{$e->type_name}|{$e->date}|{$e->agent}|{$e->note}")->all());
        $this->check($a, 'alternative identifiers', ['987654321', 'ACC-0001'], DB::table('property')->join('property_i18n', 'property_i18n.id', '=', 'property.id')->where('object_id', $acc->id)->where('name', 'alternativeIdentifiers')->pluck('value')->all());
        // A box with the same name and location is reused (here the one the
        // description file made, whose location differs only in case).
        $this->check($a, 'physical objects', ['example box|example box location', 'example box 2|example box 2 location'], array_map('strtolower', $this->physicalObjects($acc->id)));
        $this->page($a, $this->slug($acc->id) ? '/accession/'.$this->slug($acc->id) : null, 'Example Scope and Content');

        $acc2 = DB::table('accession')->where('identifier', 'EXAMPLE-2010-01-30/45')->value('id');
        $this->check($a, 'second: donor', ['Example Donor Name 2'], $acc2 ? (new \AhgAccessionManage\Services\AccessionService('en'))->getDonors($acc2)->pluck('name')->all() : null);
        $this->check($a, 'second: accession events', ['Physical transfer|2011-03-04|Example Agent B|Example Note B', 'Archival appraisal|2011-03-05|Example Agent C|'],
            $acc2 ? (new \AhgAccessionManage\Services\AccessionService('en'))->getAccessionEvents($acc2)->map(fn ($e) => "{$e->type_name}|{$e->date}|{$e->agent}|{$e->note}")->all() : null);
    }

    private function termsCsv(): void
    {
        $a = 'CSV terms';
        $log = $this->import('terms.csv', 'csv', 'term');
        $this->check($a, 'job', true, str_contains($log, '2 record(s) imported'));
        $child = DB::table('term')->join('term_i18n as i', 'i.id', '=', 'term.id')->where('term.taxonomy_id', 35)->where('i.name', 'E2E CSV child')->first();
        $this->check($a, 'child parent', 'E2E CSV top', $child ? $this->termName($child->parent_id) : null);
        $top = DB::table('term')->join('term_i18n as i', 'i.id', '=', 'term.id')->where('term.taxonomy_id', 35)->where('i.name', 'E2E CSV top')->first();
        $this->check($a, 'code', 'C1', $top->code ?? null);
        $this->check($a, 'scope note', ['E2E CSV scope'], $top ? $this->notes($top->id, 122) : null);
        $this->page($a, $top ? '/term/'.$this->slug($top->id) : null, 'E2E CSV top');
    }

    private function eadXml(): void
    {
        $a = 'XML EAD';
        $log = $this->import('ead.xml', 'xml', 'ead');
        $this->check($a, 'job', true, str_contains($log, '3 record(s) imported'));
        $f = $this->io('E2E-EAD-1');
        $this->check($a, 'fonds created', true, (bool) $f);
        if (! $f) {
            return;
        }
        foreach (['title' => 'E2E EAD fonds', 'extent_and_medium' => '2 boxes', 'scope_and_content' => 'E2E EAD scope', 'archival_history' => 'E2E EAD custodial history',
            'acquisition' => 'E2E EAD acquisition', 'appraisal' => 'E2E EAD appraisal', 'accruals' => 'E2E EAD accruals', 'arrangement' => 'E2E EAD arrangement',
            'access_conditions' => 'E2E EAD access', 'reproduction_conditions' => 'E2E EAD reproduction', 'physical_characteristics' => 'E2E EAD physical',
            'finding_aids' => 'E2E EAD finding aids', 'location_of_originals' => 'E2E EAD originals', 'location_of_copies' => 'E2E EAD copies', 'related_units_of_description' => 'E2E EAD related'] as $col => $want) {
            $this->check($a, $col, $want, $f->{$col});
        }
        $this->check($a, 'level', 'Fonds', $this->termName($f->level_of_description_id));
        $this->check($a, 'creator event', ['Creation|E2E EAD Creator|1950-01-01|1960-12-31'], $this->events($f->id));
        $creator = $this->actor('E2E EAD Creator');
        $this->check($a, 'creator history', 'E2E creator history', $creator->history ?? null);
        $this->check($a, 'repository', 'E2E EAD Repository', $f->repository_id ? DB::table('actor_i18n')->where('id', $f->repository_id)->value('authorized_form_of_name') : null);
        $this->check($a, 'language', ['en'], $this->property($f->id, 'language'));
        $this->check($a, 'general note', ['E2E EAD general note'], $this->notes($f->id, TermId::NOTE_GENERAL));
        $this->check($a, 'subject', ['E2E EAD subject'], $this->accessPoints($f->id, 35));
        $this->check($a, 'place', ['E2E EAD place'], $this->accessPoints($f->id, 42));
        $this->check($a, 'genre', ['E2E EAD genre'], $this->accessPoints($f->id, 78));
        $this->check($a, 'name access point', ['E2E EAD name access'], $this->nameAccessPoints($f->id));
        $series = $this->io('E2E-EAD-1-1');
        $this->check($a, 'series under fonds', $f->id, $series->parent_id ?? null);
        $this->check($a, 'file under series', $series->id ?? 'series', $this->io('E2E-EAD-1-1-1')->parent_id ?? null);
        $this->page($a, '/'.$this->slug($f->id), 'E2E EAD scope');
    }

    private function eacXml(): void
    {
        $a = 'XML EAC-CPF';
        $log = $this->import('eac-cpf.xml', 'xml', 'eac-cpf');
        $this->check($a, 'job', true, str_contains($log, '1 record(s) imported'));
        $c = $this->actor('E2E EAC Corporation');
        $this->check($a, 'actor created', true, (bool) $c);
        if (! $c) {
            return;
        }
        $this->check($a, 'entity type', 'Corporate body', $this->termName($c->entity_type_id));
        foreach (['description_identifier' => 'E2E-EAC-1', 'corporate_body_identifiers' => 'E2E-CORP-ID', 'dates_of_existence' => '1901 - 1970', 'history' => 'E2E EAC history',
            'places' => 'E2E EAC place', 'legal_status' => 'E2E legal status', 'functions' => 'E2E function', 'mandates' => 'E2E mandate', 'internal_structures' => 'E2E structure',
            'general_context' => 'E2E general context', 'institution_responsible_identifier' => 'E2E Agency', 'rules' => 'E2E rules', 'sources' => 'E2E sources'] as $col => $want) {
            $this->check($a, $col, $want, $c->{$col});
        }
        $this->check($a, 'status', 'Revised', $this->termName($c->description_status_id));
        $this->check($a, 'other name', ['E2E EAC other name'], $this->otherNames($c->id, TermId::OTHER_NAME_OTHER_FORM));
        $this->check($a, 'standardized name', ['E2E EAC standardized'], $this->otherNames($c->id, TermId::OTHER_NAME_STANDARDIZED));
        $rel = DB::table('relation')->join('actor_i18n as a', 'a.id', '=', 'relation.object_id')->leftJoin('relation_i18n as i', 'i.id', '=', 'relation.id')->where('relation.subject_id', $c->id)->first();
        $this->check($a, 'relation', 'E2E EAC related person|associative|1950-01-01|1960-12-31|E2E relation note', $rel ? "{$rel->authorized_form_of_name}|".strtolower((string) $this->termName($rel->type_id))."|{$rel->start_date}|{$rel->end_date}|{$rel->description}" : null);
        $this->page($a, '/actor/'.$this->slug($c->id), 'E2E EAC history');
    }

    private function modsXml(): void
    {
        $a = 'XML MODS';
        $log = $this->import('mods.xml', 'xml', 'mods');
        $this->check($a, 'job', true, str_contains($log, '1 record(s) imported'));
        $r = $this->io('E2E-MODS-1');
        $this->check($a, 'record created', true, (bool) $r);
        if (! $r) {
            return;
        }
        $this->check($a, 'title', 'E2E MODS item', $r->title);
        $this->check($a, 'access conditions', 'E2E MODS access', $r->access_conditions);
        $this->check($a, 'creator', true, (bool) preg_grep('/^Creation\|E2E MODS Creator\|/', $this->events($r->id)));
        $this->check($a, 'date', ['1975'], $this->eventDates($r->id));
        $this->check($a, 'subject', ['E2E MODS subject'], $this->accessPoints($r->id, 35));
        $this->check($a, 'repository', 'E2E MODS Repository', $r->repository_id ? DB::table('actor_i18n')->where('id', $r->repository_id)->value('authorized_form_of_name') : null);
        $this->page($a, '/'.$this->slug($r->id), 'E2E MODS item');
    }

    private function dcXml(): void
    {
        $a = 'XML Dublin Core';
        $log = $this->import('dc.xml', 'xml', 'dc');
        $this->check($a, 'job', true, str_contains($log, '1 record(s) imported'));
        $r = $this->io('E2E-DC-1');
        $this->check($a, 'record created', true, (bool) $r);
        if (! $r) {
            return;
        }
        $this->check($a, 'title', 'E2E DC item', $r->title);
        $this->check($a, 'description', 'E2E DC description', $r->scope_and_content);
        $this->check($a, 'format', 'E2E DC format', $r->extent_and_medium);
        $this->check($a, 'source', 'E2E DC source', $r->location_of_originals);
        $this->check($a, 'rights', 'E2E DC rights', $r->access_conditions);
        $ev = $this->events($r->id);
        $this->check($a, 'creator', true, (bool) preg_grep('/^Creation\|E2E DC Creator\|/', $ev));
        $this->check($a, 'publisher', true, (bool) preg_grep('/^Publication\|E2E DC Publisher\|/', $ev));
        $this->check($a, 'date', true, in_array('1980', $this->eventDates($r->id), true));
        $this->check($a, 'subject', ['E2E DC subject'], $this->accessPoints($r->id, 35));
        $this->check($a, 'coverage', ['E2E DC place'], $this->accessPoints($r->id, 42));
        $this->check($a, 'language', ['en'], $this->property($r->id, 'language'));
        $this->page($a, '/'.$this->slug($r->id), 'E2E DC description');
    }

    private function skos(): void
    {
        $a = 'SKOS';
        $log = $this->import('skos.rdf', 'skos', 'taxonomy');
        $this->check($a, 'job', true, str_contains($log, '2 record(s) imported'));
        $top = DB::table('term')->join('term_i18n as i', 'i.id', '=', 'term.id')->where('term.taxonomy_id', 35)->where('i.name', 'E2E SKOS top')->first();
        $this->check($a, 'top created', true, (bool) $top);
        if (! $top) {
            return;
        }
        $this->check($a, 'notation', 'E2E-1', $top->code);
        $this->check($a, 'scope note', ['E2E SKOS scope'], $this->notes($top->id, 122));
        $this->check($a, 'alt label', ['E2E SKOS alt'], DB::table('other_name')->join('other_name_i18n as n', 'n.id', '=', 'other_name.id')->where('object_id', $top->id)->pluck('n.name')->all());
        $child = DB::table('term')->join('term_i18n as i', 'i.id', '=', 'term.id')->where('term.taxonomy_id', 35)->where('i.name', 'E2E SKOS child')->first();
        $this->check($a, 'child parent', 'E2E SKOS top', $child ? $this->termName($child->parent_id) : null);
        $this->page($a, '/term/'.$this->slug($top->id), 'E2E SKOS top');
    }
}

<?php

/**
 * AccessionFormCrudTest - the accession add and edit form (QA tick list 09,
 * screens S1 and S21), field by field: saved on create (C), shown on the
 * record (R), reloaded and changed on edit (U), kept when another field is
 * edited (U2) and cleared (D).
 *
 * Bugs this pins (each test failed on the code before the fix):
 * - alternativeIdentifiers[], editEvents[] (ISAD Date(s)), creators and
 *   information_objects[] were posted but never read by store()/update();
 * - the Event(s) type list offered taxonomy 40 while accession_event stores
 *   taxonomy 83, so a migrated event's type came back unselected and the next
 *   save deleted the event;
 * - the alternative identifier type list read taxonomy 66 (deaccession scope)
 *   instead of 82.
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
use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccessionFormCrudTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->makeAdmin();
    }

    // ── helpers ─────────────────────────────────────────────────

    private function term(int $taxonomy, int $nth = 0): int
    {
        return (int) DB::table('term')->where('taxonomy_id', $taxonomy)->orderBy('id')->skip($nth)->value('id');
    }

    private function actorId(): int
    {
        $name = 'ZZ Creator '.Str::random(6);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en', 'parent_id' => 3]);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => Str::slug($name)]);

        return $id;
    }

    private ?int $io = null;

    /** One archival description per test (heratio_test holds none with a slug). */
    private function ioId(): int
    {
        if ($this->io) {
            return $this->io;
        }
        $title = 'ZZ linked description '.Str::random(6);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $rgt = (int) DB::table('information_object')->max('rgt');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => $rgt + 1, 'rgt' => $rgt + 2, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => Str::slug($title)]);

        return $this->io = $id;
    }

    /** A complete create payload: every field on the form. */
    private function fullPayload(array $extra = []): array
    {
        return array_replace_recursive([
            'identifier' => 'ZZ-CRUD-'.Str::random(8),
            'title' => 'ZZ crud title',
            'date' => '2026-03-04',
            'source_of_acquisition' => 'ZZ source',
            'location_information' => 'ZZ location',
            'acquisition_type_id' => $this->term(63),
            'resource_type_id' => $this->term(62),
            'processing_status_id' => $this->term(65),
            'processing_priority_id' => $this->term(64),
            'archival_history' => 'ZZ history',
            'scope_and_content' => 'ZZ scope',
            'appraisal' => 'ZZ appraisal text',
            'physical_characteristics' => 'ZZ condition',
            'received_extent_units' => 'ZZ 3 boxes',
            'processing_notes' => 'ZZ processing',
            'alternativeIdentifiers' => [['identifierType' => $this->term(82), 'identifier' => 'ZZ-ALT-1', 'note' => 'ZZ alt note']],
            'editEvents' => [['type' => $this->term(40), 'date' => 'circa 1950', 'startDate' => '1950', 'endDate' => '1952-06']],
            'events' => [['eventType' => $this->term(83), 'date' => '2026-02-01', 'agent' => 'ZZ agent', 'note' => 'ZZ event note']],
            'creators_present' => '1',
            'information_objects_present' => '1',
        ], $extra);
    }

    private function create(array $payload): int
    {
        $this->actingAs($this->admin)->post(route('accession.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();

        return (int) DB::table('accession')->where('identifier', $payload['identifier'])->value('id');
    }

    private function slug(int $id): string
    {
        return (string) DB::table('slug')->where('object_id', $id)->value('slug');
    }

    private function scalar(int $id): array
    {
        $a = (array) DB::table('accession')->where('id', $id)->first();
        $i = (array) DB::table('accession_i18n')->where('id', $id)->where('culture', 'en')->first();

        return $a + $i;
    }

    private function altIds(int $id): array
    {
        return DB::table('other_name')->join('other_name_i18n', 'other_name_i18n.id', '=', 'other_name.id')
            ->where('object_id', $id)->get(['type_id', 'name', 'note'])->map(fn ($r) => (array) $r)->all();
    }

    private function dates(int $id): array
    {
        return DB::table('event')->leftJoin('event_i18n', 'event_i18n.id', '=', 'event.id')
            ->where('object_id', $id)->get(['type_id', 'start_date', 'end_date', 'date'])->map(fn ($r) => (array) $r)->all();
    }

    private function related(int $id, int $type): array
    {
        return DB::table('relation')->where('object_id', $id)->where('type_id', $type)->orderBy('subject_id')->pluck('subject_id')->map('intval')->all();
    }

    // ── tests ───────────────────────────────────────────────────

    public function test_create_saves_every_field_and_the_record_shows_them(): void
    {
        $actor = $this->actorId();
        $io = $this->ioId();
        $id = $this->create($this->fullPayload(['creators' => [$actor], 'information_objects' => [$io]]));
        $this->assertGreaterThan(0, $id);

        $row = $this->scalar($id);
        foreach (['title' => 'ZZ crud title', 'date' => '2026-03-04', 'source_of_acquisition' => 'ZZ source', 'location_information' => 'ZZ location',
            'archival_history' => 'ZZ history', 'scope_and_content' => 'ZZ scope', 'appraisal' => 'ZZ appraisal text',
            'physical_characteristics' => 'ZZ condition', 'received_extent_units' => 'ZZ 3 boxes', 'processing_notes' => 'ZZ processing'] as $k => $v) {
            $this->assertSame($v, (string) $row[$k], $k);
        }
        $this->assertSame($this->term(63), (int) $row['acquisition_type_id']);
        $this->assertSame($this->term(62), (int) $row['resource_type_id']);
        $this->assertSame($this->term(65), (int) $row['processing_status_id']);
        $this->assertSame($this->term(64), (int) $row['processing_priority_id']);

        $this->assertSame([['type_id' => $this->term(82), 'name' => 'ZZ-ALT-1', 'note' => 'ZZ alt note']], $this->altIds($id));
        $this->assertSame([['type_id' => $this->term(40), 'start_date' => '1950-01-01', 'end_date' => '1952-06-30', 'date' => 'circa 1950']], $this->dates($id));
        $this->assertSame([$actor], $this->related($id, TermId::RELATION_CREATION));
        $this->assertSame([$io], $this->related($id, TermId::RELATION_ACCESSION));
        $this->assertSame(1, DB::table('accession_event')->where('accession_id', $id)->where('type_id', $this->term(83))->count());

        $page = $this->actingAs($this->admin)->get(route('accession.show', $this->slug($id)))->assertOk();
        foreach (['ZZ crud title', 'ZZ source', 'ZZ location', 'ZZ history', 'ZZ scope', 'ZZ appraisal text', 'ZZ condition',
            'ZZ 3 boxes', 'ZZ processing', 'ZZ-ALT-1', 'ZZ alt note', 'circa 1950', 'ZZ agent', 'ZZ event note',
            DB::table('actor_i18n')->where('id', $actor)->value('authorized_form_of_name'),
            DB::table('information_object_i18n')->where('id', $io)->where('culture', 'en')->value('title')] as $text) {
            $page->assertSee($text);
        }
        foreach ([63, 62, 65, 64] as $tax) {
            $page->assertSee(DB::table('term_i18n')->where('id', $this->term($tax))->where('culture', 'en')->value('name'));
        }
    }

    public function test_edit_form_reloads_stored_values_with_their_ids(): void
    {
        $actor = $this->actorId();
        $io = $this->ioId();
        $id = $this->create($this->fullPayload(['creators' => [$actor], 'information_objects' => [$io]]));
        $altId = DB::table('other_name')->where('object_id', $id)->value('id');
        $dateId = DB::table('event')->where('object_id', $id)->value('id');

        $html = $this->actingAs($this->admin)->get(route('accession.edit', $this->slug($id)))->assertOk()->getContent();
        $this->assertStringContainsString('name="alternativeIdentifiers[0][id]" value="'.$altId.'"', $html);
        $this->assertStringContainsString('value="ZZ-ALT-1"', $html);
        $this->assertStringContainsString('ZZ alt note</textarea>', $html);
        $this->assertStringContainsString('name="editEvents[0][id]" value="'.$dateId.'"', $html);
        $this->assertStringContainsString('value="circa 1950"', $html);
        $this->assertStringContainsString('value="1950-01-01"', $html);
        $this->assertStringContainsString('value="1952-06-30"', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$actor.'" selected>/', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$io.'" selected>/', $html);
        foreach (['title' => 'ZZ crud title', 'date' => '2026-03-04'] as $name => $v) {
            $this->assertMatchesRegularExpression('/name="'.$name.'"[^>]*\s*value="'.preg_quote($v, '/').'"/s', $html, $name);
        }
        foreach (['source_of_acquisition' => 'ZZ source', 'processing_notes' => 'ZZ processing', 'appraisal' => 'ZZ appraisal text'] as $name => $v) {
            $this->assertMatchesRegularExpression('/name="'.$name.'"[^>]*>'.preg_quote($v, '/').'</', $html, $name);
        }
        foreach (['acquisition_type_id' => 63, 'resource_type_id' => 62, 'processing_status_id' => 65, 'processing_priority_id' => 64] as $name => $tax) {
            $this->assertMatchesRegularExpression('/<option value="'.$this->term($tax).'"\s+selected/', $html, $name);
        }
    }

    public function test_select_option_sources(): void
    {
        $choices = (new \AhgAccessionManage\Services\AccessionService('en'))->getFormChoices();
        $taxonomy = fn ($rows) => DB::table('term')->whereIn('id', collect($rows)->pluck('id'))->distinct()->pluck('taxonomy_id')->map('intval')->all();
        $this->assertSame([63], $taxonomy($choices['acquisitionTypes']));
        $this->assertSame([62], $taxonomy($choices['resourceTypes']));
        $this->assertSame([65], $taxonomy($choices['processingStatuses']));
        $this->assertSame([64], $taxonomy($choices['processingPriorities']));
        $this->assertSame([40], $taxonomy($choices['eventTypes']));
        $this->assertSame([83], $taxonomy($choices['accessionEventTypes']));
        $this->assertSame([82], $taxonomy($choices['altIdentifierTypes']));

        // The Event(s) table offers taxonomy 83, so a stored event's type is preselected.
        $id = $this->create($this->fullPayload());
        $html = $this->actingAs($this->admin)->get(route('accession.edit', $this->slug($id)))->getContent();
        $this->assertMatchesRegularExpression('/name="events\[0\]\[eventType\]".*?<option value="'.$this->term(83).'"\s+selected/s', $html);
    }

    public function test_saving_unchanged_keeps_accession_events_and_other_rows(): void
    {
        $id = $this->create($this->fullPayload(['creators' => [$this->actorId()]]));
        $eventId = (int) DB::table('accession_event')->where('accession_id', $id)->value('id');
        $altId = (int) DB::table('other_name')->where('object_id', $id)->value('id');
        $dateId = (int) DB::table('event')->where('object_id', $id)->value('id');
        $creators = $this->related($id, TermId::RELATION_CREATION);

        // Post back exactly what the edit form holds (with the ids), changing only the title.
        $this->actingAs($this->admin)->post(route('accession.update', $this->slug($id)), $this->fullPayload([
            'identifier' => DB::table('accession')->where('id', $id)->value('identifier'),
            'title' => 'ZZ crud title changed',
            'alternativeIdentifiers' => [['id' => $altId]],
            'editEvents' => [['id' => $dateId]],
            'events' => [['id' => $eventId]],
            'creators' => $creators,
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('ZZ crud title changed', $this->scalar($id)['title']);
        $row = $this->scalar($id);
        foreach (['date' => '2026-03-04', 'source_of_acquisition' => 'ZZ source', 'location_information' => 'ZZ location', 'archival_history' => 'ZZ history',
            'scope_and_content' => 'ZZ scope', 'appraisal' => 'ZZ appraisal text', 'physical_characteristics' => 'ZZ condition',
            'received_extent_units' => 'ZZ 3 boxes', 'processing_notes' => 'ZZ processing', 'acquisition_type_id' => $this->term(63),
            'resource_type_id' => $this->term(62), 'processing_status_id' => $this->term(65), 'processing_priority_id' => $this->term(64)] as $k => $v) {
            $this->assertSame((string) $v, (string) $row[$k], "U2: {$k} kept");
        }
        $this->assertSame([$eventId], DB::table('accession_event')->where('accession_id', $id)->pluck('id')->map('intval')->all());
        $this->assertSame([$altId], DB::table('other_name')->where('object_id', $id)->pluck('id')->map('intval')->all());
        $this->assertSame([$dateId], DB::table('event')->where('object_id', $id)->pluck('id')->map('intval')->all());
        $this->assertSame($creators, $this->related($id, TermId::RELATION_CREATION));
    }

    public function test_update_changes_each_field(): void
    {
        $id = $this->create($this->fullPayload(['creators' => [$this->actorId()]]));
        $altId = (int) DB::table('other_name')->where('object_id', $id)->value('id');
        $dateId = (int) DB::table('event')->where('object_id', $id)->value('id');
        $newActor = $this->actorId();

        $this->actingAs($this->admin)->post(route('accession.update', $this->slug($id)), [
            'identifier' => DB::table('accession')->where('id', $id)->value('identifier'),
            'title' => 'ZZ new title', 'date' => '2025-12-31', 'source_of_acquisition' => 'ZZ new source',
            'location_information' => 'ZZ new location', 'archival_history' => 'ZZ new history', 'scope_and_content' => 'ZZ new scope',
            'appraisal' => 'ZZ new appraisal', 'physical_characteristics' => 'ZZ new condition', 'received_extent_units' => 'ZZ new extent',
            'processing_notes' => 'ZZ new processing',
            'acquisition_type_id' => $this->term(63, 1), 'resource_type_id' => $this->term(62, 1),
            'processing_status_id' => $this->term(65, 1), 'processing_priority_id' => $this->term(64, 1),
            'alternativeIdentifiers' => [['id' => $altId, 'identifierType' => $this->term(82), 'identifier' => 'ZZ-ALT-2', 'note' => 'ZZ alt note 2']],
            'editEvents' => [['id' => $dateId, 'type' => $this->term(40, 1), 'date' => '1960s', 'startDate' => '19600101', 'endDate' => '1969']],
            'creators_present' => '1', 'creators' => [$newActor],
            'information_objects_present' => '1', 'information_objects' => [$this->ioId()],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $row = $this->scalar($id);
        $html = $this->actingAs($this->admin)->get(route('accession.edit', $this->slug($id)))->assertOk()->getContent();
        foreach (['title' => 'ZZ new title', 'date' => '2025-12-31', 'source_of_acquisition' => 'ZZ new source', 'location_information' => 'ZZ new location',
            'archival_history' => 'ZZ new history', 'scope_and_content' => 'ZZ new scope', 'appraisal' => 'ZZ new appraisal',
            'physical_characteristics' => 'ZZ new condition', 'received_extent_units' => 'ZZ new extent', 'processing_notes' => 'ZZ new processing'] as $k => $v) {
            $this->assertSame($v, (string) $row[$k], $k);
            $q = preg_quote($v, '/');
            $this->assertMatchesRegularExpression('/name="'.$k.'"[^>]*(value="'.$q.'"|>\s*'.$q.'<)/s', $html, "{$k} reloads");
        }
        foreach (['acquisition_type_id' => 63, 'resource_type_id' => 62, 'processing_status_id' => 65, 'processing_priority_id' => 64] as $k => $tax) {
            $this->assertSame($this->term($tax, 1), (int) $row[$k], $k);
        }
        $this->assertSame([['type_id' => $this->term(82), 'name' => 'ZZ-ALT-2', 'note' => 'ZZ alt note 2']], $this->altIds($id));
        $this->assertSame([$altId], DB::table('other_name')->where('object_id', $id)->pluck('id')->map('intval')->all(), 'updated in place');
        $this->assertSame([['type_id' => $this->term(40, 1), 'start_date' => '1960-01-01', 'end_date' => '1969-12-31', 'date' => '1960s']], $this->dates($id));
        $this->assertSame([$newActor], $this->related($id, TermId::RELATION_CREATION));
        $this->assertSame([$this->ioId()], $this->related($id, TermId::RELATION_ACCESSION));
    }

    public function test_clearing_saves_empty(): void
    {
        $id = $this->create($this->fullPayload(['creators' => [$this->actorId()], 'information_objects' => [$this->ioId()]]));

        $this->actingAs($this->admin)->post(route('accession.update', $this->slug($id)), [
            'identifier' => DB::table('accession')->where('id', $id)->value('identifier'),
            'title' => '', 'date' => '', 'source_of_acquisition' => '', 'location_information' => '', 'archival_history' => '',
            'scope_and_content' => '', 'appraisal' => '', 'physical_characteristics' => '', 'received_extent_units' => '',
            'processing_notes' => '', 'acquisition_type_id' => '', 'resource_type_id' => '', 'processing_status_id' => '', 'processing_priority_id' => '',
            'alternativeIdentifiers' => [['identifierType' => '', 'identifier' => '', 'note' => '']],
            'editEvents' => [['type' => '', 'date' => '', 'startDate' => '', 'endDate' => '']],
            'events' => [['eventType' => '', 'date' => '', 'agent' => '', 'note' => '']],
            'creators_present' => '1', 'information_objects_present' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $row = $this->scalar($id);
        foreach (['title', 'date', 'source_of_acquisition', 'location_information', 'archival_history', 'scope_and_content', 'appraisal',
            'physical_characteristics', 'received_extent_units', 'processing_notes', 'acquisition_type_id', 'resource_type_id',
            'processing_status_id', 'processing_priority_id'] as $k) {
            $this->assertEmpty($row[$k], $k);
        }
        $this->assertSame([], $this->altIds($id));
        $this->assertSame([], $this->dates($id));
        $this->assertSame([], $this->related($id, TermId::RELATION_CREATION));
        $this->assertSame([], $this->related($id, TermId::RELATION_ACCESSION));
        $this->assertSame(0, DB::table('accession_event')->where('accession_id', $id)->count());
    }

    public function test_a_form_without_the_linked_groups_leaves_them_alone(): void
    {
        $actor = $this->actorId();
        $id = $this->create($this->fullPayload(['creators' => [$actor]]));
        // An API-style save that does not carry the multi-row groups.
        $this->actingAs($this->admin)->post(route('accession.update', $this->slug($id)), [
            'identifier' => DB::table('accession')->where('id', $id)->value('identifier'), 'title' => 'ZZ only title',
        ])->assertRedirect();
        $this->assertSame([$actor], $this->related($id, TermId::RELATION_CREATION));
        $this->assertCount(1, $this->altIds($id));
        $this->assertCount(1, $this->dates($id));
    }

    public function test_wrong_type_taxonomies_are_refused(): void
    {
        $this->actingAs($this->admin)->post(route('accession.store'), $this->fullPayload([
            'alternativeIdentifiers' => [['identifierType' => $this->term(66), 'identifier' => 'X']],
            'editEvents' => [['type' => $this->term(83), 'date' => 'x']],
        ]))->assertSessionHasErrors(['alternativeIdentifiers.0.identifierType', 'editEvents.0.type']);
    }

    public function test_donor_fields_are_saved_shown_and_cleared(): void
    {
        $id = $this->create($this->fullPayload([
            'donor_name' => 'ZZ Donor '.Str::random(5), 'donor_contact_person' => 'ZZ Person', 'donor_telephone' => '+27 11 000 0001',
            'donor_fax' => '+27 11 000 0002', 'donor_email' => 'zz.donor@example.test', 'donor_url' => 'https://zz.example.test',
            'donor_street_address' => '1 ZZ Street', 'donor_region' => 'ZZ Region', 'donor_country' => 'ZA', 'donor_postal_code' => '0001',
            'donor_city' => 'ZZ City', 'donor_latitude' => '-25.7', 'donor_longitude' => '28.2', 'donor_contact_type' => 'ZZ Type', 'donor_note' => 'ZZ donor note',
        ]));
        $donor = (new \AhgAccessionManage\Services\AccessionService('en'))->getDonors($id)->first();
        $this->assertNotNull($donor);
        $page = $this->actingAs($this->admin)->get(route('accession.show', $this->slug($id)))->assertOk();
        foreach (['ZZ Person', '+27 11 000 0001', '+27 11 000 0002', 'zz.donor@example.test', 'https://zz.example.test', '1 ZZ Street',
            'ZZ Region', 'ZA', '0001', 'ZZ City', '-25.7', '28.2', 'ZZ Type', 'ZZ donor note'] as $v) {
            $page->assertSee($v);
        }

        // Edit form: the donors[] block carries the stored contact; change one field, keep the rest.
        $html = $this->actingAs($this->admin)->get(route('accession.edit', $this->slug($id)))->getContent();
        $this->assertStringContainsString('name="donors[0][telephone]" value="+27 11 000 0001"', $html);
        preg_match_all('/name="donors\[0\]\[(\w+)\]" value="([^"]*)"/', $html, $m);
        $entry = array_combine($m[1], array_map('html_entity_decode', $m[2]));
        $entry['telephone'] = '+27 11 999 9999';
        $this->actingAs($this->admin)->post(route('accession.update', $this->slug($id)), [
            'identifier' => DB::table('accession')->where('id', $id)->value('identifier'), 'donors' => [$entry],
        ])->assertRedirect();
        $contact = (new \AhgDonorManage\Services\DonorService('en'))->getContacts((int) $donor->id)->first();
        $this->assertSame('+27 11 999 9999', $contact->telephone);
        $this->assertSame('ZZ Person', $contact->contact_person, 'U2');
        $this->assertSame('ZZ City', $contact->city, 'U2');

        $entry = array_map(fn ($v) => '', $entry) + [];
        $entry['id'] = (string) $donor->id;
        $entry['name'] = $donor->name;
        $this->actingAs($this->admin)->post(route('accession.update', $this->slug($id)), [
            'identifier' => DB::table('accession')->where('id', $id)->value('identifier'), 'donors' => [$entry],
        ])->assertRedirect();
        $contact = (new \AhgDonorManage\Services\DonorService('en'))->getContacts((int) $donor->id)->first();
        $this->assertTrue($contact === null || (empty($contact->telephone) && empty($contact->contact_person)), 'D: cleared contact');
    }

    public function test_custom_fields_round_trip(): void
    {
        $defs = [];
        foreach (['text' => 'ZZ cf text', 'textarea' => 'ZZ cf area', 'number' => '42', 'date' => '2026-01-02', 'url' => 'https://cf.example.test', 'boolean' => '1'] as $type => $v) {
            $defs[$type] = DB::table('custom_field_definition')->insertGetId([
                'field_key' => 'zz_cf_'.$type.'_'.Str::random(4), 'field_label' => 'ZZ CF '.$type, 'field_type' => $type,
                'entity_type' => 'accession', 'is_active' => 1, 'is_visible_edit' => 1, 'is_visible_public' => 1,
            ]);
        }
        $key = fn ($t) => DB::table('custom_field_definition')->where('id', $defs[$t])->value('field_key');
        $cf = [$key('text') => 'ZZ cf text', $key('textarea') => 'ZZ cf area', $key('number') => '42', $key('date') => '2026-01-02',
            $key('url') => 'https://cf.example.test', $key('boolean') => '1'];
        $id = $this->create($this->fullPayload(['cf_present' => '1', 'cf' => $cf]));
        $page = $this->actingAs($this->admin)->get(route('accession.show', $this->slug($id)))->assertOk();
        foreach (['ZZ cf text', 'ZZ cf area', '42', 'https://cf.example.test'] as $v) {
            $page->assertSee($v);
        }
        $this->assertSame(6, DB::table('custom_field_value')->where('object_id', $id)->count());

        // U + U2: change one, post the rest back unchanged.
        $this->actingAs($this->admin)->post(route('accession.update', $this->slug($id)), [
            'identifier' => DB::table('accession')->where('id', $id)->value('identifier'), 'cf_present' => '1', 'cf' => [$key('text') => 'ZZ cf changed'] + $cf,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $page = $this->actingAs($this->admin)->get(route('accession.show', $this->slug($id)));
        foreach (['ZZ cf changed', 'ZZ cf area', '42', 'https://cf.example.test'] as $v) {
            $page->assertSee($v);
        }

        // Clear all (unticked checkbox posts nothing).
        $this->actingAs($this->admin)->post(route('accession.update', $this->slug($id)), [
            'identifier' => DB::table('accession')->where('id', $id)->value('identifier'), 'cf_present' => '1',
            'cf' => [$key('text') => '', $key('textarea') => '', $key('number') => '', $key('date') => '', $key('url') => ''],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([0], DB::table('custom_field_value')->where('object_id', $id)->pluck('value_boolean')->map('intval')->all());
    }

    public function test_add_accrual_links_the_new_accession_to_its_parent(): void
    {
        $parent = $this->create($this->fullPayload());
        $this->actingAs($this->admin)->get(route('accession.create', ['accession' => $this->slug($parent)]))->assertOk()
            ->assertSee('name="accession" value="'.$this->slug($parent).'"', false);
        $child = $this->create($this->fullPayload(['accession' => $this->slug($parent)]));
        $this->assertTrue(DB::table('relation')->where('subject_id', $child)->where('object_id', $parent)->where('type_id', TermId::RELATION_ACCRUAL)->exists());
        $this->actingAs($this->admin)->get(route('accession.show', $this->slug($parent)))->assertSee(route('accession.show', $this->slug($child)), false);
    }

    private function makeAdmin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'acc-crud-'.$id, 'email' => uniqid('acc-crud-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }
}

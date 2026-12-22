<?php

/**
 * RicActivityLinksTest - a serialised activity says what it resulted in and
 * who carried it out (OpenRiC provenance events 6.2 and 6.3), and leaves out
 * a draft record for a guest.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Services\AclService;
use AhgCore\Support\StatusRow;
use AhgRic\Services\RicSerializationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RicActivityLinksTest extends TestCase
{
    use DatabaseTransactions;

    private function object(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(string $slug, bool $published): int
    {
        $id = $this->object('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'lft' => 990000000 + $id, 'rgt' => 990000001 + $id]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $slug]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);
        StatusRow::set($id, 158, $published ? 160 : 159);

        return $id;
    }

    private function link(int $subject, int $object, string $predicate): void
    {
        $id = $this->object('QubitRelation');
        DB::table('relation')->insert(['id' => $id, 'subject_id' => $subject, 'object_id' => $object, 'source_culture' => 'en']);
        DB::table('ric_relation_meta')->insert(['relation_id' => $id, 'rico_predicate' => $predicate]);
    }

    public function test_activity_lists_visible_results_and_typed_performers(): void
    {
        AclService::forgetUser();
        $u = uniqid();
        $activity = $this->object('RicActivity');
        DB::table('ric_activity')->insert(['id' => $activity, 'type_id' => 'production', 'start_date' => '1960-01-01', 'source_culture' => 'en']);
        $published = $this->record("ricact-pub-$u", true);
        $draft = $this->record("ricact-draft-$u", false);
        $person = $this->object('QubitActor');
        DB::table('actor')->insert(['id' => $person, 'entity_type_id' => TermId::ACTOR_ENTITY_PERSON, 'source_culture' => 'en']);
        DB::table('slug')->insert(['object_id' => $person, 'slug' => "ricact-person-$u"]);
        StatusRow::set($person, 158, 160); // guests see published agents only

        $this->link($activity, $published, 'rico:resultsOrResultedIn');
        $this->link($draft, $activity, 'rico:resultsOrResultedFrom');
        $this->link($activity, $person, 'rico:isOrWasPerformedBy');

        $json = app(RicSerializationService::class)->serializeActivity($activity);

        $this->assertSame('rico:Activity', $json['@type']);
        $this->assertStringEndsWith('/activity-type/production', $json['rico:hasActivityType']['@id']);
        $results = array_column($json['rico:resultsOrResultedIn'] ?? [], '@id');
        $this->assertCount(1, $results, 'the draft is left out for a guest');
        $this->assertStringEndsWith("/ricact-pub-$u", $results[0]);
        $this->assertSame('rico:Record', $json['rico:resultsOrResultedIn'][0]['@type']);
        $this->assertSame('rico:Person', $json['rico:isOrWasPerformedBy'][0]['@type']);
        $this->assertStringEndsWith("/ricact-person-$u", $json['rico:isOrWasPerformedBy'][0]['@id']);
    }

    public function test_function_lists_its_linked_activities(): void
    {
        $fn = $this->object('QubitFunctionObject');
        DB::table('function_object')->insert(['id' => $fn, 'source_culture' => 'en']);
        $linked = $this->object('RicActivity');
        $other = $this->object('RicActivity');
        foreach ([$linked, $other] as $a) {
            DB::table('ric_activity')->insert(['id' => $a, 'type_id' => 'production', 'source_culture' => 'en']);
        }
        $this->link($linked, $fn, 'rico:isOrWasRegulatedBy');

        $json = json_encode(app(RicSerializationService::class)->serializeFunction($fn), JSON_UNESCAPED_SLASHES);
        $this->assertStringContainsString('/activity/'.$linked.'"', $json);
        $this->assertStringNotContainsString('/activity/'.$other.'"', $json);
    }
}

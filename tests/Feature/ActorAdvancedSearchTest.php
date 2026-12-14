<?php

/**
 * Authority record browse: the Advanced search, the relationship search and the
 * sidebar filters return the right records. Every one of them used to answer
 * "No results" or be ignored.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgActorManage\Services\ActorBrowseService;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActorAdvancedSearchTest extends TestCase
{
    use DatabaseTransactions;

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function actor(string $name, array $i18n = [], array $row = [], int $status = 160): int
    {
        $id = $this->obj('QubitActor');
        DB::table('actor')->insert($row + ['id' => $id, 'parent_id' => 3, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert($i18n + ['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qadv-'.$id]);
        AclService::setActorPublicationStatus($id, $status);

        return $id;
    }

    private function otherName(int $actor, int $type, string $name): void
    {
        $id = (int) DB::table('other_name')->insertGetId(['object_id' => $actor, 'type_id' => $type, 'source_culture' => 'en']);
        DB::table('other_name_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name]);
    }

    private function term(int $taxonomy, string $name, ?int $parent = 110): int
    {
        $id = $this->obj('QubitTerm');
        DB::table('term')->insert(['id' => $id, 'taxonomy_id' => $taxonomy, 'parent_id' => $parent, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name]);

        return $id;
    }

    /** The test records found, by the letter at the end of their name. */
    private function found(array $q): string
    {
        $html = $this->get('/actor/browse?'.http_build_query($q + ['limit' => 100]))->assertOk()->getContent();
        preg_match_all('~href="[^"]*/qadv-(\d+)"~', $html, $m);
        $l = DB::table('actor_i18n')->whereIn('id', array_unique($m[1]))->where('culture', 'en')->pluck('authorized_form_of_name')
            ->map(fn ($n) => substr($n, -1))->all();
        sort($l);

        return implode('', $l);
    }

    public function test_each_field_finds_its_own_text_and_criteria_combine(): void
    {
        $a = $this->actor('Qadvsearch A', ['dates_of_existence' => 'zzdates', 'history' => 'zzhistory 50% done', 'places' => 'zzplaces', 'legal_status' => 'zzlegal',
            'general_context' => 'zzcontext', 'institution_responsible_identifier' => 'zzinst', 'sources' => 'zzsources'], ['description_identifier' => 'zzident']);
        $this->otherName($a, 148, 'zzparallel');
        $this->otherName($a, 149, 'zzother');
        $this->otherName($a, 165, 'zzstandard');
        $this->actor('Qadvsearch B', ['history' => 'zzhistory 500 done']);
        $this->actor('Qadvsearch C', ['history' => 'zzhistory draft'], [], 159);

        foreach (['authorizedFormOfName' => 'Qadvsearch A', 'datesOfExistence' => 'zzdates', 'places' => 'zzplaces', 'legalStatus' => 'zzlegal', 'generalContext' => 'zzcontext',
            'institutionResponsibleIdentifier' => 'zzinst', 'sources' => 'zzsources', 'descriptionIdentifier' => 'zzident', 'parallelNames' => 'zzparallel', 'otherNames' => 'zzother'] as $field => $text) {
            $this->assertSame('A', $this->found(['sq0' => $text, 'sf0' => $field]), $field);
            $this->assertSame('', $this->found(['sq0' => $text, 'sf0' => $field === 'places' ? 'sources' : 'places']), "$field only in its own field");
        }
        $this->assertSame('A', $this->found(['sq0' => 'zzstandard', 'sf0' => 'otherNames']));
        $this->assertSame('A', $this->found(['sq0' => 'zzlegal']), 'any field');
        $this->assertSame('AB', $this->found(['sq0' => 'zzhistory', 'sf0' => 'history']), 'a draft stays hidden');
        $this->assertSame('A', $this->found(['sq0' => '50% done']), 'a percent sign is just a percent sign');

        $h = ['sq0' => 'zzhistory', 'sf0' => 'history'];
        $this->assertSame('A', $this->found($h + ['so1' => 'and', 'sq1' => 'zzplaces']));
        $this->assertSame('B', $this->found($h + ['so1' => 'not', 'sq1' => 'zzplaces']));
        $this->assertSame('AB', $this->found(['sq0' => 'zzplaces', 'so1' => 'or', 'sq1' => 'Qadvsearch B', 'sf1' => 'authorizedFormOfName']), 'or never brings the draft back');
        $this->assertSame('', $this->found($h + ['entityType' => 132]), 'criteria combine with the filters');
        $this->assertSame('B', $this->found(['subquery' => 'Qadvsearch', 'emptyField' => 'places']));
        $this->assertSame('', $this->found(['subquery' => 'Qadvsearch', 'emptyField' => 'history']));
        $this->assertSame('B', $this->found(['subquery' => 'Qadvsearch', 'emptyField' => 'descriptionIdentifier']));

        $html = $this->get('/actor/browse?'.http_build_query($h + ['so1' => 'not', 'sq1' => 'zzplaces', 'sf1' => 'places']))->getContent();
        $this->assertMatchesRegularExpression('/name="sq1" value="zzplaces"/', $html, 'the form shows the second row again');
    }

    public function test_relationship_search_works_from_both_sides(): void
    {
        [$a, $b, $c, $d] = [$this->actor('Qadvsearch A'), $this->actor('Qadvsearch B'), $this->actor('Qadvsearch C'), $this->actor('Qadvsearch D', [], [], 159)];
        $family = $this->term(ActorBrowseService::ACTOR_RELATION_TYPE_TAXONOMY, 'QA family');
        $parent = $this->term(ActorBrowseService::ACTOR_RELATION_TYPE_TAXONOMY, 'QA parent of', $family);
        $owner = $this->term(ActorBrowseService::ACTOR_RELATION_TYPE_TAXONOMY, 'QA owner of');
        foreach ([[$a, $b, $parent], [$a, $c, $owner], [$c, $d, $owner]] as [$s, $o, $t]) {
            DB::table('relation')->insert(['id' => $this->obj('QubitRelation'), 'subject_id' => $s, 'object_id' => $o, 'type_id' => $t, 'source_culture' => 'en']);
        }
        $this->assertSame('AB', $this->found(['relatedType' => $parent]));
        $this->assertSame('AB', $this->found(['relatedType' => $family]), 'a category covers its types');
        $this->assertSame('BC', $this->found(['relatedAuthority' => 'Qadvsearch A']));
        $this->assertSame('B', $this->found(['relatedAuthority' => 'Qadvsearch A', 'relatedType' => $parent]));
        $this->assertSame('', $this->found(['relatedAuthority' => 'Qadvsearch D']), 'a draft record is not confirmed by its name');
        $this->get('/actor/browse')->assertSee('QA family')->assertSee('- QA parent of')->assertDontSee('<option value="159"', false);
    }

    public function test_sidebar_filters_narrow_the_list(): void
    {
        $a = $this->actor('Qadvsearch A');
        $this->actor('Qadvsearch B');
        DB::table('actor_i18n')->insert(['id' => $a, 'culture' => 'cy', 'authorized_form_of_name' => 'Qadvsearch Welsh']);
        foreach (['occupation' => ActorBrowseService::OCCUPATION_TAXONOMY, 'place' => 42, 'subject' => 35] as $param => $taxonomy) {
            $t = $this->term($taxonomy, 'QA '.$param);
            DB::table('object_term_relation')->insert(['id' => $this->obj('QubitObjectTermRelation'), 'object_id' => $a, 'term_id' => $t]);
            $this->assertSame('A', $this->found([$param => $t]), $param);
            $this->get('/actor/browse')->assertSee("{$param}={$t}", false);
        }
        $this->get('/actor/qadv-'.$a)->assertOk()->assertSee('QA occupation');
        $this->assertSame('A', $this->found(['languages' => 'cy', 'subquery' => 'Qadvsearch']));
        $media = $this->term(46, 'QA media');
        DB::table('digital_object')->insert(['id' => $this->obj('QubitDigitalObject'), 'object_id' => $a, 'usage_id' => 140, 'media_type_id' => $media, 'name' => 'a.jpg', 'path' => '/x/']);
        $this->assertSame('A', $this->found(['mediaType' => $media]));
        $this->assertSame('A', $this->found(['hasDigitalObject' => 1, 'subquery' => 'Qadvsearch']));
    }
}

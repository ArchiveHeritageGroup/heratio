<?php

namespace Tests\Feature;

use AhgRic\Services\MandateService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1848: one Act linked to two agents (and a function) shows on each
 * agent's page, lists both from its own page with dates, and keeps the
 * ISAAR mandates text untouched.
 */
class Mandates1848Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
    }

    private function agent(string $name, ?string $mandatesText = null): array
    {
        $id = $this->obj('QubitActor');
        DB::table('actor')->insert(['id' => $id, 'parent_id' => 3, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name, 'mandates' => $mandatesText]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-mandate-agent-'.$id]);

        return [$id, 'qa-mandate-agent-'.$id];
    }

    public function test_an_act_linked_to_two_agents_shows_on_both_and_on_its_own_page(): void
    {
        $this->signInAsAdmin();
        [$a1, $s1] = $this->agent('QA Department of Records', 'Established under the QA Records Act.');
        [$a2, $s2] = $this->agent('QA Provincial Archives');

        // Agent 1: a new mandate, made from the text mention.
        $this->get(route('mandates.index', ['actor', $s1]))->assertOk()->assertSee('Established under the QA Records Act.');
        $this->post(route('mandates.store', ['actor', $s1]), [
            'mode' => 'new', 'title' => 'QA Records Act', 'type_id' => 'law', 'citation' => 'Act 43 of 1996',
            'jurisdiction' => 'QA', 'in_force_from' => '1997-01-01', 'start_date' => '1997-01-01',
        ])->assertRedirect(route('mandates.index', ['actor', $s1]));
        $rule = (int) DB::table('ric_rule')->where('citation', 'Act 43 of 1996')->value('id');
        $this->assertGreaterThan(0, $rule);

        // Agent 2: the same Act, picked from the list, with its own dates.
        $this->post(route('mandates.store', ['actor', $s2]), ['mode' => 'existing', 'rule_id' => $rule, 'start_date' => '2001-04-01', 'end_date' => '2010-03-31'])
            ->assertRedirect();
        $this->post(route('mandates.store', ['actor', $s2]), ['mode' => 'new'])->assertSessionHasErrors('title');

        $this->get(route('actor.show', $s1))->assertOk()->assertSee('QA Records Act')->assertSee('Established under the QA Records Act.');
        $this->get(route('actor.show', $s2))->assertOk()->assertSee('QA Records Act')->assertSee('2001-04-01');

        $ruleSlug = DB::table('slug')->where('object_id', $rule)->value('slug');
        $this->get(route('ric.entities.show', ['rules', $ruleSlug]))->assertOk()
            ->assertSee('QA Department of Records')->assertSee('QA Provincial Archives')->assertSee('2010-03-31')->assertSee('Act 43 of 1996');

        // The text field was not touched.
        $this->assertSame('Established under the QA Records Act.', DB::table('actor_i18n')->where('id', $a1)->value('mandates'));

        // Removing a link keeps the mandate.
        $link = (int) DB::table('ahg_mandate_link')->where('entity_id', $a2)->value('id');
        $this->delete(route('mandates.destroy', ['actor', $s2, $link]))->assertRedirect();
        $this->assertTrue(DB::table('ric_rule')->where('id', $rule)->exists());
        $this->assertSame(1, DB::table('ahg_mandate_link')->where('rule_id', $rule)->count());
    }

    public function test_functions_link_to_mandates_and_starter_lists_load_once(): void
    {
        $this->signInAsAdmin();
        $f = $this->obj('QubitFunctionObject');
        DB::table('function_object')->insert(['id' => $f, 'source_culture' => 'en']);
        DB::table('function_object_i18n')->insert(['id' => $f, 'culture' => 'en', 'authorized_form_of_name' => 'QA Records management']);
        DB::table('slug')->insert(['object_id' => $f, 'slug' => 'qa-mandate-fn-'.$f]);

        $svc = new MandateService('en');
        $rows = [['title' => 'QA Starter Act', 'type_id' => 'law', 'citation' => 'QA-START-1'], ['title' => 'QA Starter Policy', 'type_id' => 'policy']];
        $this->assertSame(2, $svc->importStarterList($rows));
        $this->assertSame(0, $svc->importStarterList($rows), 'a second load adds nothing');

        $rule = (int) DB::table('ric_rule')->where('citation', 'QA-START-1')->value('id');
        $this->post(route('mandates.store', ['function', 'qa-mandate-fn-'.$f]), ['mode' => 'existing', 'rule_id' => $rule])->assertRedirect();
        $this->get(route('function.show', 'qa-mandate-fn-'.$f))->assertOk()->assertSee('QA Starter Act');

        $doc = app(\AhgRic\Services\RicSerializationService::class)->serializeFunction($f);
        $this->assertSame('QA-START-1', $doc['rico:isOrWasRegulatedBy'][0]['rico:identifier']);
    }
}

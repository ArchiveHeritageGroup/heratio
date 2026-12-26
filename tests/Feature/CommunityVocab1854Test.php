<?php

namespace Tests\Feature;

use AhgCore\Services\AclService;
use AhgCore\Services\TermProtocolGate;
use AhgTermTaxonomy\Services\CommunityVocabService;
use AhgTermTaxonomy\Services\TermService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1854: community vocabularies beside standard headings. A mapped
 * community term finds the heading's records and the reverse; a label under
 * an ICIP condition stays out of the UI, API and SKOS export for the public;
 * a member's proposal is invisible until approved, and the approval is kept.
 */
class CommunityVocab1854Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private function user(string $name, ?int $group = null): \AhgCore\Models\User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => $name.'-'.$id, 'email' => uniqid($name, true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        if ($group) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        }

        return \AhgCore\Models\User::findOrFail($id);
    }

    private function actAs(?\AhgCore\Models\User $u): void
    {
        AclService::forgetUser();
        TermProtocolGate::forgetMemo();
        if ($u) {
            $this->actingAs($u);
        } else {
            Auth::logout();
        }
    }

    private function record(string $title, int $termId): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'cv1854-'.$id]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);
        // The browse page takes its page of ids off the sort sidecar when it is populated.
        if (\Illuminate\Support\Facades\Schema::hasTable('information_object_title_sort')) {
            DB::table('information_object_title_sort')->insert(['object_id' => $id, 'culture' => 'en', 'title_sort' => $title]);
        }
        (new CommunityVocabService('en'))->attach($id, $termId);

        return $id;
    }

    /** A scheme with a custodian, a member, a standard heading and a mapped community term. */
    private function fixture(): array
    {
        $admin = $this->signInAsAdmin();
        $this->post(route('taxonomy.community.store'), ['title' => 'QA Rain Words 1854', 'community_name' => 'QA Community 1854', 'languages' => 'zu'])->assertRedirect();
        $scheme = DB::table('ahg_vocab_scheme')->where('community_name', 'QA Community 1854')->first();
        $member = $this->user('cv-member', 99);
        $this->post(route('taxonomy.community.members', $scheme->id), ['username' => $member->username, 'role' => 'member'])->assertRedirect();

        $headingSlug = (new TermService)->create(['taxonomy_id' => 35, 'name' => 'QA Rain heading 1854'], 'en');
        $heading = (int) DB::table('slug')->where('slug', $headingSlug)->value('object_id');

        // The admin adds the community term directly: approved at once, with a decision record.
        $this->post(route('taxonomy.community.propose', $scheme->id), ['kind' => 'term', 'name' => 'QA Imvula 1854', 'language' => 'zu'])->assertRedirect();
        $community = (int) DB::table('term')->join('term_i18n', 'term_i18n.id', '=', 'term.id')->where('term.taxonomy_id', $scheme->taxonomy_id)->where('term_i18n.name', 'QA Imvula 1854')->value('term.id');
        $this->assertGreaterThan(0, $community);
        $this->post(route('taxonomy.community.propose', $scheme->id), ['kind' => 'mapping', 'source_term_id' => $community, 'target_term_id' => $heading, 'relation' => 'exactMatch'])->assertRedirect();

        return compact('admin', 'scheme', 'member', 'heading', 'community');
    }

    public function test_a_mapped_community_term_finds_the_same_records_as_the_heading_both_ways(): void
    {
        ['scheme' => $scheme, 'heading' => $heading, 'community' => $community] = $this->fixture();
        $this->record('QA record under heading 1854', $heading);
        $this->record('QA record under community term 1854', $community);

        $this->assertEqualsCanonicalizing([$heading, $community], CommunityVocabService::expandForSearch($heading));
        $this->assertEqualsCanonicalizing([$community, $heading], CommunityVocabService::expandForSearch($community));

        foreach ([$heading, $community] as $id) {
            $this->get('/glam/browse?type=all&topLevel=0&subject='.$id)->assertOk()
                ->assertSee('QA record under heading 1854')->assertSee('QA record under community term 1854');
            $slug = DB::table('slug')->where('object_id', $id)->value('slug');
            $this->get(route('term.show', $slug))->assertOk()
                ->assertSee('QA record under heading 1854')->assertSee('QA record under community term 1854');
        }
        // Text search on either name finds both records.
        foreach (['QA Imvula 1854', 'QA Rain heading 1854'] as $text) {
            $this->get('/glam/browse?type=all&topLevel=0&subjectSearch='.urlencode($text))->assertOk()
                ->assertSee('QA record under heading 1854')->assertSee('QA record under community term 1854');
        }
        // A related match does not widen the search.
        $other = (int) DB::table('slug')->where('slug', (new TermService)->create(['taxonomy_id' => 35, 'name' => 'QA Weather 1854'], 'en'))->value('object_id');
        (new CommunityVocabService('en'))->addMapping($community, $other, 'relatedMatch', null, null);
        $this->assertNotContains($other, CommunityVocabService::expandForSearch($community));

        // The SKOS export of either side carries the mapping.
        $this->get(route('term.export.skos.turtle', ['taxonomy' => $scheme->taxonomy_id]))->assertOk()->assertSee('exactMatch');
    }

    public function test_a_restricted_label_is_hidden_from_the_public_in_ui_api_and_skos(): void
    {
        ['admin' => $admin, 'scheme' => $scheme, 'community' => $community, 'member' => $member] = $this->fixture();
        $this->post(route('taxonomy.community.propose', $scheme->id), ['kind' => 'label', 'term_id' => $community, 'label' => 'QA Open label 1854', 'language' => 'zu', 'label_type' => 'alt'])->assertRedirect();
        $this->post(route('taxonomy.community.propose', $scheme->id), ['kind' => 'label', 'term_id' => $community, 'label' => 'QA Secret label 1854', 'language' => 'zu', 'label_type' => 'alt'])->assertRedirect();
        $secret = (int) DB::table('ahg_vocab_label')->where('label', 'QA Secret label 1854')->value('id');
        $this->post(route('taxonomy.community.conditions.add', $scheme->id), ['target_type' => 'label', 'target_id' => $secret, 'access_condition' => 'sacred_secret'])->assertRedirect();
        $slug = DB::table('slug')->where('object_id', $community)->value('slug');
        $skos = route('term.export.skos.turtle', ['taxonomy' => $scheme->taxonomy_id]);
        $api = route('taxonomy.community.api', $scheme->id);

        // Public: open label shown, secret label nowhere.
        $this->actAs(null);
        foreach ([route('term.show', $slug), route('taxonomy.community.show', $scheme->id), $api, $skos] as $url) {
            $this->get($url)->assertOk()->assertSee('QA Open label 1854')->assertDontSee('QA Secret label 1854');
        }

        // A community member and an administrator see it.
        $this->actAs($member);
        $this->get(route('term.show', $slug))->assertOk()->assertSee('QA Secret label 1854');
        $this->get($api)->assertOk()->assertSee('QA Secret label 1854');
        $this->get($skos)->assertOk()->assertSee('QA Secret label 1854');

        // A whole term under a condition: gone from the term page, API and export for the public.
        $this->actAs($admin);
        $this->post(route('taxonomy.community.conditions.add', $scheme->id), ['target_type' => 'term', 'target_id' => $community, 'access_condition' => 'restricted'])->assertRedirect();
        $this->actAs(null);
        $this->get(route('term.show', $slug))->assertNotFound();
        $this->get(url('/api/id/term/'.$slug).'?format=jsonld')->assertNotFound();
        $this->get(url('/api/v2/taxonomies/'.$scheme->taxonomy_id.'/terms'))->assertDontSee('QA Imvula 1854');
        $this->get($api)->assertOk()->assertDontSee('QA Imvula 1854');
        $this->get($skos)->assertOk()->assertDontSee('QA Imvula 1854');
        $this->getJson(route('term.autocomplete', ['taxonomy_id' => $scheme->taxonomy_id, 'query' => 'QA Imvula']))->assertOk()->assertDontSee('QA Imvula 1854');
        // Records indexed with it stay visible, but the hidden term no longer widens a search.
        $this->record('QA record still public 1854', $community);
        $this->get('/glam/browse?type=all&topLevel=0&title='.urlencode('QA record still public 1854'))->assertOk()->assertSee('QA record still public 1854');
        $this->get('/glam/browse?type=all&topLevel=0&subjectSearch='.urlencode('QA Rain heading 1854'))->assertOk()->assertDontSee('QA record still public 1854');

        // A seasonal condition whose window has passed no longer restricts.
        DB::table('ahg_vocab_condition')->where('target_type', 'term')->update(['access_condition' => 'seasonal', 'end_date' => now()->subDay()->toDateString()]);
        $this->get(route('term.show', $slug))->assertOk();
    }

    public function test_a_members_proposal_is_visible_only_after_approval_and_the_decision_is_kept(): void
    {
        ['admin' => $admin, 'scheme' => $scheme, 'member' => $member] = $this->fixture();

        $this->actAs($member);
        $this->post(route('taxonomy.community.propose', $scheme->id), ['kind' => 'term', 'name' => 'QA Proposed 1854', 'language' => 'zu', 'scope_note' => 'QA note 1854'])
            ->assertRedirect()->assertSessionHas('success');
        $proposal = DB::table('ahg_vocab_proposal')->where('payload', 'like', '%QA Proposed 1854%')->first();
        $this->assertSame('pending', $proposal->status);
        $this->assertSame((int) $member->id, (int) $proposal->proposed_by);
        $this->assertFalse(DB::table('term_i18n')->where('name', 'QA Proposed 1854')->exists(), 'not a term before approval');

        // The member cannot approve their own proposal.
        $this->post(route('taxonomy.community.decide', $proposal->id), ['decision' => 'approve'])->assertForbidden();
        // A stranger cannot propose.
        $this->actAs($this->user('cv-stranger', 99));
        $this->post(route('taxonomy.community.propose', $scheme->id), ['kind' => 'term', 'name' => 'QA Stranger 1854'])->assertForbidden();

        $this->actAs(null);
        $this->get(route('taxonomy.community.show', $scheme->id))->assertOk()->assertDontSee('QA Proposed 1854');
        $this->get(route('taxonomy.community.api', $scheme->id))->assertDontSee('QA Proposed 1854');

        $this->actAs($admin);
        $this->get(route('taxonomy.community.show', $scheme->id))->assertOk()->assertSee('QA Proposed 1854')->assertSee('Waiting for review');
        $this->post(route('taxonomy.community.decide', $proposal->id), ['decision' => 'approve', 'decision_note' => 'QA agreed 1854'])->assertRedirect();
        $done = DB::table('ahg_vocab_proposal')->where('id', $proposal->id)->first();
        $this->assertSame('approved', $done->status);
        $this->assertSame((int) $admin->id, (int) $done->decided_by);
        $this->assertNotNull($done->decided_at);
        $this->assertSame('QA agreed 1854', $done->decision_note);
        $this->assertSame((int) $done->result_id, (int) DB::table('term_i18n')->where('name', 'QA Proposed 1854')->value('id'));
        $this->post(route('taxonomy.community.decide', $proposal->id), ['decision' => 'reject'])->assertStatus(409);

        $this->actAs(null);
        $this->get(route('taxonomy.community.show', $scheme->id))->assertOk()->assertSee('QA Proposed 1854')->assertSee('QA note 1854');

        // A rejection is kept too, and applies nothing.
        $this->actAs($member);
        $this->post(route('taxonomy.community.propose', $scheme->id), ['kind' => 'term', 'name' => 'QA Rejected 1854'])->assertRedirect();
        $rej = DB::table('ahg_vocab_proposal')->where('payload', 'like', '%QA Rejected 1854%')->value('id');
        $this->actAs($admin);
        $this->post(route('taxonomy.community.decide', $rej), ['decision' => 'reject'])->assertRedirect();
        $this->assertSame('rejected', DB::table('ahg_vocab_proposal')->where('id', $rej)->value('status'));
        $this->assertFalse(DB::table('term_i18n')->where('name', 'QA Rejected 1854')->exists());
        $this->get(route('taxonomy.community.show', $scheme->id))->assertSee('Decisions')->assertSee('QA Rejected 1854');
    }

    public function test_indexing_offers_both_and_attaches_community_terms_only(): void
    {
        ['heading' => $heading, 'community' => $community] = $this->fixture();
        $io = $this->record('QA indexing record 1854', $heading);

        $json = $this->getJson(route('taxonomy.community.suggest', ['q' => 'QA Rain heading 1854']))->assertOk()->json();
        $this->assertContains($heading, array_column($json['standard'], 'id'));
        $this->assertContains($community, array_column($json['community'], 'id'), 'the mapped community term is offered beside the heading');

        $this->postJson(route('taxonomy.community.attach', $io), ['term_id' => $community])->assertOk()->assertJsonFragment(['name' => 'QA Imvula 1854']);
        $this->assertTrue(DB::table('object_term_relation')->where('object_id', $io)->where('term_id', $community)->exists());
        $this->postJson(route('taxonomy.community.attach', $io), ['term_id' => $heading])->assertStatus(422);
        $this->postJson(route('taxonomy.community.attach', $io), ['term_id' => $community, 'detach' => 1])->assertOk();
        $this->assertFalse(DB::table('object_term_relation')->where('object_id', $io)->where('term_id', $community)->exists());

        $html = view('ahg-term-taxonomy::partials.community-indexing', ['objectId' => $io])->render();
        $this->assertStringContainsString('Community and standard subject terms', $html);
    }
}

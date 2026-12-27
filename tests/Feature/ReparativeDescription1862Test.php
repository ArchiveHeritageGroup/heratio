<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AhgSettingsService;
use AhgReparative\Services\GuidelineFormat;
use AhgReparative\Services\LinkedDataExporter;
use AhgReparative\Services\PackRegistry;
use AhgReparative\Services\PackService;
use AhgReparative\Services\RuleEngine;
use AhgReparative\Services\ScanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1862 reparative description review. Every fixture (pack, rule,
 * collection, records, users) is made inside the test's transaction. The rule
 * term is an invented word, so the neutral starter pack (if installed) never
 * matches the test text.
 */
class ReparativeDescription1862Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private string $word;

    private int $packId;

    private int $ruleId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->word = 'zq'.substr(str_shuffle('bcdfghjklmnprstvwxy'), 0, 8);
        $this->packId = (int) DB::table('reparative_pack')->insertGetId([
            'code' => 'test-'.$this->word, 'name' => 'Test pack', 'version' => '2.1.0', 'authors' => 'Test community',
            'categories' => '{}', 'is_core' => 0, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->ruleId = (int) DB::table('reparative_rule')->insertGetId([
            'pack_id' => $this->packId, 'rule_key' => 'rule-'.$this->word, 'term' => $this->word, 'pattern' => $this->word,
            'is_regex' => 0, 'case_sensitive' => 0, 'category' => 'colonial-framing', 'severity' => 'high',
            'explanation' => 'An outdated term.', 'alternatives' => json_encode(['coastal']), 'citation' => 'Test guide',
            'exempt_in_quotes' => 1, 'exempt_contexts' => '[]', 'is_active' => 1, 'sort_order' => 10,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'reparative_ai_enabled'], ['setting_value' => '0', 'setting_group' => 'reparative']);
        AhgSettingsService::clearCache();
    }

    protected function tearDown(): void
    {
        AhgSettingsService::clearCache();
        parent::tearDown();
    }

    // ---- fixtures -----------------------------------------------------------

    private function io(int $parentId, string $title, string $scope): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        if ($parentId === 1) {
            $lft = (int) DB::table('information_object')->max('rgt') + 10;
            $rgt = $lft + 100;
        } else {
            $p = DB::table('information_object')->where('id', $parentId)->first();
            $lft = (int) $p->lft + 1 + (int) DB::table('information_object')->where('parent_id', $parentId)->count() * 2;
            $rgt = $lft + 1;
        }
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parentId, 'lft' => $lft, 'rgt' => $rgt, 'source_culture' => 'en', 'identifier' => 'RD-'.$id]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title, 'scope_and_content' => $scope]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'reparative-'.$id]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);

        return $id;
    }

    /** A collection with one child; returns [collectionId, childId]. */
    private function collection(string $scope): array
    {
        $top = $this->io(1, 'Coastal papers', 'Papers.');
        $child = $this->io($top, 'Survey photographs', $scope);

        return [$top, $child];
    }

    private function user(int $group): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'rd-'.$id, 'email' => uniqid('rd-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        if ($group) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        }
        Cache::forget("acl_groups_{$id}");
        \AhgCore\Services\AclService::forgetUser();

        return User::findOrFail($id);
    }

    private function ourMatches(int $entityId)
    {
        return DB::table('reparative_match')->where('entity_type', 'information_object')->where('entity_id', $entityId)->where('rule_id', $this->ruleId)->get();
    }

    private function scope(): string
    {
        return 'The '.$this->word.' people of the bay were photographed in 1931. Formerly titled "The '.ucfirst($this->word).' Bay".';
    }

    // ---- acceptance 1: scan of a collection ---------------------------------

    public function test_collection_scan_flags_the_term_but_not_inside_a_quoted_former_title(): void
    {
        [$top, $child] = $this->collection($this->scope());
        $scan = app(ScanService::class)->run('collection', $top);

        $this->assertSame('finished', $scan->status);
        $matches = $this->ourMatches($child);
        $this->assertCount(1, $matches, 'the quoted former title is exempt');
        $m = $matches->first();
        $this->assertSame('scope_and_content', $m->field_name);
        $this->assertSame($this->word, $m->matched_text);
        $this->assertSame(strpos($this->scope(), $this->word), (int) $m->start_offset);
        $this->assertSame($top, (int) $m->collection_id);
        $this->assertSame('2.1.0', $m->pack_version);
        $this->assertSame('high', $m->severity);
    }

    public function test_the_rule_engine_exemptions(): void
    {
        $rule = (object) ['pattern' => $this->word, 'term' => $this->word, 'is_regex' => 0, 'case_sensitive' => 0, 'severity' => 'high', 'exempt_in_quotes' => 1, 'exempt_contexts' => '[]'];
        $engine = new RuleEngine;
        $w = $this->word;
        $this->assertCount(1, $engine->scan("A {$w} village.", [$rule]));
        $this->assertCount(0, $engine->scan("Formerly known as {$w} Point.", [$rule]));
        $this->assertCount(0, $engine->scan("The label reads {$w} [sic] in pencil.", [$rule]));
        $this->assertCount(0, $engine->scan("Inscribed \u{201C}{$w} chief\u{201D} on the back.", [$rule]));
        $this->assertCount(0, $engine->scan("<a href=\"/{$w}\">link</a>", [$rule]));
        $this->assertCount(1, $engine->scan("Titled \"{$w}\".", [(object) (['exempt_in_quotes' => 0] + (array) $rule)]), 'a rule can turn the quote exemption off');
        $this->assertCount(0, $engine->scan("{$w} type", [(object) (['exempt_contexts' => json_encode([$w.'\s+type'])] + (array) $rule)]));
    }

    // ---- acceptance 2: accept creates a version; decision recorded ----------

    public function test_accepting_a_revision_creates_a_version_keeps_the_earlier_text_and_records_the_decision(): void
    {
        [$top, $child] = $this->collection($this->scope());
        app(ScanService::class)->run('collection', $top);
        $m = $this->ourMatches($child)->first();
        $admin = $this->signInAsAdmin();

        $this->get(route('reparative.match', $m->id))->assertOk()->assertSee('An outdated term.')->assertSee('coastal')->assertSee('rep-blur', false);
        $revised = str_replace('The '.$this->word.' people', 'The coastal people', $this->scope());
        $this->post(route('reparative.decide', $m->id), ['outcome' => 'edit', 'revised_text' => $revised, 'reason' => 'Community guidance'])->assertRedirect();

        $this->assertSame($revised, DB::table('information_object_i18n')->where('id', $child)->where('culture', 'en')->value('scope_and_content'));
        $versions = DB::table('information_object_version')->where('information_object_id', $child)->orderBy('version_number')->get();
        $this->assertGreaterThanOrEqual(2, $versions->count());
        $earlier = json_decode($versions->first()->snapshot, true);
        $this->assertSame($this->scope(), collect($earlier['i18n'])->firstWhere('culture', 'en')['scope_and_content'], 'the earlier text is in the record history');
        $latest = json_decode($versions->last()->snapshot, true);
        $this->assertSame($revised, collect($latest['i18n'])->firstWhere('culture', 'en')['scope_and_content']);

        $d = DB::table('reparative_decision')->where('match_id', $m->id)->first();
        $this->assertSame('edit', $d->outcome);
        $this->assertSame((int) $admin->id, (int) $d->reviewer_id);
        $this->assertSame('Community guidance', $d->reason);
        $this->assertSame('test-'.$this->word, $d->pack_code);
        $this->assertSame('2.1.0', $d->pack_version);
        $this->assertSame('rule-'.$this->word, $d->rule_key);
        $this->assertSame($this->scope(), $d->original_text);
        $this->assertSame((int) $versions->last()->version_number, (int) $d->version_number);
        $this->assertSame('edited', DB::table('reparative_match')->where('id', $m->id)->value('status'));
        $this->assertTrue(DB::table('ahg_audit_log')->where('action', 'reparative_edit')->where('entity_id', $child)->exists());

        // The earlier text is retrievable: version history page and the reparative history.
        $this->get(route('version-control.show', ['information_object', $child, $versions->first()->version_number]))->assertOk();
        $this->get(route('reparative.history', ['information_object', $child]))->assertOk()->assertSee($this->word)->assertSee('Community guidance');

        // Exports carry current text, earlier text and PROV-O wasRevisionOf.
        $ric = app(LinkedDataExporter::class)->ric('information_object', $child);
        $rev = $ric['@graph'][0]['@reverse']['prov:specializationOf'][0];
        $this->assertSame($revised, $rev['prov:value']);
        $this->assertSame($this->scope(), $rev['prov:wasRevisionOf']['prov:value']);
        $this->assertSame('test-'.$this->word.' 2.1.0 / rule-'.$this->word, $rev['prov:wasGeneratedBy']['prov:used']['rdfs:label']);
        $la = app(LinkedDataExporter::class)->linkedArt('information_object', $child);
        $this->assertSame([$revised, $this->scope()], array_column($la['referred_to_by'], 'content'));
        $iiif = app(LinkedDataExporter::class)->iiifMetadata($child);
        $this->assertSame($this->scope(), $iiif[0]['value']['none'][0]);
        $this->get(route('reparative.export', ['information_object', $child, 'ric']))->assertOk()->assertJsonPath('@graph.0.@reverse.prov:specializationOf.0.prov:wasRevisionOf.prov:value', $this->scope());
    }

    // ---- acceptance 3: keep as is needs a reason ----------------------------

    public function test_keep_as_is_without_a_reason_is_refused(): void
    {
        [$top, $child] = $this->collection($this->scope());
        app(ScanService::class)->run('collection', $top);
        $m = $this->ourMatches($child)->first();
        $this->signInAsAdmin();

        $this->post(route('reparative.decide', $m->id), ['outcome' => 'keep', 'reason' => ''])->assertSessionHasErrors('reason');
        $this->assertSame('open', DB::table('reparative_match')->where('id', $m->id)->value('status'));
        $this->assertFalse(DB::table('reparative_decision')->where('match_id', $m->id)->exists());

        $this->post(route('reparative.decide', $m->id), ['outcome' => 'keep', 'reason' => 'Quoted from the photographer\'s caption', 'note' => 'The caption is quoted as written in 1931.', 'note_type' => 'historical_context', 'note_public' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame('kept', DB::table('reparative_match')->where('id', $m->id)->value('status'));
        $this->assertSame($this->scope(), DB::table('information_object_i18n')->where('id', $child)->value('scope_and_content'), 'keep does not change the text');

        app(ScanService::class)->run('collection', $top);
        $this->assertCount(1, $this->ourMatches($child), 'a kept match is not raised again');

        // The content note shows in the API block and the exports.
        $block = \AhgReparative\Services\ContentNoteService::apiBlock($child);
        $this->assertSame('The caption is quoted as written in 1931.', $block['content_notes'][0]['note']);
        $this->assertSame(['The caption is quoted as written in 1931.'], app(LinkedDataExporter::class)->ricFragment('information_object', $child, 'x')['rico:descriptiveNote']);
        $html = view('icip::partials.record-notices', ['ioId' => $child])->render();
        $this->assertStringContainsString('The caption is quoted as written in 1931.', $html, 'the public record page shows the note');
    }

    // ---- acceptance 4: MicroPasts JSON round trip ---------------------------

    public function test_a_guideline_file_exported_in_micropasts_json_imports_back_unchanged(): void
    {
        $format = app(GuidelineFormat::class);
        $packs = app(PackService::class);
        $src = $format->validate(json_decode((string) file_get_contents(PackRegistry::corePack()), true));
        $this->assertTrue($src['valid'], implode(' ', $src['errors']));
        $this->assertCount(31, $src['normalized']['rules']);
        $src['normalized']['code'] = 'roundtrip-'.$this->word;
        $id = $packs->import($src['normalized'], null)['id'];

        $this->signInAsAdmin();
        $json1 = $this->get(route('reparative.packs.export', [$id, 'json']))->assertOk()->getContent();
        DB::table('reparative_rule')->where('pack_id', $id)->delete();
        DB::table('reparative_pack')->where('id', $id)->delete();

        $file = UploadedFile::fake()->createWithContent('pack.json', $json1);
        $res = $this->post(route('reparative.packs.import.store'), ['file' => $file])->assertSessionHasNoErrors();
        $newId = (int) DB::table('reparative_pack')->where('code', 'roundtrip-'.$this->word)->value('id');
        $res->assertRedirect(route('reparative.packs.show', $newId));
        $json2 = $this->get(route('reparative.packs.export', [$newId, 'json']))->getContent();
        $this->assertSame($json1, $json2);

        // The same rules survive a CSV round trip too.
        $csv = $format->toCsv($packs->export($newId));
        $back = $format->parseCsv($csv);
        $this->assertTrue($back['valid']);
        $this->assertSame(array_column(json_decode($json1, true)['rules'], 'pattern'), array_column($back['normalized']['rules'], 'pattern'));
    }

    // ---- acceptance 5: AI off means no call ---------------------------------

    public function test_with_ai_suggestions_off_no_call_is_made(): void
    {
        Http::fake();
        [$top, $child] = $this->collection($this->scope());
        app(ScanService::class)->run('collection', $top);
        $m = $this->ourMatches($child)->first();
        $this->signInAsAdmin();

        $this->post(route('reparative.suggest', $m->id), ['kind' => 'revision'])->assertSessionHas('error');
        $this->get(route('reparative.match', $m->id))->assertOk()->assertDontSee(route('reparative.suggest', $m->id));
        $this->post(route('reparative.decide', $m->id), ['outcome' => 'defer'])->assertSessionHasNoErrors();
        Http::assertNothingSent();
        $this->assertNull(DB::table('reparative_match')->where('id', $m->id)->value('ai_suggestion'));

        // Switched on, a record excluded from AI processing (heratio#1803) is still never sent.
        DB::table('ahg_settings')->where('setting_key', 'reparative_ai_enabled')->update(['setting_value' => '1']);
        AhgSettingsService::clearCache();
        \AhgCore\Services\AiOptOutService::save($child, true, 'Community request', null);
        $this->post(route('reparative.suggest', $m->id), ['kind' => 'note'])->assertSessionHas('error');
        Http::assertNothingSent();
    }

    // ---- access -------------------------------------------------------------

    public function test_write_routes_refuse_visitors_plain_users_and_contributors_on_admin_routes(): void
    {
        [$top, $child] = $this->collection($this->scope());
        app(ScanService::class)->run('collection', $top);
        $m = $this->ourMatches($child)->first();

        $this->assertAdminGated($this->post(route('reparative.decide', $m->id), ['outcome' => 'defer']));
        $this->assertAdminGated($this->post(route('reparative.packs.store'), []));

        $this->actingAs($this->user(0));
        $this->post(route('reparative.decide', $m->id), ['outcome' => 'defer'])->assertForbidden();
        $this->post(route('reparative.scan'), ['scope' => 'all'])->assertForbidden();

        // Guideline packs and settings use the 'admin' gate (administrators and editors).
        $this->actingAs($this->user(102));
        $this->post(route('reparative.packs.store'), ['code' => 'x'])->assertForbidden();
        $this->post(route('reparative.packs.import.store'), [])->assertForbidden();
        $this->put(route('reparative.settings.update'), ['ai_enabled' => 1])->assertForbidden();

        $this->actingAs($this->user(101));
        $this->post(route('reparative.decide', $m->id), ['outcome' => 'defer'])->assertSessionHasNoErrors();
        $this->assertSame('deferred', DB::table('reparative_match')->where('id', $m->id)->value('status'), 'an editor reviews');
        $this->assertSame('0', DB::table('ahg_settings')->where('setting_key', 'reparative_ai_enabled')->value('setting_value'));
    }

    public function test_admin_pages_render_and_forms_validate(): void
    {
        [$top, $child] = $this->collection($this->scope());
        $this->signInAsAdmin();
        $this->post(route('reparative.scan'), ['scope' => 'collection', 'target' => 'reparative-'.$top])->assertRedirect(route('reparative.queue', ['collection_id' => $top]));
        $this->post(route('reparative.scan'), ['scope' => 'record'])->assertSessionHasErrors('target');

        $this->get(route('reparative.index'))->assertOk()->assertSee(__('Run a scan'));
        $this->get(route('reparative.queue', ['collection_id' => $top]))->assertOk()->assertSee('Survey photographs');
        $this->get(route('reparative.notes'))->assertOk();
        $this->get(route('reparative.reports'))->assertOk()->assertSee('Coastal papers');
        $this->get(route('reparative.reports.audit'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->get(route('reparative.packs'))->assertOk()->assertSee('test-'.$this->word);
        $this->get(route('reparative.packs.show', $this->packId))->assertOk()->assertSee('rule-'.$this->word);
        $this->get(route('reparative.rules.edit', [$this->packId, $this->ruleId]))->assertOk();
        $this->get(route('reparative.packs.create'))->assertOk();
        $this->get(route('reparative.packs.import'))->assertOk();
        $this->get(route('reparative.settings'))->assertOk();
        $this->get(route('reparative.export', ['information_object', $child, 'linked-art']))->assertOk()->assertJsonPath('type', 'HumanMadeObject');

        $this->post(route('reparative.packs.store'), ['code' => 'Bad Code'])->assertSessionHasErrors(['code', 'name', 'version', 'authors']);
        $this->post(route('reparative.rules.store', $this->packId), ['rule_key' => 'r2', 'term' => 'x', 'pattern' => '(', 'is_regex' => 1, 'category' => 'custom', 'severity' => 'low'])
            ->assertSessionHasErrors('pattern');
        $this->post(route('reparative.rules.store', $this->packId), ['rule_key' => 'r2', 'term' => 'zqother', 'category' => 'custom', 'severity' => 'low', 'alternatives' => "one\ntwo", 'is_active' => 1, 'exempt_in_quotes' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame(['one', 'two'], json_decode(DB::table('reparative_rule')->where('pack_id', $this->packId)->where('rule_key', 'r2')->value('alternatives'), true));
        $this->post(route('reparative.notes.store'), ['entity_type' => 'information_object', 'target' => 'reparative-'.$child, 'note_type' => 'content_note', 'note' => 'Contains period wording.', 'culture' => 'en', 'is_public' => 1])
            ->assertSessionHasNoErrors();
        $this->post(route('reparative.notes.store'), ['entity_type' => 'information_object', 'target' => 'no-such-slug', 'note_type' => 'content_note', 'note' => 'x', 'culture' => 'en'])
            ->assertSessionHasErrors('target');
    }
}

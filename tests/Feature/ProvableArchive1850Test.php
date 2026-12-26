<?php

/**
 * heratio#1850: provable archive. A record's AI history panel states every
 * review status (including "accepted without review under policy X"), the
 * evidence bundle verifies with the stand-alone verifier and no Heratio code,
 * and changing one byte of a receipt, override or policy fails verification
 * naming the item.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAiCompliance\Evidence\PolicyVersionService;
use AhgAiCompliance\Models\AiOversightPolicy;
use AhgAiCompliance\Services\InferenceLogger;
use AhgAiCompliance\Services\KeyResolver;
use AhgCore\Services\AhgSettingsService;
use AhgInferenceReceipts\KeyPair;
use AhgInferenceReceipts\ReceiptChain;
use AhgInferenceReceipts\Signer;
use HeratioEvidenceVerifier\Verifier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

require_once __DIR__.'/../../tools/evidence-verifier/verify.php';

class ProvableArchive1850Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private const OUT_AUTO = 'Board minutes, March 1952: purchase of the farm Leeuwkop.';
    private const OUT_REVIEWED = 'Leeuwkop; trustees; board meetings';

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['ai_inference_log', 'ai_inference_key', 'ai_oversight_policy', 'ai_review_decision', 'ahg_ai_inference', 'ahg_ai_override', PolicyVersionService::TABLE] as $t) {
            if (! Schema::hasTable($t)) {
                $this->markTestSkipped("{$t} is not installed in this database.");
            }
        }
        Http::fake();
        DB::table('ahg_settings')->whereIn('setting_key', ['ai_evidence_panel_public', 'ai_evidence_bundle_public', 'ai_evidence_public_reviewer_names'])->delete();
        AhgSettingsService::clearCache();

        // A signing key of the test's own, registered as the published key.
        $kp = KeyPair::generate();
        app(KeyResolver::class)->register($kp->kid(), $kp->publicKey(), active: true);
        $this->app->instance(Signer::class, new Signer($kp));
        $this->app->forgetInstance(ReceiptChain::class);
        $this->app->forgetInstance(InferenceLogger::class);
        $this->app->forgetInstance(\AhgAiCompliance\Services\OversightService::class);
        $this->app->forgetInstance(PolicyVersionService::class);
    }

    protected function tearDown(): void
    {
        Http::assertNothingSent();
        AhgSettingsService::clearCache();
        parent::tearDown();
    }

    /** A published record with one AI write accepted under a no-review policy and one corrected by a person. */
    private function fixture(): array
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en', 'identifier' => 'PA-'.$id]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'Board minutes 1952']);
        $slug = 'provable-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);
        $sid = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);

        // Policies: saving them records a version (the listener under test).
        AiOversightPolicy::query()->whereIn('service', ['evauto1850', 'evrev1850'])->delete();
        AiOversightPolicy::create(['service' => 'evauto1850', 'requires_human_review' => 0, 'confidence_threshold' => 0, 'dual_review_required' => 0]);
        AiOversightPolicy::create(['service' => 'evrev1850', 'requires_human_review' => 1, 'confidence_threshold' => 0.9, 'dual_review_required' => 0]);

        $logger = app(InferenceLogger::class);
        $r1 = $logger->log('evauto1850', 'summary-model', '1.0', 'input one', self::OUT_AUTO);
        $r2 = $logger->log('evrev1850', 'ner-model', '2.1', 'input two', self::OUT_REVIEWED);
        $this->assertNotNull($r1);
        $this->assertNotNull($r2);

        $auto = $this->inference($id, 'EVAUTO1850', 'scope_and_content', self::OUT_AUTO, 'summary-model');
        $rev = $this->inference($id, 'EVREV1850', 'access_points', self::OUT_REVIEWED, 'ner-model');
        $reviewer = $this->signInAsAdmin();
        $overrideUuid = (string) Str::uuid();
        DB::table('ahg_ai_override')->insert([
            'uuid' => $overrideUuid, 'inference_id' => $rev, 'reviewer_user_id' => $reviewer->id, 'reason' => 'Wrong farm name',
            'original_value' => self::OUT_REVIEWED, 'override_value' => 'Leeuwkop farm; trustees', 'status' => 'applied',
            'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        // A signed review decision on the second receipt.
        $logId = (int) DB::table('ai_inference_log')->where('seq', $r2->seq)->value('id');
        app(\AhgAiCompliance\Services\OversightService::class)->recordDecision('evrev1850', 'override', $logId, 'Corrected by hand');

        return compact('id', 'slug', 'auto', 'rev', 'overrideUuid', 'r1', 'r2');
    }

    private function inference(int $objectId, string $service, string $field, string $output, string $model): int
    {
        return (int) DB::table('ahg_ai_inference')->insertGetId([
            'uuid' => (string) Str::uuid(), 'service_name' => $service, 'model_name' => $model, 'model_version' => '1',
            'input_hash' => hash('sha256', 'in'), 'output_hash' => hash('sha256', $output), 'output_excerpt' => $output,
            'confidence' => null, 'target_entity_type' => 'information_object', 'target_entity_id' => $objectId,
            'target_field' => $field, 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function bundle(string $slug): object
    {
        $res = $this->get('/evidence/record/'.$slug.'/bundle');
        $res->assertOk();
        $this->assertStringContainsString('attachment;', (string) $res->headers->get('Content-Disposition'));

        return json_decode($res->getContent());
    }

    private function publishedKeys(): object
    {
        return json_decode($this->get('/.well-known/ai-inference-pubkey')->assertOk()->getContent());
    }

    public function test_bundle_verifies_offline_and_one_changed_byte_names_the_item(): void
    {
        $f = $this->fixture();
        $bundle = $this->bundle($f['slug']);
        $keys = $this->publishedKeys();

        $result = Verifier::verify($bundle, $keys);
        $this->assertTrue($result['ok'], implode("\n", $result['errors']));
        $this->assertGreaterThanOrEqual(6, $result['checked']);

        // The review decision travels with the text its own signed receipt fingerprinted.
        $decisions = array_filter(get_object_vars($bundle->items), fn ($i) => ($i->type ?? '') === 'decision');
        $this->assertCount(1, $decisions);
        $this->assertNotEmpty(reset($decisions)->receipt_body);

        // The receipts are the chain's own, unchanged.
        $seqs = array_map(fn ($r) => $r->seq, $bundle->receipts);
        $this->assertContains($f['r1']->seq, $seqs);
        $this->assertContains($f['r2']->seq, $seqs);

        // One byte in a receipt.
        $t = json_decode(json_encode($bundle));
        $t->receipts[0]->payload->model_id .= 'x';
        $this->assertNamed($t, $keys, 'receipt seq '.$t->receipts[0]->seq.': changed');

        // One byte in an override.
        $t = json_decode(json_encode($bundle));
        $t->items->{'override:'.$f['overrideUuid']}->override_value .= '.';
        $this->assertNamed($t, $keys, 'override:'.$f['overrideUuid'].': changed');

        // One byte in a policy.
        $t = json_decode(json_encode($bundle));
        $policyId = collect(array_keys(get_object_vars($t->items)))->first(fn ($k) => str_starts_with($k, 'policy:'));
        $t->items->{$policyId}->policy->confidence_threshold = '0.001';
        $this->assertNamed($t, $keys, $policyId.': changed');

        // A missing link: a receipt taken out.
        $t = json_decode(json_encode($bundle));
        $gone = array_shift($t->receipts);
        $this->assertNamed($t, $keys, 'receipt seq '.$gone->seq.': missing');

        // An unknown key: verified against a published list that lacks the signing key.
        $this->assertNamed($bundle, (object) ['keys' => []], 'unknown key');

        // The command-line verifier agrees, with no Heratio code loaded.
        $file = tempnam(sys_get_temp_dir(), 'evb');
        $keyFile = tempnam(sys_get_temp_dir(), 'evk');
        file_put_contents($file, json_encode($bundle));
        file_put_contents($keyFile, json_encode($keys));
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(base_path('tools/evidence-verifier/verify.php')).' '.escapeshellarg($file).' --keys '.escapeshellarg($keyFile), $out, $code);
        $this->assertSame(0, $code, implode("\n", $out));
        $this->assertStringContainsString('VERIFIED', implode("\n", $out));
        $t = json_decode(json_encode($bundle));
        $t->items->{'override:'.$f['overrideUuid']}->reason = 'Right farm name';
        file_put_contents($file, json_encode($t));
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(base_path('tools/evidence-verifier/verify.php')).' '.escapeshellarg($file).' --keys '.escapeshellarg($keyFile), $out2, $code2);
        @unlink($file);
        @unlink($keyFile);
        $this->assertSame(1, $code2);
        $this->assertStringContainsString('override:'.$f['overrideUuid'], implode("\n", $out2));
    }

    public function test_no_review_policy_status_is_stated_in_panel_and_bundle(): void
    {
        $f = $this->fixture();
        $bundle = $this->bundle($f['slug']);
        $statuses = [];
        foreach (get_object_vars($bundle->items) as $item) {
            if (($item->type ?? '') === 'contribution') {
                $statuses[$item->field] = $item->review->status;
                $this->assertNotEmpty($item->review->explanation);
            }
        }
        $this->assertSame('accepted_no_review', $statuses['scope_and_content']);
        $this->assertSame('edited', $statuses['access_points']);

        $html = view('ahg-ai-compliance::evidence._panel', ['objectId' => $f['id'], 'slug' => $f['slug']])->render();
        $this->assertStringContainsString('data-review-status="accepted_no_review"', $html);
        $this->assertStringContainsString('evauto1850', $html);
        $this->assertStringContainsString('data-review-status="edited"', $html);
        $this->assertStringContainsString('Download evidence bundle', $html);
    }

    public function test_visitors_get_nothing_until_the_institution_allows_it(): void
    {
        $f = $this->fixture();
        auth()->logout();

        $this->get('/evidence/record/'.$f['slug'].'/bundle')->assertNotFound();
        $this->assertSame('', trim(view('ahg-ai-compliance::evidence._panel', ['objectId' => $f['id'], 'slug' => $f['slug']])->render()));

        DB::table('ahg_settings')->insert(['setting_key' => 'ai_evidence_bundle_public', 'setting_value' => '1', 'setting_group' => 'ai_evidence']);
        AhgSettingsService::clearCache();
        $bundle = $this->bundle($f['slug']);
        $this->assertSame('public', $bundle->manifest->audience);
        $this->assertSame('withheld', $bundle->items->{'override:'.$f['overrideUuid']}->reviewer);
        $result = Verifier::verify($bundle, $this->publishedKeys());
        $this->assertTrue($result['ok'], implode("\n", $result['errors']));

        $this->get('/evidence/about')->assertOk()->assertSee('How to verify a record');
        $this->get('/evidence/verifier')->assertOk()->assertSee('Heratio evidence bundle verifier');
    }

    public function test_admin_saves_visitor_settings_with_validation(): void
    {
        $this->signInAsAdmin();
        $this->post('/admin/ai-compliance/evidence', ['ai_evidence_panel_public' => 'yes'])->assertSessionHasErrors('ai_evidence_panel_public');
        $this->post('/admin/ai-compliance/evidence', ['ai_evidence_panel_public' => '1', 'ai_evidence_bundle_public' => '0'])->assertRedirect();
        $this->assertSame('1', DB::table('ahg_settings')->where('setting_key', 'ai_evidence_panel_public')->value('setting_value'));
        $this->assertSame('0', DB::table('ahg_settings')->where('setting_key', 'ai_evidence_public_reviewer_names')->value('setting_value'));
    }

    private function assertNamed(object $bundle, object $keys, string $needle): void
    {
        $r = Verifier::verify($bundle, $keys);
        $this->assertFalse($r['ok'], 'tampered bundle verified');
        $this->assertStringContainsString($needle, implode("\n", $r['errors']));
    }
}

<?php

/**
 * AuditLeftoversTest - the audit leftovers fixed after v1.170.9:
 *  1. AI gateway addresses come from config (HERATIO_AI_GATEWAY_URL) through
 *     AiGateway, and resolve to the same URLs the hard-coded defaults did.
 *  2. Heritage endpoints never send an exception message to the client.
 *  3. /condition/check/new/photos needs create rights and a real record.
 *  4. Provenance CSV and Discovery search hide restricted records from non-staff.
 *  5. The orphaned display-settings view is gone.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\DisclosureGate;
use AhgCore\Support\AiGateway;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditLeftoversTest extends TestCase
{
    use DatabaseTransactions;

    private const GW = 'https://ai.theahg.co.za/ai/v1';

    private function user(array $groups): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'al-'.$id, 'email' => uniqid('al-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        foreach ($groups as $g) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $g]);
        }
        Cache::forget("acl_groups_{$id}");
        Cache::forget("acl_repo_rules_{$id}");

        return User::findOrFail($id);
    }

    private function record(int $status = 160): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => "AL-$id"]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => "Audit leftover $id"]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => "al-rec-$id"]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => $status]);

        return [$id, "al-rec-$id"];
    }

    /** A gate that refuses every record and lists the given ids as restricted. */
    private function closedGate(array $restricted = []): void
    {
        $this->app->instance(DisclosureGate::class, new class($restricted) extends DisclosureGate
        {
            public function __construct(private array $ids) {}

            public function allows(int $ioId): bool
            {
                return false;
            }

            public function restrictedIds(): array
            {
                return $this->ids;
            }
        });
    }

    // 1. AI gateway -----------------------------------------------------------

    public function test_gateway_urls_match_the_old_hard_coded_ones(): void
    {
        config(['heratio.ai_gateway_url' => self::GW.'/']);

        // old literal => what the call site now builds
        $pairs = [
            self::GW => AiGateway::base(),
            self::GW.'/donut' => AiGateway::url('donut'),
            self::GW.'/ar' => AiGateway::url('ar'),
            self::GW.'/htr' => AiGateway::url('htr'),
            self::GW.'/htr/legacy' => AiGateway::url('htr/legacy'),
            self::GW.'/translate' => AiGateway::url('/translate'),
            self::GW.'/ollama/api/chat' => AiGateway::url('ollama/api/chat'),
            self::GW.'/ollama/api/ps' => AiGateway::url('ollama/api/ps'),
            'https://ai.theahg.co.za' => AiGateway::origin(),
            'ai.theahg.co.za' => AiGateway::host(),
        ];
        foreach ($pairs as $old => $new) {
            $this->assertSame($old, $new);
        }
        $this->assertSame(self::GW.'/translate', \AhgAiServices\Support\TranslationLanguages::translateUrl(''));
    }

    public function test_gateway_unset_means_no_host(): void
    {
        config(['heratio.ai_gateway_url' => '']);

        $this->assertSame('', AiGateway::base());
        $this->assertSame('', AiGateway::url('translate'));
        $this->assertSame('', AiGateway::origin());
        $this->assertSame('', \AhgAiServices\Support\TranslationLanguages::translateUrl(''));
    }

    public function test_no_gateway_host_is_left_in_the_code(): void
    {
        $files = [
            'packages/ahg-ai-services/src/Services/LlmService.php',
            'packages/ahg-ai-services/src/Services/NerService.php',
            'packages/ahg-ai-services/src/Services/NerEvidenceScorer.php',
            'packages/ahg-ai-services/src/Services/HtrService.php',
            'packages/ahg-ai-services/src/Services/TtsService.php',
            'packages/ahg-ai-services/src/Services/DonutService.php',
            'packages/ahg-ai-services/src/Services/VisionOcrService.php',
            'packages/ahg-ai-services/src/Services/GatewayFaceDetector.php',
            'packages/ahg-ai-services/src/Services/CrossReferenceService.php',
            'packages/ahg-ai-services/src/Services/LlmFinetuneService.php',
            'packages/ahg-ai-services/src/Support/TranslationLanguages.php',
            'packages/ahg-ai-services/src/Commands/QdrantIndexCommand.php',
            'packages/ahg-ai-services/src/Commands/QdrantImageIndexCommand.php',
            'packages/ahg-ai-chatbot/src/Services/QdrantRetriever.php',
            'packages/ahg-search/src/Services/VectorSearchService.php',
            'packages/ahg-translation/src/Controllers/TranslationController.php',
            'packages/ahg-discovery/src/Services/ImageEmbeddingService.php',
            'packages/ahg-discovery/src/Services/OllamaPageIndexClient.php',
            'packages/ahg-discovery/src/Services/PageIndexService.php',
            'packages/ahg-discovery/src/Providers/AhgDiscoveryServiceProvider.php',
            'packages/ahg-image-ar/src/Services/AnimationService.php',
            'packages/ahg-core/src/Commands/TranslationLlmFillCommand.php',
            'packages/ahg-core/src/Commands/TranslationMtBatchCommand.php',
            'packages/ahg-core/src/Services/VoiceLLMService.php',
            'packages/ahg-core/src/Services/VoiceSttService.php',
            'packages/ahg-core/src/Services/AltTextSuggestionService.php',
            'packages/ahg-3d-model/src/Services/GatewayImageTo3dService.php',
            'packages/ahg-c2pa/src/Services/InferenceProvenanceService.php',
            // ahg-mva-claims is linked in from another repository (the MVA project); not Heratio's code.
        ];
        foreach ($files as $f) {
            foreach (file(base_path($f)) as $n => $line) {
                $code = ltrim($line);
                if (str_starts_with($code, '*') || str_starts_with($code, '//') || str_starts_with($code, '/*')) {
                    continue; // comments may name the host
                }
                $this->assertStringNotContainsString('ai.theahg.co.za', $line, "$f:".($n + 1));
                $this->assertStringNotContainsString('192.168.0.112', $line, "$f:".($n + 1));
            }
        }
        $this->assertSame('', (string) env('HERATIO_PAGEINDEX_FUSEKI_URL', ''), 'test env has no fuseki default');
        $this->assertArrayHasKey('pageindex_fuseki_url', config('heratio'));
    }

    // 2. Heritage errors ------------------------------------------------------

    public function test_heritage_errors_stay_in_the_log(): void
    {
        // HeritageController was split (shared code in HeritageControllerBase); scan every part.
        $src = implode("\n", array_map('file_get_contents', glob(base_path('packages/ahg-heritage-manage/src/Controllers/Heritage{,Api,Contribution,Dashboard}Controller{,Base}.php'), GLOB_BRACE)));
        $this->assertDoesNotMatchRegularExpression('/json\([^\n]*getMessage\(\)/', $src, 'no exception text in a JSON reply');
        $this->assertDoesNotMatchRegularExpression("/with\\('error'[^\\n]*getMessage\\(\\)/", $src, 'no exception text in a flash message');

        $controller = app(\AhgHeritageManage\Controllers\HeritageController::class);
        $m = new \ReflectionMethod($controller, 'failJson');
        $resp = $m->invoke($controller, new \RuntimeException('SQLSTATE[42S02] secret table name'), 'x');
        $this->assertStringNotContainsString('SQLSTATE', $resp->getContent());
        $this->assertFalse($resp->getData(true)['success']);
    }

    // 3. Condition check from a GET ------------------------------------------

    public function test_new_condition_check_needs_create_rights_and_a_real_record(): void
    {
        [$id] = $this->record();
        $url = fn (int $o) => '/condition/check/new/photos?object_id='.$o;
        $count = fn () => DB::table('spectrum_condition_check')->where('object_id', $id)->count();

        $this->get($url($id))->assertRedirect(route('login'));
        $this->actingAs($this->user([99]))->get($url($id))->assertForbidden();
        $this->assertSame(0, $count(), 'a reader creates nothing');

        $admin = $this->user([100]);
        $this->actingAs($admin)->get($url(987654321))->assertNotFound();
        $this->actingAs($admin)->get($url($id))->assertRedirect();
        $this->assertSame(1, $count(), 'staff still create a check');
    }

    // 4. Disclosure for non-staff ---------------------------------------------

    public function test_provenance_csv_is_gated_for_non_staff(): void
    {
        [, $slug] = $this->record();
        $this->closedGate();

        $this->get('/provenance/'.$slug.'/export-csv')->assertNotFound();
        $this->actingAs($this->user([99]))->get('/provenance/'.$slug.'/export-csv')->assertNotFound();
        $this->actingAs($this->user([100]))->get('/provenance/'.$slug.'/export-csv')->assertOk();
    }

    public function test_discovery_search_filters_use_the_staff_test(): void
    {
        $this->closedGate([424242]);
        $controller = app(\AhgDiscovery\Controllers\DiscoveryController::class);
        $filters = fn () => (new \ReflectionMethod($controller, 'esBaseFilters'))->invoke($controller);

        $this->actingAs($this->user([99]));
        $reader = json_encode($filters());
        $this->assertStringContainsString('"publicationStatusId":160', $reader, 'signed-in non-staff: published only');
        $this->assertStringContainsString('"424242"', $reader, 'restricted records left out');

        $this->actingAs($this->user([100]));
        $this->assertStringNotContainsString('publicationStatusId', json_encode($filters()));
    }

    // 5. Orphaned view ---------------------------------------------------------

    public function test_orphaned_display_settings_view_is_gone(): void
    {
        $this->assertFalse(view()->exists('ahg-display::display-settings'));
        $this->assertFalse(view()->exists('ahg-display::_display-settings-form'));
    }
}

<?php

/**
 * Exhibition defects found in the 7 Dec 2026 gallery audit.
 *
 * - A fresh install could not add exhibition events, sections or storylines:
 *   their four dropdown lists were seeded nowhere, so every value was invalid.
 *   No checklist templates were seeded either.
 * - Removing an object from an exhibition deleted the row, and the museum and
 *   gallery record pages never showed exhibitions, loans or valuations.
 * - /exhibition?year= filtered on a column that does not exist (500).
 * - Posting part of an object's placement blanked the fields not posted.
 * - Installation images could not be attached to an exhibition at all.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\PackageInstaller;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExhibitionHistoryTest extends TestCase
{
    use DatabaseTransactions;

    private const TAXONOMIES = ['exhibition_event_type', 'exhibition_section_type', 'exhibition_narrative_type', 'target_audience'];

    private function pkg(): string
    {
        return base_path('packages/ahg-exhibition');
    }

    private function user(int $group = 100): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'exh-'.$id, 'email' => uniqid('exh-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function exhibition(array $over = []): int
    {
        return (int) DB::table('exhibition')->insertGetId($over + [
            'title' => 'History Show '.uniqid(), 'slug' => 'history-show-'.uniqid(), 'exhibition_type' => 'temporary',
            'status' => 'open', 'opening_date' => '2026-03-01', 'closing_date' => '2026-06-30',
            'venue_name' => 'Main Gallery', 'venue_city' => 'Potchefstroom',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** A gallery or museum record made through its own add form; returns [id, slug]. */
    private function record(User $admin, string $sector): array
    {
        $title = ucfirst($sector).' history object '.uniqid();
        $data = ['title' => $title, 'saveAnyway' => '1'];
        if ($sector === 'museum') {
            $data['template'] = 'painting';
        }
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/'.$sector.'/store', $data)->assertRedirect();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertGreaterThan(0, $id, "$sector record was not created");

        return [$id, DB::table('slug')->where('object_id', $id)->value('slug')];
    }

    public function test_seed_file_ships_the_event_section_storyline_lists_and_they_can_be_used(): void
    {
        $seed = $this->pkg().'/database/seed_dropdowns.sql';
        $this->assertEqualsCanonicalizing(
            [],
            array_diff(self::TAXONOMIES, PackageInstaller::seedTaxonomies($seed)),
            'seed_dropdowns.sql does not ship every exhibition list'
        );

        // A fresh install: none of the four lists, then the package seed runs.
        DB::table('ahg_dropdown')->whereIn('taxonomy', self::TAXONOMIES)->delete();
        $this->assertTrue(PackageInstaller::autoInstall($this->pkg(), true, $seed), PackageInstaller::$lastError ?? '');
        foreach (self::TAXONOMIES as $t) {
            $this->assertGreaterThan(0, DB::table('ahg_dropdown')->where('taxonomy', $t)->count(), "$t not seeded");
        }

        $id = $this->exhibition();
        $this->actingAs($this->user())->withoutMiddleware(VerifyCsrfToken::class);

        $this->post("/exhibition/$id/events", ['title' => 'Opening night', 'event_type' => 'opening', 'event_date' => '2026-03-01'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->post("/exhibition/$id/sections", ['title' => 'Room one', 'section_type' => 'room'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->post("/exhibition/$id/storylines", ['title' => 'Highlights tour', 'narrative_type' => 'highlights', 'target_audience' => 'students'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(1, DB::table('exhibition_event')->where('exhibition_id', $id)->where('event_type', 'opening')->count());
        $this->assertSame(1, DB::table('exhibition_section')->where('exhibition_id', $id)->where('section_type', 'room')->count());
        $this->assertSame(1, DB::table('exhibition_storyline')->where('exhibition_id', $id)->where('target_audience', 'students')->count());
    }

    public function test_starter_checklist_templates_are_seeded_once_and_usable(): void
    {
        $file = $this->pkg().'/database/seed_checklist_templates.sql';
        DB::table('exhibition_checklist')->whereNotNull('template_id')->update(['template_id' => null]);
        DB::table('exhibition_checklist_template')->delete();

        $this->assertTrue(PackageInstaller::autoInstall($this->pkg(), true, $file), PackageInstaller::$lastError ?? '');
        $this->assertTrue(PackageInstaller::autoInstall($this->pkg(), true, $file)); // second run adds nothing
        $types = DB::table('exhibition_checklist_template')->pluck('checklist_type')->sort()->values()->all();
        $this->assertSame(['closing', 'installation', 'opening', 'planning'], $types);

        $id = $this->exhibition();
        $tpl = (int) DB::table('exhibition_checklist_template')->where('checklist_type', 'installation')->value('id');
        $this->actingAs($this->user())->withoutMiddleware(VerifyCsrfToken::class)
            ->post("/exhibition/$id/checklists", ['template_id' => $tpl])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, DB::table('exhibition_checklist')->where('exhibition_id', $id)->count());
    }

    public function test_exhibited_in_panel_shows_on_gallery_and_museum_pages_and_survives_removal(): void
    {
        $admin = $this->user();
        foreach (['gallery', 'museum'] as $sector) {
            [$ioId, $slug] = $this->record($admin, $sector);
            $title = 'Retrospective '.$sector.' '.uniqid();
            $ex = $this->exhibition(['title' => $title]);

            $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
                ->post("/exhibition/$ex/objects", ['information_object_id' => $ioId])->assertSessionHasNoErrors();
            $placement = (int) DB::table('exhibition_object')->where('exhibition_id', $ex)->where('information_object_id', $ioId)->value('id');

            $html = $this->get("/$sector/$slug")->assertOk()->getContent();
            $this->assertStringContainsString('Exhibited in', $html, "$sector page has no Exhibited in panel");
            $this->assertStringContainsString($title, $html);
            $this->assertStringContainsString('2026-03-01', $html);
            $this->assertStringContainsString('Main Gallery, Potchefstroom', $html);

            $this->post("/exhibition/$ex/objects/$placement/remove")->assertRedirect();

            // The exhibition no longer lists it ...
            $this->assertStringNotContainsString(
                'objects/'.$placement.'/remove',
                $this->get("/exhibition/$ex/objects")->assertOk()->getContent()
            );
            // ... but the history row is kept and the record page still shows it.
            $row = DB::table('exhibition_object')->find($placement);
            $this->assertNotNull($row, 'removal deleted the history row');
            $this->assertNotNull($row->withdrawn_at);
            $html = $this->get("/$sector/$slug")->assertOk()->getContent();
            $this->assertStringContainsString($title, $html);
            $this->assertStringContainsString('Removed from this exhibition', $html);

            // And it can be added again.
            $this->post("/exhibition/$ex/objects", ['information_object_id' => $ioId])->assertSessionHasNoErrors();
            $this->assertSame(2, DB::table('exhibition_object')->where('exhibition_id', $ex)->where('information_object_id', $ioId)->count());
        }
    }

    public function test_loans_and_valuations_panels_show_for_staff_only(): void
    {
        $admin = $this->user();
        foreach (['gallery', 'museum'] as $sector) {
            [$ioId, $slug] = $this->record($admin, $sector);
            $loanNo = 'LN-'.strtoupper(uniqid());
            $loan = (int) DB::table('ahg_loan')->insertGetId([
                'loan_number' => $loanNo, 'loan_type' => 'out', 'sector' => $sector, 'title' => 'Touring show',
                'partner_institution' => 'Iziko Partner Gallery', 'start_date' => '2026-01-10', 'end_date' => '2026-02-20',
                'status' => 'on_loan', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('ahg_loan_object')->insert(['loan_id' => $loan, 'information_object_id' => $ioId, 'status' => 'dispatched']);
            DB::table('gallery_valuation')->insert([
                ['object_id' => $ioId, 'valuation_type' => 'insurance', 'value_amount' => 1000, 'currency' => 'ZAR', 'valuation_date' => '2024-05-01', 'appraiser_name' => 'Old Appraiser', 'is_current' => 0],
                ['object_id' => $ioId, 'valuation_type' => 'insurance', 'value_amount' => 125000.5, 'currency' => 'ZAR', 'valuation_date' => '2026-05-01', 'appraiser_name' => 'Jane Appraiser', 'is_current' => 1],
            ]);

            $html = $this->actingAs($admin)->get("/$sector/$slug")->assertOk()->getContent();
            $this->assertStringContainsString($loanNo, $html, "$sector page has no loans panel");
            $this->assertStringContainsString('Loan out', $html);
            $this->assertStringContainsString('Iziko Partner Gallery', $html);
            $this->assertStringContainsString('2026-01-10', $html);
            $this->assertStringContainsString('ZAR 125,000.50', $html, "$sector page has no current valuation");
            $this->assertStringContainsString('Jane Appraiser', $html);
            $this->assertStringContainsString('Old Appraiser', $html);
            $this->assertStringContainsString('/gallery/valuations/create?object_id='.$ioId, $html);

            // A public visitor sees neither.
            auth()->logout();
            $public = $this->get("/$sector/$slug");
            if ($public->status() === 200) {
                $this->assertStringNotContainsString($loanNo, $public->getContent());
                $this->assertStringNotContainsString('125,000.50', $public->getContent());
            }
        }
    }

    public function test_year_filter_uses_the_opening_date(): void
    {
        $title = 'Year Filter Show '.uniqid();
        $this->exhibition(['title' => $title, 'opening_date' => '2001-04-01', 'closing_date' => '2001-05-01']);

        $html = $this->actingAs($this->user())->get('/exhibition?year=2001')->assertOk()->getContent();
        $this->assertStringContainsString($title, $html);
        $this->assertStringNotContainsString($title, $this->get('/exhibition?year=2002')->assertOk()->getContent());
    }

    public function test_partial_object_update_keeps_the_fields_not_posted(): void
    {
        $admin = $this->user();
        [$ioId] = $this->record($admin, 'gallery');
        $ex = $this->exhibition();
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post("/exhibition/$ex/objects", [
                'information_object_id' => $ioId, 'display_position' => 'Case 3', 'insurance_value' => '5000',
                'requires_loan' => '1', 'lender_institution' => 'Lender Museum', 'installation_notes' => 'Keep dim',
            ])->assertSessionHasNoErrors();
        $placement = (int) DB::table('exhibition_object')->where('exhibition_id', $ex)->value('id');

        $this->post("/exhibition/$ex/objects/$placement", ['status' => 'confirmed'])->assertSessionHasNoErrors()->assertRedirect();

        $row = DB::table('exhibition_object')->find($placement);
        $this->assertSame('confirmed', $row->status);
        $this->assertSame('Case 3', $row->display_position);
        $this->assertEquals(5000, (float) $row->insurance_value);
        $this->assertSame(1, (int) $row->requires_loan);
        $this->assertSame('Lender Museum', $row->lender_institution);
        $this->assertStringContainsString('Keep dim', (string) $row->installation_notes);

        // The edit form sends requires_loan=0 when the box is unticked: that clears the lender.
        $this->post("/exhibition/$ex/objects/$placement", ['requires_loan' => '0', 'display_position' => 'Case 4'])->assertSessionHasNoErrors();
        $row = DB::table('exhibition_object')->find($placement);
        $this->assertSame(0, (int) $row->requires_loan);
        $this->assertNull($row->lender_institution);
        $this->assertSame('Case 4', $row->display_position);
        $this->assertEquals(5000, (float) $row->insurance_value);
    }

    public function test_installation_images_upload_show_and_delete(): void
    {
        $dir = sys_get_temp_dir().'/exh-media-'.uniqid();
        mkdir($dir, 0775, true);
        config(['heratio.uploads_path' => $dir]);
        PackageInstaller::autoInstall($this->pkg(), true, $this->pkg().'/database/seed_dropdowns.sql');

        $ex = $this->exhibition();
        $this->actingAs($this->user())->withoutMiddleware(VerifyCsrfToken::class);

        $this->post("/exhibition/$ex/media", [
            'image' => UploadedFile::fake()->image('opening.jpg', 800, 600),
            'title' => 'Opening night view', 'caption' => 'The east wall on opening night',
            'credits' => 'Photo: Test Photographer', 'usage_type' => 'installation', 'is_primary' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $row = DB::table('exhibition_media')->where('exhibition_id', $ex)->first();
        $this->assertNotNull($row);
        $this->assertSame('installation', $row->usage_type);
        $this->assertSame(1, (int) $row->is_primary);
        $this->assertFileExists($dir.'/'.$row->file_path);

        $html = $this->get("/exhibition/$ex")->assertOk()->getContent();
        $this->assertStringContainsString('Installation images', $html);
        $this->assertStringContainsString('The east wall on opening night', $html);
        $this->assertStringContainsString('Photo: Test Photographer', $html);
        $this->assertMatchesRegularExpression('/<span class="badge bg-light text-dark border">\s*Installation/', $html);
        $this->get("/exhibition/$ex/media/{$row->id}/file")->assertOk();
        $this->get('/exhibition/'.$this->exhibition().'/media/'.$row->id.'/file')->assertNotFound(); // other exhibition

        // Not an image, or an unknown use: rejected.
        $this->post("/exhibition/$ex/media", ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'), 'usage_type' => 'installation'])
            ->assertSessionHasErrors('image');
        $this->post("/exhibition/$ex/media", ['image' => UploadedFile::fake()->image('y.png'), 'usage_type' => 'nonsense'])
            ->assertSessionHasErrors('usage_type');

        $this->post("/exhibition/$ex/media/{$row->id}/delete")->assertRedirect();
        $this->assertNull(DB::table('exhibition_media')->find($row->id));
        $this->assertFileDoesNotExist($dir.'/'.$row->file_path);
        @rmdir($dir.'/exhibition-media/'.$ex);
        @rmdir($dir.'/exhibition-media');
        @rmdir($dir);
    }
}

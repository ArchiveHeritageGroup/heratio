<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Every field on the gallery and museum forms comes back on edit, survives an
 * unchanged save, and shows on the record page.
 *
 * GalleryService::getBySlug did not select the museum_metadata columns the
 * form fills under CCO names (support, culture, rights statement, state,
 * related works, edition, subject display, inscriptions, condition notes), so
 * the edit form loaded them blank and the next save (Save anyway) wrote null
 * over them. The artwork page showed only older columns the form never writes.
 */
class GalleryFormRoundTripTest extends TestCase
{
    use DatabaseTransactions;

    /** Inputs that are not record fields, or are written elsewhere. */
    private const SKIP = '/^(_token|_method|id|parent|template|saveAnyway|creator|repository|cf_present|cf\[.*|item_.*|displayStandard.*|watermark_type_id|new_watermark_.*)$/';

    /** Free-text inputs of the add form (their typed value must show as typed). */
    private array $textFields = [];

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'gfrt-'.$id, 'email' => uniqid('gfrt-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    /**
     * What a browser submits for #editForm: name => value (selects: the chosen
     * option, else the first). Repeated names keep the last value.
     */
    private function formValues(string $html): array
    {
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();
        $form = (new \DOMXPath($doc))->query('//form[@id="editForm"]')->item(0);
        $this->assertNotNull($form, 'edit form found');
        $out = [];
        foreach ((new \DOMXPath($doc))->query('.//input|.//select|.//textarea', $form) as $el) {
            $name = $el->getAttribute('name');
            if ($name === '' || $el->hasAttribute('disabled')) {
                continue;
            }
            if ($el->nodeName === 'input') {
                $type = strtolower($el->getAttribute('type') ?: 'text');
                if (in_array($type, ['submit', 'button', 'file', 'reset'], true) || (in_array($type, ['checkbox', 'radio'], true) && ! $el->hasAttribute('checked'))) {
                    continue;
                }
                $out[$name] = $el->getAttribute('value');
            } elseif ($el->nodeName === 'textarea') {
                $out[$name] = $el->textContent;
            } else {
                $chosen = null;
                $options = $el->getElementsByTagName('option');
                foreach ($options as $o) {
                    if ($o->hasAttribute('selected')) {
                        $chosen = $o;
                    }
                }
                $chosen ??= $options->item(0);
                $out[$name] = $chosen ? $chosen->getAttribute('value') : '';
            }
        }

        return $out;
    }

    /** One distinct value per text field; the last real option of each select. */
    private function fillEverything(string $addHtml): array
    {
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$addHtml);
        libxml_clear_errors();
        $xp = new \DOMXPath($doc);
        $data = [];
        foreach ($xp->query('//form[@id="editForm"]//input[not(@type) or @type="text" or @type="number" or @type="date"]|//form[@id="editForm"]//textarea|//form[@id="editForm"]//select') as $el) {
            $name = $el->getAttribute('name');
            if ($name === '' || preg_match(self::SKIP, $name) || str_contains($name, '[')) {
                continue;
            }
            if ($el->nodeName === 'select') {
                $last = null;
                foreach ($el->getElementsByTagName('option') as $o) {
                    if ($o->getAttribute('value') !== '') {
                        $last = $o->getAttribute('value');
                    }
                }
                if ($last !== null) {
                    $data[$name] = $last;
                }
            } elseif ($el->getAttribute('type') === 'number') {
                $data[$name] = '7';
            } elseif ($el->getAttribute('type') === 'date') {
                $data[$name] = '2020-01-31';
            } else {
                $data[$name] = 'RT '.$name;
                $this->textFields[] = $name;
            }
        }

        return $data;
    }

    private function roundTrip(string $sector, string $showNeedleFields): void
    {
        $admin = $this->admin();
        $web = fn () => $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class);

        $data = $this->fillEverything($web()->get("/{$sector}/add")->assertOk()->getContent());
        $data['title'] = 'RT '.$sector.' '.uniqid();
        $this->assertGreaterThan(30, count($data), 'the form offers its fields');

        $web()->post("/{$sector}/store", $data + ['saveAnyway' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $data['title'])->value('id');
        $this->assertGreaterThan(0, $id);
        $slug = (string) DB::table('slug')->where('object_id', $id)->value('slug');

        // Every value comes back on the edit form.
        $loaded = $this->formValues($web()->get("/{$sector}/{$slug}/edit")->assertOk()->getContent());
        $missing = [];
        foreach ($data as $name => $value) {
            if (($loaded[$name] ?? null) !== $value) {
                $missing[$name] = $loaded[$name] ?? '(no input)';
            }
        }
        $this->assertSame([], $missing, 'fields that did not come back on the edit form');

        // Saving the loaded form unchanged keeps every stored value.
        $before = (array) DB::table('museum_metadata')->where('object_id', $id)->first();
        $web()->put("/{$sector}/{$slug}", $loaded + ['saveAnyway' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $after = (array) DB::table('museum_metadata')->where('object_id', $id)->first();
        unset($before['updated_at'], $after['updated_at']);
        $this->assertSame($before, $after);

        // The record page shows what the form saved.
        // Scripts carry the raw record for the translation tools; only visible markup counts.
        $show = (string) preg_replace('#<script\b.*?</script>#is', '', $web()->get("/{$sector}/{$slug}")->assertOk()->getContent());
        $this->assertGreaterThan(10, count(array_intersect(explode(',', $showNeedleFields), $this->textFields)), 'free-text fields checked');
        $notShown = [];
        foreach (array_intersect(explode(',', $showNeedleFields), $this->textFields) as $name) {
            if (! str_contains($show, e($data[$name] ?? 'missing input '.$name))) {
                $notShown[] = $name;
            }
        }
        $this->assertSame([], $notShown, 'saved fields missing from the record page');
    }

    public function test_gallery_form_fields_round_trip_and_show(): void
    {
        $this->roundTrip('gallery', self::SHOWN);
    }

    /** Form fields the record page must show (as typed: the free-text ones). */
    private const SHOWN = 'creator_display,dimensions_display,materials_display,support,culture,'
            .'height_value,width_value,dimension_notes,subject_display,subjects_depicted,iconography,named_subjects,'
            .'inscriptions,edition_number,edition_size,state,condition_summary,condition_notes,related_works,'
            .'rights_statement,school_group,components_count,location_within_repository,physical_description';

    public function test_museum_form_fields_round_trip(): void
    {
        $this->roundTrip('museum', self::SHOWN);
    }

    /**
     * Deleting an artwork or object keeps its condition reports, and the
     * report page no longer fails with "property slug on null".
     */
    private function deleteKeepsReportReadable(string $sector): void
    {
        $admin = $this->admin();
        $title = 'CR '.$sector.' '.uniqid();
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post("/{$sector}/store", ['title' => $title])->assertRedirect()->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $slug = (string) DB::table('slug')->where('object_id', $id)->value('slug');
        $report = (int) DB::table('condition_report')->insertGetId([
            'information_object_id' => $id, 'assessment_date' => '2026-12-01', 'context' => 'routine',
            'overall_rating' => 'good', 'priority' => 'low', 'summary' => 'CR summary '.$sector,
        ]);

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post("/{$sector}/{$slug}/delete")->assertRedirect();
        $this->assertFalse(DB::table('information_object')->where('id', $id)->exists());

        $html = $this->actingAs($admin)->get('/condition/report/'.$report)->assertOk()->getContent();
        $this->assertStringContainsString('id="condition-record-deleted"', $html);
        $this->assertStringContainsString('CR summary '.$sector, $html);
    }

    public function test_gallery_delete_keeps_condition_reports_readable(): void
    {
        $this->deleteKeepsReportReadable('gallery');
    }

    public function test_museum_delete_keeps_condition_reports_readable(): void
    {
        $this->deleteKeepsReportReadable('museum');
    }

    /** Staff see Print label and the condition reports on the record page. */
    public function test_show_pages_link_print_label_and_condition_reports(): void
    {
        $admin = $this->admin();
        foreach (['gallery', 'museum'] as $sector) {
            $title = 'PL '.$sector.' '.uniqid();
            $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
                ->post("/{$sector}/store", ['title' => $title])->assertRedirect()->assertSessionHasNoErrors();
            $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
            $slug = (string) DB::table('slug')->where('object_id', $id)->value('slug');

            $html = $this->actingAs($admin)->get("/{$sector}/{$slug}")->assertOk()->getContent();
            $this->assertStringContainsString('href="'.route('ahglabel.index', $slug).'"', $html, $sector.' print label');
            $this->assertStringContainsString('href="'.route('io.condition', $slug).'"', $html, $sector.' condition reports');
        }
    }
}

<?php

/**
 * GalleryArtworkFormFieldsTest - every field of the gallery artwork add and
 * edit forms (QA tick list 01, screens S7 and S26), one by one: saved on
 * create, shown on the artwork page, reloaded on edit, changed alone without
 * touching the others, and cleared to empty. Includes the Item Physical
 * Location section, which was never saved (the form read a stub table).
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

use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GalleryArtworkFormFieldsTest extends TestCase
{
    use DatabaseTransactions;

    /** The CCO fields of the form (tick list order). */
    private const CCO = [
        'work_type', 'work_type_qualifier', 'components_count', 'object_number', 'title', 'title_type', 'title_language',
        'alternate_title', 'creator_display', 'creator_role', 'attribution_qualifier', 'creation_date_display',
        'creation_date_earliest', 'creation_date_latest', 'creation_place', 'culture', 'style', 'period', 'school_group',
        'dimensions_display', 'height_value', 'width_value', 'depth_value', 'weight_value', 'dimension_notes',
        'materials_display', 'materials', 'techniques', 'support', 'subject_display', 'subjects_depicted', 'iconography',
        'named_subjects', 'inscriptions', 'signature', 'marks', 'edition_number', 'edition_size', 'state',
        'impression_quality', 'description', 'physical_description', 'condition_summary', 'condition_notes', 'repository',
        'location_within_repository', 'credit_line', 'related_works', 'relationship_type', 'exhibition_history',
        'rights_statement', 'copyright_holder', 'reproduction_conditions', 'icip_sensitivity',
    ];

    private const ITEM = [
        'item_physical_object_id', 'item_barcode', 'item_box_number', 'item_folder_number', 'item_shelf', 'item_row',
        'item_position', 'item_item_number', 'item_extent_value', 'item_extent_unit', 'item_condition_status',
        'item_access_status', 'item_condition_notes', 'item_location_notes',
    ];

    /** Required in the generic template: never cleared. */
    private const REQUIRED = ['work_type', 'object_number', 'title', 'title_type', 'creator_display', 'creator_role',
        'creation_date_display', 'dimensions_display', 'materials_display', 'support', 'repository'];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'gaf-'.$id, 'email' => uniqid('gaf-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        $this->admin = User::findOrFail($id);
        // Two storage containers and a second repository so every select has a choice to change to.
        foreach (['QA box A', 'QA box B'] as $name) {
            $po = (int) DB::table('object')->insertGetId(['class_name' => 'QubitPhysicalObject', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('physical_object')->insert(['id' => $po, 'source_culture' => 'en']);
            DB::table('physical_object_i18n')->insert(['id' => $po, 'culture' => 'en', 'name' => $name, 'location' => 'QA strongroom']);
        }
        // The ICIP select reads the vocabulary label cache (filled from the ICIP vocabulary on live sites).
        foreach (['Open' => 'Open', 'Restricted' => 'Restricted'] as $concept => $label) {
            DB::table('vocabulary_label_cache')->insert(['uri' => 'https://heratio.theahg.co.za/vocabulary/icip#'.$concept, 'culture' => 'en', 'preferred_label' => $label, 'source_vocabulary' => 'icip']);
        }
        foreach (['QA Repository A', 'QA Repository B'] as $name) {
            $r = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('actor')->insert(['id' => $r, 'source_culture' => 'en']);
            DB::table('actor_i18n')->insert(['id' => $r, 'culture' => 'en', 'authorized_form_of_name' => $name]);
            DB::table('repository')->insert(['id' => $r, 'source_culture' => 'en']);
            DB::table('slug')->insert(['object_id' => $r, 'slug' => 'qa-repo-'.$r]);
        }
    }

    private function web()
    {
        return $this->actingAs($this->admin)->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function xpath(string $html): \DOMXPath
    {
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();

        return new \DOMXPath($doc);
    }

    /** name => [kind, options code => label] for the fields under test. */
    private function inputs(string $html): array
    {
        $xp = $this->xpath($html);
        $out = [];
        foreach (array_merge(self::CCO, self::ITEM) as $name) {
            $el = $xp->query('//form[@id="editForm"]//*[@name="'.$name.'"]')->item(0);
            $this->assertNotNull($el, 'input '.$name.' on the form');
            $opts = [];
            if ($el->nodeName === 'select') {
                foreach ($el->getElementsByTagName('option') as $o) {
                    if ($o->getAttribute('value') !== '') {
                        $opts[$o->getAttribute('value')] = trim($o->textContent);
                    }
                }
            }
            $out[$name] = [$el->nodeName === 'select' ? 'select' : ($el->getAttribute('type') ?: $el->nodeName), $opts];
        }

        return $out;
    }

    /** What the browser submits for #editForm. */
    private function formValues(string $html): array
    {
        $xp = $this->xpath($html);
        $out = [];
        foreach ($xp->query('//form[@id="editForm"]//input|//form[@id="editForm"]//select|//form[@id="editForm"]//textarea') as $el) {
            $name = $el->getAttribute('name');
            if ($name === '' || $el->hasAttribute('disabled') || str_contains($name, '[')) {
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
                $chosen = '';
                foreach ($el->getElementsByTagName('option') as $o) {
                    if ($o->hasAttribute('selected')) {
                        $chosen = $o->getAttribute('value');
                    }
                }
                $out[$name] = $chosen;
            }
        }

        return $out;
    }

    /** A value per field; $n picks a different value for the change pass. */
    private function value(string $name, array $input, int $n): string
    {
        [$kind, $opts] = $input;
        if ($kind === 'select' && count($opts) < 2) {
            $this->fail($name.' offers '.count($opts).' options: '.json_encode($opts));
        }

        return match (true) {
            $kind === 'select' => (string) array_keys($opts)[$n === 1 ? count($opts) - 1 : count($opts) - 2],
            $kind === 'date' => $n === 1 ? '2020-01-31' : '2021-02-28',
            $kind === 'number' => $n === 1 ? '7' : '9',
            $name === 'title_language' => $n === 1 ? 'qaa' : 'qab',   // ISO 639-2 private codes: "en" is on every page
            default => ($n === 1 ? 'QA ' : 'QA changed ').$name.'.',   // closing dot: "QA materials" is also in "QA materials_display"
        };
    }

    private function create(array $inputs): array
    {
        $data = ['saveAnyway' => '1'];
        foreach ($inputs as $name => $input) {
            $data[$name] = $this->value($name, $input, 1);
        }
        $data['title'] = 'QA artwork '.uniqid();
        $res = $this->web()->post('/gallery/store', $data);
        $this->assertTrue($res->isRedirect(), 'store: '.$res->getStatusCode().' '.substr(strip_tags((string) ($res->exception?->getMessage() ?? '')), 0, 400));
        $res->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $data['title'])->value('id');
        $this->assertGreaterThan(0, $id);

        return [$id, (string) DB::table('slug')->where('object_id', $id)->value('slug'), $data];
    }

    /** Visible markup of the artwork page (scripts carry raw data for the translation tools). */
    private function page(string $slug): string
    {
        return (string) preg_replace('#<script\b.*?</script>#is', '', $this->web()->get('/gallery/'.$slug)->assertOk()->getContent());
    }

    public function test_every_field_saves_on_create_shows_on_the_page_and_reloads(): void
    {
        $add = $this->web()->get('/gallery/add')->assertOk()->getContent();
        $inputs = $this->inputs($add);
        [, $slug, $data] = $this->create($inputs);

        $loaded = $this->formValues($this->web()->get('/gallery/'.$slug.'/edit')->assertOk()->getContent());
        $notReloaded = [];
        foreach ($inputs as $name => $input) {
            if (($loaded[$name] ?? null) !== $data[$name]) {
                $notReloaded[$name] = ($loaded[$name] ?? '(none)').' != '.$data[$name];
            }
        }
        $this->assertSame([], $notReloaded, 'saved on create and reloaded on edit');

        $page = $this->page($slug);
        $notShown = [];
        foreach ($inputs as $name => [$kind, $opts]) {
            $shown = $kind === 'select' ? $opts[$data[$name]] : $data[$name];
            if ($kind === 'date') {
                $shown = $data[$name];
            }
            if (! str_contains($page, e($shown)) && ! str_contains($page, $shown)) {
                $notShown[] = $name.' ('.$shown.')';
            }
        }
        $this->assertSame([], $notShown, 'shown on the artwork page');
    }

    public function test_each_field_change_saves_alone(): void
    {
        $inputs = $this->inputs($this->web()->get('/gallery/add')->getContent());
        [$id, $slug] = $this->create($inputs);
        $failed = [];
        foreach ($inputs as $name => $input) {
            $before = $this->formValues($this->web()->get('/gallery/'.$slug.'/edit')->getContent());
            $new = $this->value($name, $input, 2);
            $this->web()->put('/gallery/'.$slug, array_merge($before, [$name => $new, 'saveAnyway' => '1']))->assertRedirect()->assertSessionHasNoErrors();
            $after = $this->formValues($this->web()->get('/gallery/'.$slug.'/edit')->getContent());
            if (($after[$name] ?? null) !== $new) {
                $failed[] = $name.' not changed';
            }
            $expect = array_merge($before, [$name => $new]);
            foreach (array_merge(self::CCO, self::ITEM) as $other) {
                if (($after[$other] ?? null) !== ($expect[$other] ?? null)) {
                    $failed[] = $other.' changed when '.$name.' was edited';
                }
            }
        }
        $this->assertSame([], $failed);
    }

    public function test_clearing_each_optional_field_saves_empty(): void
    {
        $inputs = $this->inputs($this->web()->get('/gallery/add')->getContent());
        [$id, $slug, $data] = $this->create($inputs);
        $loaded = $this->formValues($this->web()->get('/gallery/'.$slug.'/edit')->getContent());
        $optional = array_diff(array_keys($inputs), self::REQUIRED);
        $this->web()->put('/gallery/'.$slug, array_merge($loaded, array_fill_keys($optional, ''), ['saveAnyway' => '1']))
            ->assertRedirect()->assertSessionHasNoErrors();
        $after = $this->formValues($this->web()->get('/gallery/'.$slug.'/edit')->getContent());
        $kept = [];
        foreach ($optional as $name) {
            $v = $after[$name] ?? '';
            if ($v !== '') {
                $kept[$name] = $v;
            }
        }
        $this->assertSame([], $kept, 'cleared fields come back empty');
        $page = $this->page($slug);
        foreach ($optional as $name) {
            if ($inputs[$name][0] !== 'select' && $inputs[$name][0] !== 'date' && $inputs[$name][0] !== 'number') {
                $this->assertStringNotContainsString(e($data[$name]), $page, $name.' gone from the page');
            }
        }
        $this->assertFalse(DB::table('information_object_physical_location')->where('information_object_id', $id)->exists(), 'blank location section removes the row');
    }

    public function test_a_save_without_the_location_section_keeps_it(): void
    {
        $inputs = $this->inputs($this->web()->get('/gallery/add')->getContent());
        [$id, $slug, $data] = $this->create($inputs);
        $this->web()->put('/gallery/'.$slug, ['title' => $data['title'], 'saveAnyway' => '1'])->assertRedirect();
        $this->assertSame('QA item_barcode.', DB::table('information_object_physical_location')->where('information_object_id', $id)->value('barcode'));
    }

    public function test_the_location_section_is_staff_only_on_the_page(): void
    {
        $inputs = $this->inputs($this->web()->get('/gallery/add')->getContent());
        [$id, $slug] = $this->create($inputs);
        $this->assertStringContainsString('id="item-physical-location"', $this->page($slug));
        DB::table('status')->updateOrInsert(['object_id' => $id, 'type_id' => 158], ['status_id' => 160]);
        auth()->logout();
        \AhgCore\Services\AclService::forgetUser();
        $this->assertStringNotContainsString('id="item-physical-location"', $this->get('/gallery/'.$slug)->assertOk()->getContent());
    }

    public function test_select_options_come_from_the_dropdown_manager(): void
    {
        $inputs = $this->inputs($this->web()->get('/gallery/add')->getContent());
        $groups = [
            'work_type_qualifier' => 'gallery_work_type_qualifier', 'title_type' => 'cco_title_type',
            'attribution_qualifier' => 'cco_attribution_qualifier', 'impression_quality' => 'gallery_impression_quality',
            'relationship_type' => 'gallery_relationship_type', 'item_extent_unit' => 'physical_extent_unit',
            'item_condition_status' => 'condition_rating', 'item_access_status' => 'physical_access_status',
        ];
        foreach ($groups as $name => $taxonomy) {
            $codes = DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('is_active', 1)->pluck('code')->map(fn ($c) => (string) $c)->sort()->values()->all();
            $offered = array_map('strval', array_keys($inputs[$name][1]));
            sort($offered);
            $this->assertNotEmpty($codes, $taxonomy.' seeded');
            $this->assertSame($codes, $offered, $name.' offers the '.$taxonomy.' list');
        }
        $repos = DB::table('repository')->pluck('id')->map(fn ($i) => (string) $i)->all();
        $this->assertSame([], array_diff(array_map('strval', array_keys($inputs['repository'][1])), $repos), 'repository options are repositories');
        $this->assertContains('QA box A (QA strongroom)', $inputs['item_physical_object_id'][1], 'containers from physical objects');
    }

    public function test_creator_authority_and_template_are_saved_reloaded_and_kept(): void
    {
        $actor = fn (string $name) => tap((int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]), function ($a) use ($name) {
            DB::table('actor')->insert(['id' => $a, 'source_culture' => 'en']);
            DB::table('actor_i18n')->insert(['id' => $a, 'culture' => 'en', 'authorized_form_of_name' => $name]);
            DB::table('slug')->insert(['object_id' => $a, 'slug' => 'qa-artist-'.$a]);
        });
        [$a, $b] = [$actor('QA Painter One'), $actor('QA Painter Two')];
        $title = 'QA creator '.uniqid();
        $this->web()->post('/gallery/store', ['title' => $title, 'creator' => $a, 'template' => 'painting', 'saveAnyway' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $slug = (string) DB::table('slug')->where('object_id', $id)->value('slug');
        $creators = fn () => DB::table('event')->where('object_id', $id)->where('type_id', \AhgCore\Constants\TermId::EVENT_TYPE_CREATION)->pluck('actor_id')->filter()->values()->all();
        $this->assertSame([$a], $creators());

        $loaded = $this->formValues($this->web()->get('/gallery/'.$slug.'/edit')->getContent());
        $this->assertSame((string) $a, $loaded['creator']);
        $this->assertSame('painting', $loaded['template']);
        $this->assertSame((string) $id, $loaded['id']);
        $this->assertStringContainsString('href="'.url('/actor/qa-artist-'.$a).'"', $this->page($slug));

        $this->web()->put('/gallery/'.$slug, array_merge($loaded, ['title' => $title.' x', 'saveAnyway' => '1']))->assertRedirect();
        $this->assertSame([$a], $creators(), 'kept when another field changes');
        $this->web()->put('/gallery/'.$slug, array_merge($loaded, ['creator' => $b, 'saveAnyway' => '1']))->assertRedirect();
        $this->assertSame([$b], $creators(), 'changed');
    }
}

<?php

/**
 * ConditionTickTest - condition screens, posting what each rendered form sends:
 * every report field and damage row, photos on both screens (upload, marks,
 * delete and the file behind them), filters, and who may see or change the
 * condition data of a record.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * This file is part of Heratio. AGPL-3.0-or-later.
 */

namespace Tests\Feature;

use AhgCondition\Services\ConditionService;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\FillsRenderedForms;
use Tests\TestCase;

class ConditionTickTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        $this->tmp = sys_get_temp_dir().'/cond-tick-'.uniqid();
        mkdir($this->tmp.'/uploads', 0777, true);
        config(['heratio.storage_path' => $this->tmp, 'heratio.uploads_path' => $this->tmp.'/uploads']);
        $this->withoutMiddleware([VerifyCsrfToken::class]);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->tmp));
        parent::tearDown();
    }

    private function user(int $group): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'ctt-'.$id, 'email' => uniqid('ctt-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    private function record(bool $published = false): array
    {
        $lft = 860000000 + random_int(1, 40000000) * 2;
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'source_culture' => 'en', 'lft' => $lft, 'rgt' => $lft + 1, 'parent_id' => 1]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'Tick work '.$id]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'ctt-'.$id]);
        DB::table('status')->insert(['id' => $id, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        return [$id, 'ctt-'.$id];
    }

    private function check(int $io, string $rating = 'poor', array $extra = []): int
    {
        return (int) DB::table('spectrum_condition_check')->insertGetId($extra + [
            'object_id' => $io, 'condition_check_reference' => 'CC-TICK-'.uniqid(), 'check_date' => '2026-11-30 10:00:00',
            'check_reason' => 'loan_out', 'checked_by' => 'Tick', 'overall_condition' => $rating,
            'condition_note' => 'Tick risk note', 'created_at' => now(),
        ]);
    }

    private function report(int $io): int
    {
        return (int) DB::table('condition_report')->insertGetId(['information_object_id' => $io, 'assessment_date' => '2026-11-01', 'overall_rating' => 'good', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function jpg(): UploadedFile
    {
        $p = $this->tmp.'/src-'.uniqid().'.jpg';
        imagejpeg(imagecreatetruecolor(60, 40), $p);

        return new UploadedFile($p, 'evil name.php.jpg', 'image/jpeg', null, true);
    }

    public function test_every_report_field_and_damage_row_is_saved_and_shown(): void
    {
        [$io, $slug] = $this->record();
        $this->actingAs($this->user(100));
        $html = $this->get(route('io.condition.create', $slug))->assertOk()->getContent();
        $form = $this->formFromHtml($html, '/store');
        $this->assertEqualsCanonicalizing(['assessment_date', 'context', 'next_check_date', 'overall_rating', 'priority', 'summary', 'recommendations', 'environmental_notes', 'handling_notes', 'display_notes', 'storage_notes'], array_keys($form['fields']));
        // As the page opens, context and priority already show what will be stored.
        $shown = $this->formFromHtml($html, '/store', asRendered: true)['fields'];
        $this->assertSame(['routine', 'normal'], [$shown['context'], $shown['priority']]);

        $lists = app(\AhgCondition\Services\ConditionReportService::class);
        $types = $lists->getDamageTypeOptions();
        $severities = $lists->getSeverityOptions();
        $t = array_keys($types);
        $s = array_keys($severities);
        // Three rows with the middle one left empty: each keeps its own severity.
        $this->post($form['action'], $form['fields'] + [
            'damage_type' => [$t[0], '', $t[1]],
            'damage_location' => ['Upper left', '', 'Spine'],
            'damage_severity' => [end($s), $s[0], $s[1]],
            'damage_description' => ['First tear', '', 'Loose board'],
        ])->assertSessionHasNoErrors()->assertRedirect(route('io.condition', $slug));
        $this->get(route('io.condition', $slug))->assertSee('Condition report created successfully.');

        $row = DB::table('condition_report')->where('information_object_id', $io)->first();
        foreach ($form['fields'] as $field => $value) {
            $this->assertStringStartsWith($value, (string) $row->$field, $field);
        }
        $this->assertSame([[$t[0], 'Upper left', end($s), 'First tear'], [$t[1], 'Spine', $s[1], 'Loose board']],
            DB::table('condition_damage')->where('condition_report_id', $row->id)->orderBy('id')->get()->map(fn ($d) => [$d->damage_type, $d->location, $d->severity, $d->description])->all());

        $page = $this->get(route('io.condition.show', $row->id))->assertOk();
        foreach (['summary', 'recommendations', 'environmental_notes', 'handling_notes', 'display_notes', 'storage_notes', 'next_check_date', 'assessment_date'] as $field) {
            $page->assertSee($form['fields'][$field]);
        }
        $page->assertSee($lists->getContextOptions()[$row->context])->assertSee($lists->getPriorityOptions()[$row->priority])
            ->assertSee($lists->getRatingOptions()[$row->overall_rating])
            ->assertSee('Upper left')->assertSee('Loose board')->assertSee($types[$t[1]])->assertSee($severities[$s[1]]);
    }

    public function test_damage_rows_come_back_after_a_mistake(): void
    {
        [, $slug] = $this->record();
        $this->actingAs($this->user(100));
        $type = array_keys(app(\AhgCondition\Services\ConditionReportService::class)->getDamageTypeOptions())[1];
        $html = $this->from(route('io.condition.create', $slug))->followingRedirects()->post(route('io.condition.store', $slug), [
            'assessment_date' => '2026-12-01', 'damage_type' => ['', $type], 'damage_location' => ['', 'Back cover'],
            'damage_severity' => ['minor', 'severe'], 'damage_description' => ['', 'Split joint'],
        ])->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'name="damage_type[]"'));
        $this->assertStringContainsString('value="Back cover"', $html);
        $this->assertStringContainsString('value="Split joint"', $html);
        $this->assertMatchesRegularExpression('/value="severe"\s+selected/', $html);
        $this->assertSame(0, DB::table('condition_report')->where('summary', 'never')->count());
    }

    public static function photoScreens(): array
    {
        return ['report page' => ['report'], 'check page' => ['check'], 'photo manager' => ['manager']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('photoScreens')]
    public function test_photo_upload_marks_and_delete(string $screen): void
    {
        [$io] = $this->record();
        $this->actingAs($this->user(100));
        $source = $screen === 'report' ? $this->report($io) : $this->check($io);
        [$page, $part, $typeField] = match ($screen) {
            'report' => [route('io.condition.show', $source), "/condition/report/$source/photo", 'image_type'],
            'check' => [route('io.condition.spectrum.show', $source), "/condition/check/$source/photos", 'image_type'],
            'manager' => [route('condition.photos', $source), '/condition/photo/upload', 'photo_type'],
        };
        $form = $this->formFromHtml($this->get($page)->assertOk()->getContent(), $part);
        $this->from($page)->post($form['action'], $form['fields'] + ['photo' => $this->jpg()])->assertSessionHasNoErrors()->assertRedirect($page);

        $photo = DB::table('spectrum_condition_photo')->where('source_id', $source)->where('source_type', $screen === 'report' ? 'report' : 'check')->first();
        $this->assertNotNull($photo);
        $this->assertSame([$form['fields'][$typeField], $form['fields']['caption'], 'evil name.php.jpg'], [$photo->photo_type, $photo->caption, $photo->original_filename]);
        $this->assertStringNotContainsString('php', $photo->filename);
        $file = ConditionService::photoFile($photo);
        $this->assertFileExists((string) $file);
        $this->get($page)->assertSee('Photo uploaded.')->assertSee(ConditionService::photoUrl($photo), false)->assertSee($photo->caption)
            ->assertDontSee($this->tmp);

        // Marks: saved by the page's own address, read back by both.
        $marks = [['id' => 'ann_1', 'label' => 'Crack', 'fabricData' => ['left' => 5, 'type' => 'rect']]];
        $save = $screen === 'manager'
            ? $this->postJson(route('condition.annotation.save'), ['photo_id' => $photo->id, 'annotations' => $marks])
            : $this->postJson(route('io.condition.annotation', $photo->id), ['photo_id' => $photo->id, 'annotations' => $marks]);
        $save->assertOk()->assertJson(['success' => true]);
        $this->getJson(route('condition.annotation.get', ['photo_id' => $photo->id]))->assertJsonPath('annotations', $marks);
        $this->getJson(route('io.condition.annotation', $photo->id))->assertJsonPath('annotations', $marks);
        $this->get(route('condition.annotate', $photo->id))->assertOk()->assertSee('condition-annotator.js')->assertSee('save-annotations')->assertSee(ConditionService::photoUrl($photo), false);

        // A second row showing the same file keeps the file; the last one takes it along.
        $copy = (array) $photo;
        unset($copy['id']);
        $twin = (int) DB::table('spectrum_condition_photo')->insertGetId($copy);
        $delete = $this->formFromHtml($this->get($page)->getContent(), '/condition/photo/'.$photo->id);
        $this->from($page)->call($delete['method'], $delete['action'], $delete['fields'])->assertRedirect($page);
        $this->assertNull(DB::table('spectrum_condition_photo')->find($photo->id));
        $this->assertFileExists($file);
        $this->assertTrue((new ConditionService)->deletePhoto($twin, (int) auth()->id()));
        $this->assertFileDoesNotExist($file);
    }

    public function test_photo_form_refuses_other_files_and_types(): void
    {
        [$io] = $this->record();
        $this->actingAs($this->user(100));
        $check = $this->check($io);
        $page = route('condition.photos', $check);
        $this->from($page)->post(route('condition.photo.upload'), ['condition_check_id' => $check, 'photo_type' => 'detail', 'photo' => UploadedFile::fake()->createWithContent('a.php', '<?php')])
            ->assertRedirect($page)->assertSessionHasErrors('photo');
        $this->from($page)->post(route('condition.photo.upload'), ['condition_check_id' => $check, 'photo_type' => 'nonsense', 'photo' => $this->jpg()])->assertSessionHasErrors('photo_type');
        $this->postJson(route('condition.photo.upload'), ['condition_check_id' => $check, 'photo_type' => 'detail', 'photo' => $this->jpg()])->assertOk()->assertJson(['success' => true]);
        $this->assertSame(1, DB::table('spectrum_condition_photo')->where('condition_check_id', $check)->count());
    }

    /** Condition data follows the record: what you may not open or change there, you may not here. */
    public function test_condition_data_follows_the_record(): void
    {
        [$io, $slug] = $this->record();
        $check = $this->check($io);
        $report = $this->report($io);
        $photo = fn (string $type, int $source) => (int) DB::table('spectrum_condition_photo')->insertGetId(['condition_check_id' => $type === 'check' ? $source : null, 'source_type' => $type, 'source_id' => $source, 'filename' => uniqid().'.jpg', 'created_at' => now()]);
        $ids = [$photo('check', $check), $photo('report', $report)];
        $reads = [route('io.condition', $slug), route('io.condition.show', $report), route('io.condition.spectrum.show', $check), route('condition.check', $slug),
            route('condition.view', $check), route('condition.export', $check), route('condition.photos', $check),
            route('condition.annotate', $ids[0]), route('condition.annotate', $ids[1]), route('condition.annotation.get', ['photo_id' => $ids[0]]), '/condition/check?object_id='.$io];

        // A reader cannot open the condition pages of an unpublished record.
        $this->actingAs($this->user(99));
        foreach ($reads as $url) {
            $this->get($url)->assertNotFound();
        }
        // Published, they may read, and see nothing to change it with.
        DB::table('status')->where('object_id', $io)->where('type_id', 158)->update(['status_id' => 160]);
        foreach ($reads as $url) {
            AclService::forgetUser();
            $this->get($url)->assertOk();
        }
        $this->get(route('io.condition', $slug))->assertDontSee('New Condition Report');
        $this->get(route('condition.photos', $check))->assertDontSee('upload-form')->assertDontSee('/delete');
        $this->get(route('io.condition.show', $report))->assertDontSee('name="photo"', false)->assertDontSee('btn btn-outline-danger btn-sm');

        // An editor shut out of this one record can neither read nor change its condition data.
        DB::table('status')->where('object_id', $io)->where('type_id', 158)->update(['status_id' => 159]);
        $editor = $this->user(101);
        $this->actingAs($editor);
        foreach ($reads as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['read', 'create', 'update', 'delete'] as $action) {
            DB::table('acl_permission')->insert(['user_id' => $editor->id, 'object_id' => $io, 'action' => $action, 'grant_deny' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }
        AclService::forgetUser();
        foreach ($reads as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get(route('io.condition.create', $slug))->assertNotFound();
        $this->post(route('io.condition.store', $slug), ['assessment_date' => '2026-12-01', 'overall_rating' => 'good'])->assertNotFound();
        $this->post(route('io.condition.photo.upload', $report), ['photo' => $this->jpg()])->assertNotFound();
        $this->post(route('io.condition.check.photo.upload', $check), ['photo' => $this->jpg()])->assertNotFound();
        $this->post(route('condition.photo.upload'), ['condition_check_id' => $check, 'photo' => $this->jpg()])->assertNotFound();
        $this->postJson(route('condition.annotation.save'), ['photo_id' => $ids[0], 'annotations' => []])->assertNotFound();
        $this->postJson(route('io.condition.annotation', $ids[1]), ['annotations' => []])->assertNotFound();
        $this->postJson(route('io.condition.ai-assess'), ['photo_id' => $ids[0]])->assertNotFound();
        $this->post(route('condition.photo.delete', $ids[0]))->assertNotFound();
        $this->delete(route('io.condition.photo.delete', $ids[1]))->assertNotFound();
        $this->assertSame(2, DB::table('spectrum_condition_photo')->whereIn('id', $ids)->whereNull('annotations')->count());
        $this->assertSame(1, DB::table('condition_report')->where('information_object_id', $io)->count());

        // Allowed to read but not to change: told so.
        DB::table('acl_permission')->where('user_id', $editor->id)->where('action', 'read')->delete();
        AclService::forgetUser();
        $this->get(route('io.condition', $slug))->assertOk()->assertDontSee('New Condition Report');
        $this->get(route('io.condition.create', $slug))->assertForbidden();
        $this->post(route('condition.photo.delete', $ids[0]))->assertForbidden();
    }

    public function test_ai_scan_reports_on_the_photos_own_record_only(): void
    {
        [$io] = $this->record();
        [$other] = $this->record();
        $check = $this->check($io);
        $photo = (int) DB::table('spectrum_condition_photo')->insertGetId(['condition_check_id' => $check, 'source_type' => 'check', 'source_id' => $check, 'filename' => 'gone.jpg', 'file_path' => '/secret/place/gone.jpg', 'created_at' => now()]);
        $this->actingAs($this->user(100));
        $res = $this->postJson(route('io.condition.ai-assess'), ['photo_id' => $photo, 'object_id' => $other])->assertOk()->assertJson(['success' => false]);
        $this->assertStringNotContainsString('secret', $res->getContent());
        $this->assertSame(0, DB::table('condition_report')->whereIn('information_object_id', [$io, $other])->count());
    }

    public function test_ai_scan_files_a_report_with_its_damage(): void
    {
        [$io] = $this->record();
        $this->actingAs($this->user(100));
        $check = $this->check($io);
        $this->post(route('io.condition.check.photo.upload', $check), ['image_type' => 'detail', 'photo' => $this->jpg()])->assertSessionHasNoErrors();
        $photo = DB::table('spectrum_condition_photo')->where('condition_check_id', $check)->value('id');
        $text = "RATING: poor\nSEVERITY: severe\nDAMAGE: torn, stain, none\nDESCRIPTION: A long tear.\nRECOMMENDATIONS: Mend it.";
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['response' => $text, 'message' => ['content' => $text], 'choices' => [['message' => ['content' => $text]]], 'content' => [['type' => 'text', 'text' => $text]]])]);
        $data = $this->postJson(route('io.condition.ai-assess'), ['photo_id' => $photo])->assertOk()->assertJson(['success' => true, 'overall_rating' => 'poor', 'description' => 'A long tear.'])->json();
        $row = DB::table('condition_report')->find($data['report_id']);
        $this->assertSame([$io, 'ai_assessment', 'poor', 'A long tear.', 'Mend it.', 'high', (int) auth()->id()], [(int) $row->information_object_id, $row->context, $row->overall_rating, $row->summary, $row->recommendations, $row->priority, (int) $row->assessor_user_id]);
        $this->assertSame(['stain', 'tear'], DB::table('condition_damage')->where('condition_report_id', $row->id)->orderBy('damage_type')->pluck('damage_type')->all());
        $this->get(route('io.condition.show', $row->id))->assertOk()->assertSee('AI assessment')->assertSee('Mend it.');
    }

    public function test_risk_and_list_filters_and_row_links(): void
    {
        [$io] = $this->record();
        $this->actingAs($this->user(100));
        $ref = fn (int $id) => DB::table('spectrum_condition_check')->where('id', $id)->value('condition_check_reference');
        $later = ['check_date' => '2036-01-01 10:00:00'];
        $poor = $this->check($io, 'poor', $later);
        $critical = $this->check($io, 'critical', $later);
        $good = $this->check($io, 'good', $later);

        $html = $this->get('/admin/condition/risk')->assertOk()->getContent();
        $this->assertSame(['all', 'poor', 'critical'], $this->choices($html, 'level'));
        foreach (['all' => [1, 1], 'poor' => [1, 0], 'critical' => [0, 1]] as $level => [$p, $c]) {
            $page = $this->get('/admin/condition/risk?level='.$level)->assertOk()->assertSee('Tick risk note')->assertDontSee($ref($good));
            $p ? $page->assertSee($ref($poor)) : $page->assertDontSee($ref($poor));
            $c ? $page->assertSee($ref($critical)) : $page->assertDontSee($ref($critical));
            $this->assertMatchesRegularExpression('/value="'.$level.'"\s*selected/', $page->getContent());
        }
        $this->get('/admin/condition/risk')->assertSee('/condition/'.$poor.'/view');
        $this->get(route('condition.list', ['condition' => 'good']))->assertSee($ref($good))->assertSee('/condition/'.$good.'/view')->assertDontSee($ref($poor));
        $this->get(route('condition.list'))->assertSee($ref($good))->assertSee($ref($poor));
        $this->get('/admin/condition')->assertOk()->assertSee($ref($poor))->assertSee('/condition/check/'.$poor.'/manage-photos');
        $this->get('/condition/admin')->assertOk()->assertSee($ref($poor));
    }

    private function choices(string $html, string $name): array
    {
        preg_match('/<select[^>]*name="'.$name.'".*?<\/select>/s', $html, $m);
        preg_match_all('/<option value="([^"]*)"/', $m[0] ?? '', $o);

        return $o[1];
    }
}

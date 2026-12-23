<?php

namespace Tests\Feature;

use AhgIiifCollection\Services\IiifValidationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1810 to #1816: the job queue, batches and report screens, the IIIF
 * validation dashboard and media queue, linking an authority record to
 * museum objects, and splitting an authority record. Each test writes
 * through the page and reads back what was stored.
 */
class AdminScreensAndAuthorityRecordsTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAsAdmin();
    }

    private function queueJob(string $class, bool $running = false): int
    {
        return (int) DB::table('jobs')->insertGetId([
            'queue' => 'default', 'attempts' => $running ? 1 : 0, 'reserved_at' => $running ? time() : null,
            'available_at' => time(), 'created_at' => time(),
            'payload' => json_encode(['displayName' => $class, 'data' => ['command' => 'O:1:"x":1:{s:8:"masterId";i:4242;}']]),
        ]);
    }

    private function failedJob(string $class): string
    {
        $uuid = (string) Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid, 'connection' => 'database', 'queue' => 'qa-queue', 'failed_at' => now(),
            'payload' => json_encode(['uuid' => $uuid, 'displayName' => $class, 'job' => 'Illuminate\\Queue\\CallQueuedHandler@call', 'data' => ['commandName' => $class, 'command' => 'O:1:"x":0:{}']]),
            'exception' => "RuntimeException: QA failure for {$class}\n#0 trace",
        ]);

        return $uuid;
    }

    public function test_queue_browse_media_queue_and_batches_read_the_queue(): void
    {
        $this->queueJob('App\\Jobs\\QaOtherJob');
        $this->queueJob(\AhgCore\Jobs\GenerateMediaDerivativesJob::class, true);
        $other = $this->failedJob('App\\Jobs\\QaOtherJob');
        $media = $this->failedJob(\AhgCore\Jobs\RegenerateMediaJob::class);

        $this->get(route('job.queue-browse'))->assertOk()
            ->assertSee('QaOtherJob')->assertSee('GenerateMediaDerivativesJob')->assertSee('QA failure for App\\Jobs\\QaOtherJob')->assertSee('masterId 4242');

        // The media queue shows only derivative jobs.
        $html = $this->get(route('iiif.media-queue'))->assertOk()->getContent();
        $this->assertStringContainsString('GenerateMediaDerivativesJob', $html);
        $this->assertStringContainsString('QA failure for AhgCore', $html);
        $this->assertStringNotContainsString('QaOtherJob', $html);

        // Remove deletes the failed job; Retry puts it back on its queue.
        $this->post(route('job.queue-forget', $other))->assertSessionHas('notice');
        $this->assertFalse(DB::table('failed_jobs')->where('uuid', $other)->exists());
        $waitingBefore = DB::table('jobs')->count();
        $this->post(route('job.queue-retry', $media))->assertSessionHas('notice');
        $this->assertFalse(DB::table('failed_jobs')->where('uuid', $media)->exists());
        $this->assertSame($waitingBefore + 1, DB::table('jobs')->count());
        $this->post(route('job.queue-retry', $media))->assertSessionHas('error');

        DB::table('job_batches')->insert(['id' => (string) Str::uuid(), 'name' => 'QA thumbnails batch', 'total_jobs' => 8, 'pending_jobs' => 2,
            'failed_jobs' => 1, 'failed_job_ids' => '[]', 'options' => '', 'created_at' => time()]);
        $this->get(route('job.queue-batches'))->assertOk()->assertSee('QA thumbnails batch')->assertSee('75%')->assertSee('6 of 8 done');
    }

    public function test_jobs_report_counts_and_averages_the_job_table(): void
    {
        $job = function (int $status, ?string $completed) {
            $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitJob', 'created_at' => '2099-03-01 10:00:00', 'updated_at' => now(), 'serial_number' => 0]);
            DB::table('job')->insert(['id' => $id, 'name' => 'QA export', 'status_id' => $status, 'completed_at' => $completed]);
        };
        $job(184, '2099-03-01 10:00:30');
        $job(184, '2099-03-01 10:01:30');
        $job(185, '2099-03-01 10:02:00');
        $job(183, null);

        $html = $this->get(route('job.report', ['from' => '2099-01-01', 'to' => '2099-12-31']))->assertOk()->getContent();
        preg_match_all('/fs-3 fw-bold[^>]*>([^<]*)</', $html, $m);
        $this->assertSame(['4', '2', '1', '1', '1m 00s', '1m 30s'], array_map('trim', $m[1]), 'total, completed, failed, active, average and longest');
        $this->assertStringContainsString('QA export', $html);
        $this->get(route('job.report', ['from' => '2099-12-31', 'to' => '2099-01-01']))->assertSessionHasErrors('to');
    }

    public function test_iiif_validation_checks_a_record_and_the_dashboard_reports_it(): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'identifier' => 'QA-IIIF-1', 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'QA no images']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-no-images-'.$id]);

        $html = $this->get(route('iiif.validation'))->assertOk()->getContent();
        $form = $this->formFromHtml($html, '/admin/iiif-validation/validate')['fields'];
        $this->post(route('iiif.validation.run'), array_merge($form, ['record' => 'QA-IIIF-1']))->assertRedirect(route('iiif.validation'));

        $rows = DB::table(IiifValidationService::TABLE)->where('object_id', $id)->pluck('status', 'validation_type')->all();
        $this->assertSame(array_keys(IiifValidationService::CHECKS), array_keys(array_intersect_key(IiifValidationService::CHECKS, $rows)), 'every check is stored');
        $this->assertSame('failed', $rows['derivatives_exist']);
        $this->assertSame('failed', $rows['has_canvases']);
        $this->assertSame('warning', $rows['rights_present'], 'recommended checks only warn');

        $page = $this->followingRedirects()->post(route('iiif.validation.run'), ['record' => 'qa-no-images-'.$id])->assertOk()->getContent();
        $this->assertStringContainsString('The record has no digital object.', $page);
        $this->assertStringContainsString('QA no images', $page, 'listed under recent problems');
        $this->assertSame(count(IiifValidationService::CHECKS), DB::table(IiifValidationService::TABLE)->where('object_id', $id)->count(), 'a rerun replaces the results');

        $this->post(route('iiif.validation.run'), ['record' => 'no-such-record-qa'])->assertSessionHasErrors('record');
    }

    /** @return array{0: int, 1: string} */
    private function actor(string $name): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('actor')->insert(['id' => $id, 'parent_id' => 3, 'entity_type_id' => 131, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        $slug = Str::slug($name).'-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    /** @return array{0: int, 1: string} */
    private function record(string $title, string $identifier, bool $museum): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'identifier' => $identifier, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        $slug = Str::slug($title).'-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);
        if ($museum) {
            DB::table('museum_metadata')->insert(['object_id' => $id]);
        }

        return [$id, $slug];
    }

    public function test_an_authority_record_is_linked_to_museum_objects_and_unlinked(): void
    {
        [$actor, $actorSlug] = $this->actor('QA Potter');
        [$bowl, $bowlSlug] = $this->record('QA bowl', 'QA-MUS-1', true);
        $this->record('QA letter', 'QA-ARC-1', false);
        $creation = 111;

        $html = $this->get(route('museum.authority-link', $actorSlug))->assertOk()->getContent();
        $form = $this->formFromHtml($html, '/museum/authority/'.$actorSlug.'/link')['fields'];

        // A record that is not a museum object is refused and nothing is linked.
        $this->post(route('museum.authority-link.store', $actorSlug), array_merge($form, ['identifiers' => 'QA-MUS-1, QA-ARC-1', 'role' => $creation]))
            ->assertSessionHasErrors('identifiers');
        $this->assertSame(0, DB::table('event')->where('actor_id', $actor)->count());

        $this->post(route('museum.authority-link.store', $actorSlug), array_merge($form, ['identifiers' => 'QA-MUS-1', 'role' => $creation]))
            ->assertRedirect(route('museum.authority-link', $actorSlug))->assertSessionHas('success');
        $event = DB::table('event')->where(['actor_id' => $actor, 'object_id' => $bowl, 'type_id' => $creation])->first();
        $this->assertNotNull($event, 'the link is an event');
        $this->post(route('museum.authority-link.store', $actorSlug), array_merge($form, ['identifiers' => 'QA-MUS-1', 'role' => $creation]));
        $this->assertSame(1, DB::table('event')->where('actor_id', $actor)->count(), 'the same link is not made twice');

        $this->get(route('museum.authority-link', $actorSlug))->assertSee('QA bowl')->assertSee('QA-MUS-1');
        $this->get(route('museum.show', $bowlSlug))->assertOk()->assertSee('Linked authority records')->assertSee('QA Potter');

        $this->post(route('museum.authority-link.delete', [$actorSlug, $event->id]))->assertSessionHas('success');
        $this->assertFalse(DB::table('event')->where('id', $event->id)->exists());
        $this->assertFalse(DB::table('object')->where('id', $event->id)->exists());
    }

    public function test_an_authority_record_is_split_into_two(): void
    {
        [$actor] = $this->actor('QA Smith family and QA Smith company');
        [$other] = $this->actor('QA Jones');
        [$letter] = $this->record('QA company letter', 'QA-SPLIT-1', false);
        [$diary] = $this->record('QA family diary', 'QA-SPLIT-2', false);
        $nameId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitOtherName', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('other_name')->insert(['id' => $nameId, 'object_id' => $actor, 'source_culture' => 'en']);
        DB::table('other_name_i18n')->insert(['id' => $nameId, 'culture' => 'en', 'name' => 'QA Smith & Co']);
        $relId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('relation')->insert(['id' => $relId, 'subject_id' => $actor, 'object_id' => $other, 'source_culture' => 'en']);
        $ev = function (int $object) use ($actor) {
            $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
            DB::table('event')->insert(['id' => $id, 'type_id' => 111, 'object_id' => $object, 'actor_id' => $actor, 'source_culture' => 'en']);

            return $id;
        };
        $companyEvent = $ev($letter);
        $familyEvent = $ev($diary);
        $apId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('relation')->insert(['id' => $apId, 'subject_id' => $letter, 'object_id' => $actor, 'type_id' => 161, 'source_culture' => 'en']);

        $html = $this->get(route('actor.split', $actor))->assertOk()->getContent();
        $this->assertStringContainsString('QA Smith &amp; Co', $html);
        $this->assertStringContainsString('QA Jones', $html);
        $this->assertStringContainsString('QA family diary', $html);
        $form = $this->formFromHtml($html, '/actor/authority/split/'.$actor, 'QA', true)['fields'];

        // An item that does not belong to the record is refused.
        $this->post(route('actor.split.store', $actor), array_merge($form, ['authorized_form_of_name' => 'QA Smith company', 'names' => [999999999]]))
            ->assertSessionHasErrors('names');

        $res = $this->post(route('actor.split.store', $actor), array_merge($form, [
            'authorized_form_of_name' => 'QA Smith company', 'dates_of_existence' => '1890-1950', 'notes' => 'Two bodies in one record',
            'names' => [$nameId], 'links' => ['event:'.$companyEvent, 'relation:'.$apId],
        ]));
        $new = (int) DB::table('actor_i18n')->where('authorized_form_of_name', 'QA Smith company')->value('id');
        $this->assertGreaterThan(0, $new);
        $res->assertRedirect(route('actor.show', DB::table('slug')->where('object_id', $new)->value('slug')));

        $this->assertSame($new, (int) DB::table('other_name')->where('id', $nameId)->value('object_id'));
        $this->assertSame($new, (int) DB::table('event')->where('id', $companyEvent)->value('actor_id'));
        $this->assertSame($new, (int) DB::table('relation')->where('id', $apId)->value('object_id'), 'the name access point moved');
        $this->assertSame($actor, (int) DB::table('event')->where('id', $familyEvent)->value('actor_id'), 'unticked links stay');
        $this->assertSame($actor, (int) DB::table('relation')->where('id', $relId)->value('subject_id'));
        $this->assertSame('1890-1950', DB::table('actor_i18n')->where('id', $new)->value('dates_of_existence'));

        $log = DB::table('ahg_actor_merge')->where(['merge_type' => 'split', 'primary_actor_id' => $actor])->first();
        $this->assertSame('completed', $log->status);
        $this->assertSame([$new], json_decode($log->secondary_actor_ids, true));
        $this->assertSame('Two bodies in one record', $log->notes);
    }
}

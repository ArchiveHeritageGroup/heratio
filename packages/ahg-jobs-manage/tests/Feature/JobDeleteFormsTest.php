<?php

/**
 * The jobs list deletes one finished job, or all of them, through its forms;
 * a running job is left alone.
 */

namespace AhgJobsManage\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class JobDeleteFormsTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    private function job(?int $status): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitJob', 'created_at' => now()->addMinute(), 'updated_at' => now()]);
        DB::table('job')->insert(['id' => $id, 'name' => 'Job test '.$id, 'status_id' => $status]);

        return $id;
    }

    public function test_delete_and_clear_inactive_work_from_the_list(): void
    {
        $this->signInAsAdmin();
        [$done, $failed, $running] = [$this->job(184), $this->job(185), $this->job(183)];

        $html = $this->get(route('job.browse'))->assertOk()
            ->assertDontSee(route('job.destroy', $running), false)->getContent();

        $delete = $this->formFromHtml($html, "jobs/delete/{$done}");
        $this->assertSame('POST', $delete['method']);
        $this->post($delete['action'])->assertRedirect(route('job.browse'));
        $this->assertFalse(DB::table('job')->where('id', $done)->exists());
        $this->assertTrue(DB::table('job')->where('id', $failed)->exists());

        $clear = $this->formFromHtml($html, 'jobs/clear-inactive');
        $this->assertSame('POST', $clear['method']);
        $this->post($clear['action'])->assertRedirect(route('job.browse'));
        $this->assertSame([$running], DB::table('job')->whereIn('id', [$done, $failed, $running])->pluck('id')->all());
    }

    public function test_a_guest_may_not_delete(): void
    {
        $done = $this->job(184);
        $this->post(route('job.destroy', $done));
        $this->post(route('job.clear-inactive'));
        $this->assertTrue(DB::table('job')->where('id', $done)->exists());
    }
}

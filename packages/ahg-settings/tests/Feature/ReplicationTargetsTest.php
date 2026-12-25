<?php

/**
 * The Preservation settings page adds, edits, switches off and deletes
 * replication targets in the table the replicate command reads, and never
 * shows a stored credential.
 */

namespace AhgSettings\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class ReplicationTargetsTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    private const TABLE = 'preservation_replication_target';

    private function row(string $name): ?object
    {
        return DB::table(self::TABLE)->where('name', $name)->first();
    }

    /** The rendered form that carries this action (and target). */
    private function form(string $action, ?int $id = null): array
    {
        $html = $this->get(route('settings.preservation'))->assertOk()->getContent();
        preg_match_all('~<form\b.*?</form>~s', $html, $forms);
        foreach ($forms[0] as $form) {
            if (str_contains($form, 'value="'.$action.'"') && ($id === null || str_contains($form, 'name="target_id" value="'.$id.'"'))) {
                return $this->formFromHtml($form, 'settings/preservation', asRendered: true)['fields'];
            }
        }
        $this->fail("no {$action} form on the page");
    }

    public function test_add_edit_toggle_and_delete(): void
    {
        $this->signInAsAdmin();
        $url = route('settings.preservation');

        $this->post($url, ['name' => 'ZQ offsite', 'target_type' => 'sftp', 'host' => 'backup.example.test', 'port' => '2222', 'path' => '/srv/zq-backup', 'user' => 'zquser', 'description' => 'ZQ note'] + $this->form('add_target'))
            ->assertSessionHasNoErrors()->assertRedirect($url);
        $row = $this->row('ZQ offsite');
        $this->assertSame(['sftp', 'ZQ note', 1], [$row->target_type, $row->description, (int) $row->is_active]);
        $this->assertEquals(['host' => 'backup.example.test', 'port' => 2222, 'path' => '/srv/zq-backup', 'user' => 'zquser'], json_decode($row->connection_config, true));

        // A credential put there another way is never shown, and an edit keeps it.
        DB::table(self::TABLE)->where('id', $row->id)->update(['connection_config' => json_encode(json_decode($row->connection_config, true) + ['password' => 'zq-secret-pw'])]);
        $this->get($url)->assertOk()->assertSee('/srv/zq-backup')->assertDontSee('zq-secret-pw');
        $edit = $this->form('update_target', (int) $row->id);
        $this->assertSame(['ZQ offsite', 'sftp', 'backup.example.test', '2222', 'zquser'], [$edit['name'], $edit['target_type'], $edit['host'], $edit['port'], $edit['user']]);
        $this->post($url, ['path' => '/srv/zq-moved', 'user' => ''] + $edit)->assertSessionHasNoErrors();
        $config = json_decode($this->row('ZQ offsite')->connection_config, true);
        $this->assertSame(['/srv/zq-moved', 'zq-secret-pw', false], [$config['path'], $config['password'], isset($config['user'])]);

        // Another type starts from its own fields only.
        $this->post($url, ['target_type' => 's3', 'bucket' => 'zq-bucket', 'region' => 'eu-west-1'] + $edit)->assertSessionHasNoErrors();
        $this->assertEquals(['bucket' => 'zq-bucket', 'region' => 'eu-west-1'], json_decode($this->row('ZQ offsite')->connection_config, true));

        // Switched off: the replicate command leaves it out.
        $this->post($url, $this->form('toggle_target', (int) $row->id))->assertSessionHasNoErrors();
        $this->assertSame(0, (int) $this->row('ZQ offsite')->is_active);
        $this->artisan('ahg:preservation-replicate', ['--target' => 'ZQ offsite', '--dry-run' => true])->expectsOutputToContain('no enabled replication targets')->assertSuccessful();
        $this->post($url, $this->form('toggle_target', (int) $row->id));
        $this->assertSame(1, (int) $this->row('ZQ offsite')->is_active);

        DB::table('preservation_replication_log')->insert(['target_id' => $row->id, 'operation' => 'sync', 'status' => 'failed', 'started_at' => now()]);
        $this->post($url, $this->form('delete_target', (int) $row->id))->assertSessionHasNoErrors();
        $this->assertNull($this->row('ZQ offsite'));
        $this->assertFalse(DB::table('preservation_replication_log')->where('target_id', $row->id)->exists());
    }

    public function test_bad_input_and_other_users_are_refused(): void
    {
        $url = route('settings.preservation');
        $ok = ['action_type' => 'add_target', 'name' => 'ZQ refused', 'target_type' => 'sftp', 'host' => 'backup.example.test', 'path' => '/srv/x'];
        $this->post($url, $ok);
        $this->assertNull($this->row('ZQ refused'), 'a guest is refused');

        $this->signInAsAdmin();
        foreach ([['target_type' => 'nope'], ['host' => 'user:pw@host'], ['host' => ''], ['path' => '--delete'], ['port' => '70000'], ['name' => '']] as $bad) {
            $this->post($url, $bad + $ok)->assertSessionHasErrors(array_key_first($bad));
        }
        $this->post($url, ['action_type' => 'delete_target', 'target_id' => 999999999])->assertSessionHasErrors('target_id');
        $this->assertNull($this->row('ZQ refused'));

        // After a refusal the form keeps what was typed.
        $this->from($url)->post($url, ['port' => '70000'] + $ok);
        $this->get($url)->assertOk()->assertSee('value="ZQ refused"', false)->assertSee('data-reopen', false);
    }

    public function test_the_dam_tools_page_links_the_merge_tool_and_its_settings_form(): void
    {
        // The merge settings themselves are covered by DamToolsMergeSettingsTest.
        $this->signInAsAdmin();
        $this->get(route('settings.dam-tools'))->assertOk()->assertSee('name="tiff_pdf_dpi"', false)->assertSee(route('preservation.tiffpdfmerge.index'), false);
    }
}

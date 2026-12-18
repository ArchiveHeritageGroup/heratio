<?php

/**
 * The DACS and RAD edit forms list publication, archivist and other notes
 * under the right note types. They used 220 (an event type) for publication
 * notes and 174 (language notes) for archivist notes, so real publication and
 * archivist notes showed as general notes and language notes as archivist.
 */

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StandardFormNotesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dacs_and_rad_forms_list_each_note_type_in_its_own_place(): void
    {
        $admin = DB::table('acl_user_group')->where('group_id', 100)->value('user_id');
        $this->actingAs(\AhgCore\Models\User::query()->findOrFail($admin));

        $io = (new \App\Services\Import\DescriptionImporter('en', 'import-as-new'))->importRow(['title' => 'Notes form test', 'identifier' => 'NFT-'.bin2hex(random_bytes(3))]);
        $slug = DB::table('slug')->where('object_id', $io)->value('slug');
        $this->assertNotNull($slug);
        DB::table('note')->where('object_id', $io)->delete();
        foreach ([TermId::NOTE_PUBLICATION => 'PUBNOTE', TermId::NOTE_ARCHIVIST => 'ARCHNOTE', TermId::NOTE_LANGUAGE => 'LANGNOTE', TermId::NOTE_GENERAL => 'GENNOTE'] as $type => $text) {
            $id = DB::table('object')->insertGetId(['class_name' => 'QubitNote', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
            DB::table('note')->insert(['id' => $id, 'object_id' => $io, 'type_id' => $type, 'source_culture' => 'en']);
            DB::table('note_i18n')->insert(['id' => $id, 'culture' => 'en', 'content' => $text]);
        }

        foreach (['ahgdacsmanage.edit' => 'Archivist notes', 'ahgradmanage.edit' => 'Archivist&#039;s notes'] as $route => $archivistHeading) {
            $html = $this->get(route($route, $slug))->assertOk()->getContent();
            $section = substr($html, strpos($html, '>'.__('Publication notes').'<'));
            [$pub, $rest] = explode($archivistHeading, $section, 2);
            [$arch, $general] = explode('>'.__('General notes').'<', $rest, 2);
            $general = substr($general, 0, strpos($general, '</div>'));

            $this->assertStringContainsString('PUBNOTE', $pub, $route);
            $this->assertStringContainsString('ARCHNOTE', $arch, $route);
            $this->assertStringNotContainsString('LANGNOTE', $arch, $route.': a language note is not an archivist note');
            $this->assertStringContainsString('GENNOTE', $general, $route);
            $this->assertStringNotContainsString('PUBNOTE', $general, $route);
            $this->assertStringNotContainsString('ARCHNOTE', $general, $route);
        }
    }
}

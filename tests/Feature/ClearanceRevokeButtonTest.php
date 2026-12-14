<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The user clearance page: Save keeps the clearance, Revoke removes it. */
class ClearanceRevokeButtonTest extends TestCase
{
    use DatabaseTransactions;

    private function user(int $group): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'crb-'.$id, 'email' => uniqid('crb-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    public function test_save_keeps_and_revoke_removes_the_clearance(): void
    {
        $admin = $this->user(100);
        $target = $this->user(99);
        $level = (int) DB::table('security_classification')->orderBy('id')->value('id');
        DB::table('user_security_clearance')->insert(['user_id' => $target->id, 'classification_id' => $level, 'granted_by' => $admin->id, 'granted_at' => now()]);
        $has = fn () => DB::table('user_security_clearance')->where('user_id', $target->id)->exists();
        $send = function (string $button) use ($admin, $target) {
            $doc = new \DOMDocument();
            libxml_use_internal_errors(true);
            $doc->loadHTML('<?xml encoding="utf-8"?>'.$this->actingAs($admin)->get(route('acl.user-clearance', $target->id))->assertOk()->getContent());
            $xp = new \DOMXPath($doc);
            $b = $xp->query('//button[normalize-space()="'.$button.'"]')->item(0);
            $this->assertNotNull($b, $button);
            $form = $b->getAttribute('form') !== '' ? $xp->query('//form[@id="'.$b->getAttribute('form').'"]')->item(0) : $xp->query('ancestor::form', $b)->item(0);
            $data = [];
            foreach ($xp->query('.//input|.//textarea', $form) as $i) {
                $data[$i->getAttribute('name')] = $i->nodeName === 'input' ? $i->getAttribute('value') : $i->textContent;
            }
            foreach ($xp->query('.//select', $form) as $s) {
                $data[$s->getAttribute('name')] = $xp->query('.//option[@selected]', $s)->item(0)?->getAttribute('value') ?? '';
            }

            return $this->withoutMiddleware(VerifyCsrfToken::class)->post($form->getAttribute('action'), $data)->assertSessionHasNoErrors()->assertRedirect();
        };
        $send('Save Clearance');
        $this->assertTrue($has());
        $send('Revoke Clearance');
        $this->assertFalse($has());
    }
}

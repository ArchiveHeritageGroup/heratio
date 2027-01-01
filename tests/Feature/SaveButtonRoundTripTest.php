<?php

namespace Tests\Feature;

use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Round trip for the v1.172.33 repair: Save on an edit page must update the
 * record, never delete it. The page is rendered, the fields a browser would
 * send with the Save button are collected from the HTML - including any inside
 * a nested form, which browsers fold into the outer one - and posted back.
 * DigitalObjectSaveKeepsFileTest guards the markup; this checks the behaviour.
 */
class SaveButtonRoundTripTest extends TestCase
{
    use DatabaseTransactions;

    public function test_save_on_the_vendor_page_updates_the_vendor(): void
    {
        $id = (int) DB::table('library_vendor')->insertGetId(['vendor_code' => 'RT-'.uniqid(), 'name' => 'Round Trip Books', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->pressSave(route('library.acquisition-vendor-edit', $id), ['name' => 'Round Trip Books Ltd']);

        $this->assertSame('Round Trip Books Ltd', DB::table('library_vendor')->where('id', $id)->value('name'));
    }

    public function test_save_on_the_classification_rule_page_updates_the_rule(): void
    {
        $admin = $this->admin();
        DB::table('ahg_dropdown')->updateOrInsert(['taxonomy' => 'rm_classification_rule_type', 'code' => 'tag'], ['label' => 'Tag', 'is_active' => 1]);
        $node = (int) DB::table('rm_fileplan_node')->insertGetId(['code' => 'RT-'.uniqid(), 'title' => 'Round trip', 'status' => 'active', 'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now()]);
        $id = (int) DB::table('rm_classification_rule')->insertGetId(['name' => 'Invoices', 'rule_type' => 'tag', 'match_pattern' => 'invoice', 'fileplan_node_id' => $node, 'created_by' => $admin->id, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->pressSave(route('records.classification.edit', $id), ['name' => 'Invoices and receipts'], $admin);

        $this->assertSame('Invoices and receipts', DB::table('rm_classification_rule')->where('id', $id)->value('name'));
    }

    /** Render the page, change $changes, and submit what the browser would send for the Save button. */
    private function pressSave(string $url, array $changes, ?User $user = null): void
    {
        $user ??= $this->admin();
        $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

        $doc = new \DOMDocument;
        @$doc->loadHTML('<?xml encoding="utf-8"?>'.self::asBrowserReadsForms($html));
        $xp = new \DOMXPath($doc);
        $button = null;
        foreach ($xp->query('//button[not(@type) or @type="submit"]') as $b) {
            if (trim($b->textContent) === __('Save')) {
                $button = $b;
                break;
            }
        }
        $this->assertNotNull($button, 'no Save button on '.$url);
        $form = $button->getAttribute('form') !== ''
            ? $doc->getElementById($button->getAttribute('form'))
            : $xp->query('ancestor::form[1]', $button)->item(0);
        $this->assertNotNull($form);
        $formId = $form->getAttribute('id');

        $fields = [];
        $owned = $xp->query('.//input|.//select|.//textarea', $form);
        $extra = $formId !== '' ? $xp->query('//*[@form="'.$formId.'"][self::input or self::select or self::textarea]') : [];
        foreach ([$owned, $extra] as $set) {
            foreach ($set as $el) {
                $name = $el->getAttribute('name');
                $owner = $el->getAttribute('form');
                if ($name === '' || $el->hasAttribute('disabled') || ($owner !== '' && $owner !== $formId)) {
                    continue;
                }
                $type = strtolower($el->getAttribute('type'));
                if (in_array($type, ['checkbox', 'radio'], true) && ! $el->hasAttribute('checked')) {
                    continue;
                }
                if (in_array($type, ['submit', 'button', 'file'], true)) {
                    continue;
                }
                $value = match ($el->nodeName) {
                    'textarea' => $el->textContent,
                    'select' => ($o = $xp->query('.//option[@selected]', $el)->item(0) ?? $xp->query('.//option', $el)->item(0)) ? $o->getAttribute('value') : '',
                    default => $el->getAttribute('value'),
                };
                $fields[$name] = $value; // a later field of the same name wins, as PHP reads it
            }
        }
        $method = strtoupper($fields['_method'] ?? $form->getAttribute('method') ?: 'GET');
        $this->assertNotSame('DELETE', $method, 'Save on '.$url.' sends DELETE');

        $this->actingAs($user)->call($method === 'GET' ? 'GET' : 'POST', $form->getAttribute('action'), array_merge($fields, $changes))
            ->assertRedirect()->assertSessionHasNoErrors();
    }

    /**
     * The HTML parsing rule for forms: while a form is open, a further <form>
     * tag is ignored (its fields join the open form) and the next </form>
     * closes the open form; a </form> with no form open is ignored. The XML
     * parser does not follow this, so the tags are rewritten first.
     */
    private static function asBrowserReadsForms(string $html): string
    {
        $open = false;

        return (string) preg_replace_callback('#<form\b[^>]*>|</form\s*>#i', function ($m) use (&$open) {
            $closing = str_starts_with($m[0], '</');
            if ($closing) {
                $was = $open;
                $open = false;

                return $was ? $m[0] : '';
            }
            if ($open) {
                return '';
            }
            $open = true;

            return $m[0];
        }, $html);
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'rt-'.$id, 'email' => uniqid('rt-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }
}

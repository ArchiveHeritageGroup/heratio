<?php

/**
 * LoanTickListTest - every field, button and link on the loan screens
 * (docs/qa/tick-lists/03-ahg-loan.md, S1 list, S2 create, S3 dashboard,
 * S5 record, S6 edit, and the search and document endpoints).
 *
 * Bugs this caught (8 Dec 2026):
 * - the list's status filter offered "pending", a status no loan has, and
 *   only four of the fourteen workflow statuses; type and status lists were
 *   hard-coded instead of coming from the Dropdown Manager;
 * - the list ignored ?object_id= (a record's "loans" link listed every loan);
 * - the dashboard's Active and Returned-or-closed figures opened lists that
 *   did not hold the loans counted (all loans; returned only);
 * - the objects on a loan linked to /{id}, a 404, instead of the record;
 * - purpose, insurance type and the currencies could not be cleared on edit;
 * - the repository was saved but never shown on the record.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoanTickListTest extends TestCase
{
    use DatabaseTransactions;

    private ?User $admin = null;

    private string $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->u = 'QA'.strtoupper(substr(uniqid(), -6));
    }

    private function admin(): User
    {
        if ($this->admin) {
            return $this->admin;
        }
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'qa-loan-'.$id, 'email' => uniqid('qa-loan-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return $this->admin = User::findOrFail($id);
    }

    private function as()
    {
        return $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function loan(array $row = []): int
    {
        return (int) DB::table('ahg_loan')->insertGetId($row + ['loan_number' => 'QA-LO-'.uniqid(), 'loan_type' => 'out', 'sector' => 'museum',
            'partner_institution' => $this->u.' Partner', 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
    }

    /** A record with a title and slug. Returns [id, slug]. */
    private function record(string $title): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'QA-ID-'.$id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        $slug = 'qa-loan-rec-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    /** Every field of the create and edit forms, filled. */
    private function fullForm(array $over = []): array
    {
        return $over + [
            'loan_type' => 'out', 'sector' => 'gallery', 'purpose' => 'research',
            'title' => $this->u.' Title', 'description' => $this->u.' Description', 'notes' => $this->u.' Notes',
            'partner_institution' => $this->u.' Institution', 'partner_contact_name' => $this->u.' Contact',
            'partner_contact_email' => strtolower($this->u).'@example.test', 'partner_contact_phone' => '+27 11 555 0101',
            'partner_address' => $this->u.' Street 1', 'request_date' => '2026-11-02', 'start_date' => '2026-12-01',
            'end_date' => '2027-02-01', 'insurance_type' => 'lender', 'insurance_currency' => 'USD', 'insurance_value' => '1234.50',
            'insurance_provider' => $this->u.' Insurer', 'insurance_policy_number' => $this->u.'-POL', 'loan_fee_currency' => 'EUR',
            'loan_fee' => '250.75', 'repository_id' => '',
        ];
    }

    // ---- S1 list -------------------------------------------------------

    public function test_list_filters_apply_clear_and_combine(): void
    {
        $a = $this->loan(['loan_type' => 'out', 'status' => 'on_loan', 'partner_institution' => $this->u.' Alpha', 'end_date' => now()->subDays(5)->toDateString()]);
        $b = $this->loan(['loan_type' => 'in', 'status' => 'on_loan', 'partner_institution' => $this->u.' Beta', 'end_date' => now()->addDays(40)->toDateString()]);
        $c = $this->loan(['loan_type' => 'out', 'status' => 'submitted', 'partner_institution' => $this->u.' Gamma']);
        // The filter form and the results table only: the sidebar lists overdue loans whatever the filter.
        $see = function (array $q) {
            $h = $this->as()->get(route('loan.index', $q + ['per_page' => 200]))->assertOk()->getContent();
            $cut = fn (string $a, string $b) => ($i = strpos($h, $a)) === false ? '' : substr($h, $i, strpos($h, $b, $i) - $i + strlen($b));

            return $cut('<form method="GET"', '</form>').$cut('<tbody>', '</tbody>');
        };

        // search applies; clearing it restores the others
        $html = $see(['search' => $this->u]);
        foreach (['Alpha', 'Beta', 'Gamma'] as $n) {
            $this->assertStringContainsString($this->u.' '.$n, $html);
        }
        $html = $see(['search' => $this->u.' Beta']);
        $this->assertStringContainsString($this->u.' Beta', $html);
        $this->assertStringNotContainsString($this->u.' Alpha', $html);

        // type, status, overdue: each narrows, and they combine with search
        $html = $see(['search' => $this->u, 'type' => 'in']);
        $this->assertStringContainsString('Beta', $html);
        $this->assertStringNotContainsString($this->u.' Alpha', $html);
        $html = $see(['search' => $this->u, 'status' => 'submitted']);
        $this->assertStringContainsString($this->u.' Gamma', $html);
        $this->assertStringNotContainsString($this->u.' Beta', $html);
        $html = $see(['search' => $this->u, 'overdue' => 1]);
        $this->assertStringContainsString($this->u.' Alpha', $html);
        $this->assertStringNotContainsString($this->u.' Beta', $html);
        $html = $see(['search' => $this->u, 'type' => 'out', 'status' => 'on_loan']);
        $this->assertStringContainsString($this->u.' Alpha', $html);
        $this->assertStringNotContainsString($this->u.' Gamma', $html);
        $this->assertStringNotContainsString($this->u.' Beta', $html);

        // the filter form keeps the chosen values and the Clear link drops them
        $html = $see(['search' => $this->u, 'type' => 'in', 'status' => 'on_loan', 'overdue' => 1]);
        $this->assertMatchesRegularExpression('/<option value="in"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="on_loan"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/id="filter-overdue" class="form-check-input"\s+checked/', $html);
        $this->assertStringContainsString('href="'.route('loan.index').'" class="btn btn-sm btn-outline-secondary">', $html);
        $this->assertNotNull($a + $b + $c);
    }

    public function test_list_type_and_status_options_come_from_the_dropdown_manager(): void
    {
        DB::table('ahg_dropdown')->where('taxonomy', 'loan_status')->where('code', 'submitted')->delete();
        DB::table('ahg_dropdown')->insert(['taxonomy' => 'loan_status', 'taxonomy_label' => 'Loan Status', 'code' => 'submitted',
            'label' => $this->u.' Sent in', 'sort_order' => 12, 'is_active' => 1]);
        DB::table('ahg_dropdown')->where('taxonomy', 'loan_type')->where('code', 'in')->delete();
        DB::table('ahg_dropdown')->insert(['taxonomy' => 'loan_type', 'taxonomy_label' => 'Loan Type', 'code' => 'in',
            'label' => $this->u.' Borrowed', 'sort_order' => 20, 'is_active' => 1]);

        $html = $this->as()->get(route('loan.index'))->assertOk()->getContent();
        $this->assertStringContainsString('>'.$this->u.' Sent in</option>', $html);
        $this->assertStringContainsString('>'.$this->u.' Borrowed</option>', $html);
        // every workflow status is offered, and nothing no loan can hold
        foreach (array_keys(\AhgLoan\Services\LoanService::STATUS_TRANSITIONS) as $code) {
            $this->assertStringContainsString('<option value="'.$code.'"', $html, $code);
        }
        $this->assertStringNotContainsString('<option value="pending"', $html);
        $this->assertStringNotContainsString('<option value="pending_approval"', $html);
        $this->assertStringNotContainsString('<option value="incoming"', $html);

        // create and edit forms use the same type list
        $this->as()->get(route('loan.create'))->assertOk()->assertSee($this->u.' Borrowed');
        $this->as()->get(route('loan.edit', $this->loan()))->assertOk()->assertSee($this->u.' Borrowed');
        // a type the code has no behaviour for is refused
        $this->as()->post(route('loan.store'), $this->fullForm(['loan_type' => 'exhibition']))->assertSessionHasErrors('loan_type');
    }

    public function test_list_object_and_sector_filters_and_their_hidden_fields(): void
    {
        [$rid] = $this->record($this->u.' Loaned record');
        $with = $this->loan(['partner_institution' => $this->u.' With object', 'sector' => 'gallery']);
        $this->loan(['partner_institution' => $this->u.' Without object', 'sector' => 'museum']);
        DB::table('ahg_loan_object')->insert(['loan_id' => $with, 'information_object_id' => $rid, 'object_title' => 'x', 'created_at' => now(), 'updated_at' => now()]);

        $html = $this->as()->get(route('loan.index', ['object_id' => $rid, 'search' => $this->u]))->assertOk()->getContent();
        $this->assertStringContainsString($this->u.' With object', $html);
        $this->assertStringNotContainsString($this->u.' Without object', $html);
        $this->assertStringContainsString('<input type="hidden" name="object_id" value="'.$rid.'">', $html);
        $this->assertStringContainsString(e(route('loan.create', ['type' => 'out', 'object_id' => $rid])), $html);

        $html = $this->as()->get(route('loan.index', ['sector' => 'gallery', 'search' => $this->u]))->assertOk()->getContent();
        $this->assertStringContainsString($this->u.' With object', $html);
        $this->assertStringNotContainsString($this->u.' Without object', $html);
        $this->assertStringContainsString('<input type="hidden" name="sector" value="gallery">', $html);
    }

    public function test_list_buttons_rows_and_pagination(): void
    {
        $ids = [$this->loan(['partner_institution' => $this->u.' Row one']), $this->loan(['partner_institution' => $this->u.' Row two'])];
        $html = $this->as()->get(route('loan.index', ['search' => $this->u]))->assertOk()->getContent();
        foreach ($ids as $id) {
            $this->assertStringContainsString('href="'.route('loan.show', $id).'"', $html);
            $this->assertStringContainsString('href="'.route('loan.edit', $id).'"', $html);
            $this->as()->get(route('loan.show', $id))->assertOk()->assertSee(DB::table('ahg_loan')->where('id', $id)->value('loan_number'));
        }
        $this->assertStringContainsString(route('loan.create', ['type' => 'out']), $html);
        $this->assertStringContainsString(route('loan.create', ['type' => 'in']), $html);
        $this->assertStringContainsString('href="'.route('exhibition.index').'"', $html);
        $this->as()->get(route('exhibition.index'))->assertOk();

        // New Loan Out / In open an empty form with the type chosen
        $out = $this->as()->get(route('loan.create', ['type' => 'out']))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option value="out"\s+selected/', $out);
        $in = $this->as()->get(route('loan.create', ['type' => 'in']))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option value="in"\s+selected/', $in);
        $this->assertStringContainsString('name="title" id="title"', $in);

        // pagination keeps the filters
        $page = $this->as()->get(route('loan.index', ['search' => $this->u, 'per_page' => 1]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/href="[^"]*search='.$this->u.'[^"]*page=2/', html_entity_decode($page));
        $p2 = $this->as()->get(route('loan.index', ['search' => $this->u, 'per_page' => 1, 'page' => 2]))->assertOk()->getContent();
        $this->assertSame(1, substr_count($p2, $this->u.' Row'));
    }

    // ---- S2 create / S5 record -----------------------------------------

    public function test_create_saves_every_field_and_the_record_shows_it(): void
    {
        $repo = (int) DB::table('repository')->value('id');
        $form = $this->fullForm(['repository_id' => $repo ?: '']);
        $res = $this->as()->post(route('loan.store'), $form)->assertSessionHasNoErrors();
        $loan = DB::table('ahg_loan')->where('partner_institution', $this->u.' Institution')->first();
        $this->assertNotNull($loan);
        $res->assertRedirect(route('loan.show', $loan->id));

        foreach (['loan_type', 'sector', 'purpose', 'title', 'description', 'notes', 'partner_contact_name', 'partner_contact_email',
            'partner_contact_phone', 'partner_address', 'start_date', 'end_date', 'insurance_type', 'insurance_currency',
            'insurance_provider', 'insurance_policy_number', 'loan_fee_currency'] as $f) {
            $this->assertSame((string) $form[$f], (string) $loan->{$f}, $f);
        }
        $this->assertSame('2026-11-02', substr((string) $loan->request_date, 0, 10));
        $this->assertSame('1234.50', (string) $loan->insurance_value);
        $this->assertSame('250.75', (string) $loan->loan_fee);
        $this->assertSame($repo ?: null, $loan->repository_id === null ? null : (int) $loan->repository_id);
        $this->assertSame('draft', $loan->status);

        // The record shows every value, and the success message once.
        $html = $this->as()->get(route('loan.show', $loan->id))->assertOk()->getContent();
        foreach (['title', 'description', 'notes', 'partner_institution', 'partner_contact_name', 'partner_contact_email',
            'partner_contact_phone', 'partner_address', 'insurance_provider', 'insurance_policy_number'] as $f) {
            $this->assertStringContainsString(e($form[$f]), $html, $f);
        }
        foreach (['Gallery', 'Research', 'Lender', 'USD 1,234.50', 'EUR 250.75', '2026-11-02', '2026-12-01', '2027-02-01', 'Draft'] as $text) {
            $this->assertStringContainsString($text, $html, $text);
        }
        if ($repo) {
            $this->assertStringContainsString('(#'.$repo.')', $html);
        }
    }

    public function test_create_shows_the_success_message_once(): void
    {
        $html = $this->as()->followingRedirects()->post(route('loan.store'), $this->fullForm())->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, e(__('Loan created successfully.'))), 'shown once');
        $id = (int) DB::table('ahg_loan')->where('partner_institution', $this->u.' Institution')->value('id');
        // and not again on the next visit
        $this->assertStringNotContainsString(e(__('Loan created successfully.')), $this->as()->get(route('loan.show', $id))->getContent());
    }

    public function test_create_from_a_record_links_it_and_returns_to_the_record(): void
    {
        [$rid, $slug] = $this->record($this->u.' From record');
        $this->as()->get(route('loan.create', ['object_id' => $rid]))->assertOk()
            ->assertSee('<input type="hidden" name="object_id" value="'.$rid.'">', false)->assertSee($this->u.' From record');
        $this->as()->post(route('loan.store'), $this->fullForm(['object_id' => $rid]))->assertRedirect('/'.$slug);
        $loanId = (int) DB::table('ahg_loan')->where('partner_institution', $this->u.' Institution')->value('id');
        $this->assertSame($rid, (int) DB::table('ahg_loan_object')->where('loan_id', $loanId)->value('information_object_id'));
    }

    public function test_create_with_optional_selects_left_empty_saves_them_empty(): void
    {
        $this->as()->post(route('loan.store'), $this->fullForm(['purpose' => '', 'insurance_type' => '', 'insurance_currency' => '', 'loan_fee_currency' => '']))
            ->assertSessionHasNoErrors();
        $loan = DB::table('ahg_loan')->where('partner_institution', $this->u.' Institution')->first();
        $this->assertNull($loan->purpose);
        $this->assertNull($loan->insurance_type);
        $this->assertNull($loan->insurance_currency);
        $this->assertNull($loan->loan_fee_currency);
    }

    public function test_create_form_controls_and_cancel(): void
    {
        $html = $this->as()->get(route('loan.create'))->assertOk()->getContent();
        foreach (['general', 'partner', 'dates', 'insurance'] as $sec) {
            $this->assertStringContainsString('data-bs-target="#'.$sec.'-collapse"', $html, $sec);
            $this->assertStringContainsString('id="'.$sec.'-collapse"', $html, $sec);
        }
        $this->assertStringContainsString('action="'.route('loan.store').'"', $html);
        $this->assertStringContainsString('href="'.route('loan.index').'"', $html);
        // option sources: sector, purpose, insurance type and currency from the Dropdown Manager
        foreach (['loan_sector', 'loan_purpose', 'loan_agreement_insurance_type', 'loan_currency'] as $tax) {
            foreach (\AhgCore\Support\DropdownOptions::resolve($tax, []) as $code => $label) {
                $this->assertStringContainsString('<option value="'.e($code).'"', $html, $tax.':'.$code);
            }
        }
        $this->assertNotEmpty(\AhgCore\Support\DropdownOptions::resolve('loan_sector', []));
        // Cancel saves nothing: no loan is written by opening and leaving the form
        $before = DB::table('ahg_loan')->count();
        $this->as()->get(route('loan.index'))->assertOk();
        $this->assertSame($before, DB::table('ahg_loan')->count());
    }

    // ---- S6 edit ---------------------------------------------------------

    public function test_edit_reloads_each_value_and_saves_a_change(): void
    {
        $this->as()->post(route('loan.store'), $this->fullForm())->assertSessionHasNoErrors();
        $id = (int) DB::table('ahg_loan')->where('partner_institution', $this->u.' Institution')->value('id');

        $html = $this->as()->get(route('loan.edit', $id))->assertOk()->getContent();
        foreach (['title', 'partner_institution', 'partner_contact_name', 'partner_contact_email', 'partner_contact_phone',
            'insurance_provider', 'insurance_policy_number', 'request_date', 'start_date', 'end_date'] as $f) {
            $this->assertStringContainsString(e($this->fullForm()[$f]), $html, $f);
        }
        foreach (['description', 'notes', 'partner_address'] as $f) {
            $this->assertStringContainsString(e($this->fullForm()[$f]).'</textarea>', $html, $f);
        }
        foreach (['out', 'gallery', 'research', 'lender', 'USD', 'EUR'] as $code) {
            $this->assertMatchesRegularExpression('/<option value="'.$code.'"\s+selected/', $html, $code);
        }
        $this->assertStringContainsString('1234.5', $html);
        $this->assertStringContainsString('250.75', $html);
        $this->assertStringContainsString('action="'.route('loan.update', $id).'"', $html);
        $this->assertStringContainsString('href="'.route('loan.show', $id).'"', $html);

        $changed = $this->fullForm([
            'loan_type' => 'in', 'sector' => 'library', 'purpose' => 'conservation', 'title' => $this->u.' T2',
            'description' => $this->u.' D2', 'notes' => $this->u.' N2', 'partner_institution' => $this->u.' I2',
            'partner_contact_name' => $this->u.' C2', 'partner_contact_email' => 'c2-'.strtolower($this->u).'@example.test',
            'partner_contact_phone' => '+27 21 000 0002', 'partner_address' => $this->u.' A2', 'request_date' => '2026-10-10',
            'start_date' => '2027-01-05', 'end_date' => '2027-03-05', 'insurance_type' => 'shared', 'insurance_currency' => 'GBP',
            'insurance_value' => '99.99', 'insurance_provider' => $this->u.' P2', 'insurance_policy_number' => $this->u.'-P2',
            'loan_fee_currency' => 'ZAR', 'loan_fee' => '12.00', 'repository_id' => '7',
        ]);
        $this->as()->followingRedirects()->post(route('loan.update', $id), $changed)->assertOk()->assertSeeText(__('Loan updated successfully.'));
        $loan = DB::table('ahg_loan')->where('id', $id)->first();
        foreach (['loan_type', 'sector', 'purpose', 'title', 'description', 'notes', 'partner_institution', 'partner_contact_name',
            'partner_contact_email', 'partner_contact_phone', 'partner_address', 'start_date', 'end_date', 'insurance_type',
            'insurance_currency', 'insurance_provider', 'insurance_policy_number', 'loan_fee_currency'] as $f) {
            $this->assertSame((string) $changed[$f], (string) $loan->{$f}, $f);
        }
        $this->assertSame('2026-10-10', substr((string) $loan->request_date, 0, 10));
        $this->assertSame('99.99', (string) $loan->insurance_value);
        $this->assertSame('12.00', (string) $loan->loan_fee);
        $this->assertSame(7, (int) $loan->repository_id);
        $this->as()->get(route('loan.show', $id))->assertOk()->assertSee('(#7)')->assertSee('Incoming')->assertSee('GBP 99.99');
    }

    public function test_editing_one_field_keeps_the_others(): void
    {
        $this->as()->post(route('loan.store'), $this->fullForm(['repository_id' => '5']))->assertSessionHasNoErrors();
        $id = (int) DB::table('ahg_loan')->where('partner_institution', $this->u.' Institution')->value('id');
        $before = (array) DB::table('ahg_loan')->where('id', $id)->first();

        // The edit form posts every field back as it was loaded; only the title changes.
        $this->as()->post(route('loan.update', $id), $this->fullForm(['repository_id' => '5', 'title' => $this->u.' Only this']))->assertSessionHasNoErrors();
        $after = (array) DB::table('ahg_loan')->where('id', $id)->first();
        $this->assertSame($this->u.' Only this', $after['title']);
        foreach ($before as $k => $v) {
            if (in_array($k, ['title', 'updated_at', 'updated_by'], true)) {
                continue;
            }
            $this->assertSame((string) $v, (string) $after[$k], $k);
        }
    }

    public function test_clearing_optional_fields_saves_them_empty(): void
    {
        $this->as()->post(route('loan.store'), $this->fullForm(['repository_id' => '5']))->assertSessionHasNoErrors();
        $id = (int) DB::table('ahg_loan')->where('partner_institution', $this->u.' Institution')->value('id');
        $optional = ['purpose', 'title', 'description', 'notes', 'partner_contact_name', 'partner_contact_email', 'partner_contact_phone',
            'partner_address', 'request_date', 'start_date', 'end_date', 'insurance_type', 'insurance_currency', 'insurance_value',
            'insurance_provider', 'insurance_policy_number', 'loan_fee_currency', 'loan_fee', 'repository_id'];

        // the edit form offers an empty choice on every optional select
        $html = $this->as()->get(route('loan.edit', $id))->getContent();
        foreach (['purpose', 'insurance_type', 'insurance_currency', 'loan_fee_currency'] as $sel) {
            $this->assertMatchesRegularExpression('/<select name="'.$sel.'"[^>]*>\s*<option value="">/', $html, $sel);
        }

        $this->as()->post(route('loan.update', $id), $this->fullForm(array_fill_keys($optional, '')))->assertSessionHasNoErrors();
        $loan = DB::table('ahg_loan')->where('id', $id)->first();
        foreach ($optional as $f) {
            $this->assertNull($loan->{$f}, $f);
        }
    }

    // ---- S3 dashboard ----------------------------------------------------

    public function test_dashboard_figures_open_lists_of_the_same_loans(): void
    {
        $sector = 'qa'.strtolower(substr($this->u, -5));
        $mk = fn (string $status, ?string $end = null) => $this->loan(['sector' => $sector, 'status' => $status, 'end_date' => $end, 'partner_institution' => $this->u.' '.$status]);
        $mk('on_loan', now()->subDays(2)->toDateString());
        $mk('return_requested', now()->subDays(1)->toDateString());
        $mk('dispatched');
        $mk('returned');
        $mk('closed');
        $mk('submitted');

        $dash = $this->as()->get(route('loan.dashboard', ['sector' => $sector]))->assertOk()->getContent();
        $figure = function (string $k) use ($dash) {
            preg_match('/data-count="'.$k.'">(\d+)</', $dash, $m);

            return (int) ($m[1] ?? -1);
        };
        $rows = fn (array $q) => substr_count($this->as()->get(route('loan.index', $q + ['sector' => $sector, 'per_page' => 100]))->getContent(), 'class="fw-bold text-decoration-none"');

        $links = ['active' => ['group' => 'active'], 'overdue' => ['overdue' => 1], 'completed' => ['group' => 'completed'], 'pending' => ['group' => 'arranging']];
        foreach ($links as $k => $q) {
            $this->assertStringContainsString(e(route('loan.index', ['sector' => $sector] + $q)), $dash, $k);
            $this->assertSame($figure($k), (int) $rows($q), $k.' figure and the list it opens');
        }
        $this->assertSame(3, $figure('active'));
        $this->assertSame(2, $figure('overdue'));
        $this->assertSame(2, $figure('completed'));
        $this->assertSame(1, $figure('pending'));
        $this->assertStringContainsString('href="'.e(route('loan.index', ['sector' => $sector])).'" class="btn atom-btn-white"', $dash);
    }

    // ---- S5 record -------------------------------------------------------

    public function test_record_object_add_search_link_and_remove(): void
    {
        [$rid, $slug] = $this->record($this->u.' Lent work');
        $id = $this->loan();

        // the search the picker calls finds the record by title and identifier
        $this->as()->getJson(route('loan.search-objects', ['q' => $this->u.' Lent']))->assertOk()->assertJsonPath('results.0.id', $rid);
        $this->as()->getJson(route('loan.search-objects', ['q' => 'QA-ID-'.$rid]))->assertOk()->assertJsonPath('results.0.title', $this->u.' Lent work');
        $this->as()->getJson(route('loan.search-objects', ['q' => 'x']))->assertOk()->assertExactJson(['results' => []]);

        $this->as()->followingRedirects()->post(route('loan.add-object', $id), ['object_id' => $rid, 'insurance_value' => '500', 'special_requirements' => $this->u.' 18C'])
            ->assertOk()->assertSeeText(__('Object added to loan.'));
        $row = DB::table('ahg_loan_object')->where('loan_id', $id)->first();
        $this->assertSame($rid, (int) $row->information_object_id);
        $this->assertSame('500.00', (string) $row->insurance_value);
        $this->assertSame($this->u.' 18C', $row->special_requirements);

        $html = $this->as()->get(route('loan.show', $id))->assertOk()->getContent();
        $this->assertStringContainsString('href="'.url('/'.$slug).'"', $html, 'object links to the record by slug');
        $this->assertStringNotContainsString('href="'.url('/'.$rid).'"', $html);
        $this->assertStringContainsString('500.00', $html);
        $this->assertStringContainsString($this->u.' 18C', $html);
        $this->assertStringContainsString('Loan Objects (1)', $html);
        $this->assertStringContainsString("confirm('Remove this object from the loan?')", $html);

        // the record id is required
        $this->as()->post(route('loan.add-object', $id), ['object_id' => ''])->assertSessionHasErrors('object_id');

        $this->as()->followingRedirects()->post(route('loan.remove-object', [$id, $row->id]))->assertOk()->assertSeeText(__('Object removed from loan.'));
        $this->assertFalse(DB::table('ahg_loan_object')->where('id', $row->id)->exists());
    }

    public function test_record_document_upload_and_download(): void
    {
        $dir = sys_get_temp_dir().'/qa-loan-docs-'.uniqid();
        config(['heratio.loan_documents_path' => $dir]);
        $id = $this->loan();
        $html = $this->as()->get(route('loan.show', $id))->getContent();
        foreach (\AhgCore\Support\DropdownOptions::resolve('loan_document_type', []) as $code => $label) {
            $this->assertStringContainsString('<option value="'.e($code).'"', $html);
        }

        $this->as()->followingRedirects()->post(route('loan.upload-document', $id), [
            'document' => UploadedFile::fake()->createWithContent('qa-agreement.pdf', '%PDF-1.4 qa'), 'document_type' => 'agreement',
        ])->assertOk()->assertSeeText(__('Document uploaded successfully.'))->assertSee('qa-agreement.pdf');
        $doc = DB::table('ahg_loan_document')->where('loan_id', $id)->first();
        $this->assertSame('agreement', $doc->document_type);
        $res = $this->as()->get(route('loan.document', [$id, $doc->id]))->assertOk()->assertDownload('qa-agreement.pdf');
        $this->assertSame('%PDF-1.4 qa', $res->streamedContent());

        $this->as()->post(route('loan.upload-document', $id), ['document_type' => 'agreement'])->assertSessionHasErrors('document');
        @unlink($dir.'/'.$doc->file_path);
        @rmdir(dirname($dir.'/'.$doc->file_path));
        @rmdir($dir);
    }

    public function test_record_status_change_with_comment_and_menu(): void
    {
        $id = $this->loan(['status' => 'on_loan']);
        $html = $this->as()->get(route('loan.show', $id))->assertOk()->getContent();
        $this->assertStringContainsString('data-bs-toggle="dropdown"', $html);
        $this->assertStringContainsString("value='return_requested';", $html);
        $this->assertStringContainsString("value='cancelled';", $html);
        $this->assertStringContainsString('id="transitionModal"', $html);
        $this->assertStringContainsString('<input type="hidden" name="new_status" id="transition-new-status">', $html);
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'class="btn-close" data-bs-dismiss="modal"'), 'each dialog closes');
        $this->assertSame(3, substr_count($html, 'data-bs-dismiss="modal">'.__('Cancel').'</button>'), 'each dialog cancels');

        $this->as()->followingRedirects()->post(route('loan.transition', $id), ['new_status' => 'return_requested', 'comment' => $this->u.' please send back'])
            ->assertOk()->assertSeeText('Loan status updated to: return requested')->assertSee($this->u.' please send back');
        $this->assertSame('return_requested', DB::table('ahg_loan')->where('id', $id)->value('status'));
        $this->assertSame($this->u.' please send back', DB::table('ahg_loan_status_history')->where('loan_id', $id)->where('to_status', 'return_requested')->value('comment'));

        // a status the workflow does not allow from here is refused
        $this->as()->post(route('loan.transition', $id), ['new_status' => 'draft'])->assertSessionHas('error');
        $this->assertSame('return_requested', DB::table('ahg_loan')->where('id', $id)->value('status'));

        // Cancelled from the menu
        $this->as()->post(route('loan.transition', $id), ['new_status' => 'cancelled'])->assertSessionHas('success');
        $this->assertSame('cancelled', DB::table('ahg_loan')->where('id', $id)->value('status'));
    }

    public function test_record_extend_and_return(): void
    {
        $id = $this->loan(['status' => 'on_loan', 'end_date' => now()->addDays(3)->toDateString()]);
        $html = $this->as()->get(route('loan.show', $id))->getContent();
        $this->assertStringContainsString('data-bs-target="#extendModal"', $html);
        $this->assertStringContainsString('data-bs-target="#returnModal"', $html);

        $newEnd = now()->addMonths(2)->toDateString();
        $this->as()->followingRedirects()->post(route('loan.extend', $id), ['new_end_date' => $newEnd, 'reason' => $this->u.' extra weeks'])
            ->assertOk()->assertSeeText(__('Loan extended successfully.'))->assertSee($this->u.' extra weeks')->assertSee('Extensions (1)');
        $this->assertSame($newEnd, (string) DB::table('ahg_loan')->where('id', $id)->value('end_date'));
        $this->as()->post(route('loan.extend', $id), ['new_end_date' => $newEnd])->assertSessionHasErrors('reason');

        $this->as()->followingRedirects()->post(route('loan.return', $id), ['return_date' => '2026-12-08', 'notes' => $this->u.' arrived safely'])
            ->assertOk()->assertSeeText('Loan return recorded')->assertSee($this->u.' arrived safely')->assertSee('2026-12-08');
        $loan = DB::table('ahg_loan')->where('id', $id)->first();
        $this->assertSame('returned', $loan->status);
        $this->assertSame('2026-12-08', (string) $loan->return_date);
    }

    public function test_record_delete_edit_mail_and_view_switch(): void
    {
        $id = $this->loan(['partner_contact_email' => 'registrar@example.test']);
        $html = $this->as()->get(route('loan.show', $id))->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('loan.edit', $id).'"', $html);
        $this->assertStringContainsString('href="mailto:registrar@example.test"', $html);
        $this->assertStringContainsString("confirm('Are you sure you want to delete this loan?')", $html);
        $this->assertStringContainsString('action="'.route('loan.delete', $id).'"', $html);
        $this->assertStringContainsString('href="'.route('loan.index').'"', $html, 'breadcrumb back to the list');

        // Museum / RiC view switch sets the record's view
        $this->as()->post('/ric-api/view-mode', ['mode' => 'ric', 'entity_type' => 'loan', 'object_id' => $id])->assertRedirect();
        $this->assertSame('ric', \AhgRic\Services\RicViewModeService::mode('loan', $id));
        $this->as()->post('/ric-api/view-mode', ['mode' => 'heratio', 'entity_type' => 'loan', 'object_id' => $id])->assertRedirect();
        $this->assertSame('heratio', \AhgRic\Services\RicViewModeService::mode('loan', $id));

        $this->as()->followingRedirects()->post(route('loan.delete', $id))->assertOk()->assertSeeText(__('Loan deleted successfully.'));
        $this->assertFalse(DB::table('ahg_loan')->where('id', $id)->exists());
    }
}

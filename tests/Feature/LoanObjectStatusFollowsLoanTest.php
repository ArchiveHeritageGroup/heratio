<?php

namespace Tests\Feature;

use AhgLoan\Services\LoanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Objects on a loan stayed "pending" while the loan went out; they now follow the loan. */
class LoanObjectStatusFollowsLoanTest extends TestCase
{
    use DatabaseTransactions;

    public function test_object_status_follows_the_loan(): void
    {
        $s = app(LoanService::class);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'LOS-'.$id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        $loan = $s->create(['loan_type' => 'out', 'sector' => 'gallery', 'partner_institution' => 'ZZ partner'], 1);
        $s->addObject($loan, $id, []);
        $obj = fn () => DB::table('ahg_loan_object')->where('loan_id', $loan)->value('status');
        $this->assertSame('pending', $obj());
        foreach (['submitted', 'under_review', 'approved', 'preparing', 'dispatched'] as $st) {
            $s->transition($loan, $st, 1);
        }
        $this->assertSame('in_transit', $obj());
        $s->transition($loan, 'in_transit', 1);
        $s->transition($loan, 'received', 1);
        $s->transition($loan, 'on_loan', 1);
        $this->assertSame('on_loan', $obj());
        $this->assertTrue($s->recordReturn($loan, now()->toDateString(), null, 1));
        $this->assertSame('returned', $obj());
    }
}

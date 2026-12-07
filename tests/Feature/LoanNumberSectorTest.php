<?php

namespace Tests\Feature;

use AhgLoan\Services\LoanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Loan numbers carry the sector: gallery loans were numbered MUS- like museum ones. */
class LoanNumberSectorTest extends TestCase
{
    use DatabaseTransactions;

    public function test_loan_numbers_use_the_sector_prefix(): void
    {
        $s = app(LoanService::class);
        $this->assertStringStartsWith('GAL-LO-', $s->generateLoanNumber('out', 'gallery'));
        $this->assertStringStartsWith('GAL-LI-', $s->generateLoanNumber('in', 'gallery'));
        $this->assertStringStartsWith('MUS-LO-', $s->generateLoanNumber('out', 'museum'));
        $this->assertStringStartsWith('MUS-LI-', $s->generateLoanNumber('in'));
    }
}

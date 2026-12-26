<?php

/**
 * decision-records:verify-chain - check the whole decision records hash chain.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Console;

use AhgDecisionRecords\Services\DecisionIntegrityService;
use Illuminate\Console\Command;

class VerifyChainCommand extends Command
{
    protected $signature = 'decision-records:verify-chain {--from=0 : First chain position} {--to= : Last chain position}';

    protected $description = 'Verify the decision records chain: sequence, links, hashes and signatures';

    public function handle(DecisionIntegrityService $integrity): int
    {
        $to = $this->option('to');
        $result = $integrity->verifyChain((int) $this->option('from'), $to === null ? null : (int) $to);
        if ($result->ok) {
            $this->info('Decision records chain verified: '.$result->checkedCount.' receipt(s).');

            return self::SUCCESS;
        }
        $this->error('Decision records chain broken at position '.$result->brokenAtSeq.': '.$result->reason);

        return self::FAILURE;
    }
}

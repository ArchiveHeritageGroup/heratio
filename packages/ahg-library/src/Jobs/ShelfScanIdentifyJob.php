<?php

/**
 * ShelfScanIdentifyJob - identify the books on one shelf (heratio#1783).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgLibrary\Jobs;

use AhgLibrary\Services\ShelfScanService;

class ShelfScanIdentifyJob extends ShelfScanJob
{
    public function __construct(int $jobId, public int $shelfIndex)
    {
        parent::__construct($jobId);
    }

    public function handle(ShelfScanService $scan): void
    {
        $scan->identifyStage($this->jobId, $this->shelfIndex);
    }
}

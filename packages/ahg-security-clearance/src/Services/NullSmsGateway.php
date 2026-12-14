<?php

/**
 * NullSmsGateway - no SMS provider is configured (ahg_setting.sms_gateway is
 * 'null', unset or unknown).
 *
 * It sends nothing and says so. The number and the message never go to the log:
 * the message carries a sign-in code, and anyone who can read the log could
 * use it.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgSecurityClearance\Services;

class NullSmsGateway implements SmsGatewayInterface
{
    public function send(string $to, string $body): bool
    {
        \Log::warning('sms.not_sent', ['reason' => 'no SMS gateway is configured']);

        return false;
    }
}

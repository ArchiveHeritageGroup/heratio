<?php

/**
 * OtpNotSentException - the first code of a new email or SMS factor could not
 * be sent, so the factor was not enrolled.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgSecurityClearance\Services;

class OtpNotSentException extends \RuntimeException {}

<?php

/**
 * SamlException - why a single sign-on attempt failed, for the log only;
 * the visitor sees one general message (heratio#1531).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace App\Auth\Saml;

class SamlException extends \RuntimeException {}

<?php

/**
 * heratio#1805: a processing-information note naming the fields whose current
 * value still carries an accepted AI suggestion (AI4LAM principle 3).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgMetadataExport\Services\Exporters\Concerns;

trait EmitsAiAssistedNote
{
    /** Statements for the record, or [] when ahg-provenance-ai is absent or nothing is marked. */
    protected function aiAssistedStatements(int $objectId, string $culture): array
    {
        if (! class_exists(\AhgProvenanceAi\Services\AiAssistedFieldService::class)) {
            return [];
        }
        try {
            return \AhgProvenanceAi\Services\AiAssistedFieldService::exportStatements($objectId, $culture);
        } catch (\Throwable) {
            return [];
        }
    }

    /** <processinfo> for EAD 2002 ($localtype false) and EAD3 ($localtype true). */
    protected function aiAssistedProcessinfo(int $objectId, string $culture, string $indent, bool $localtype): string
    {
        $lines = $this->aiAssistedStatements($objectId, $culture);
        if (! $lines) {
            return '';
        }
        $e = fn (string $v) => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = $indent.'<processinfo'.($localtype ? ' localtype="ai-assisted"' : '').'><head>'.$e(__('AI-assisted fields'))."</head>\n";
        foreach ($lines as $l) {
            $xml .= $indent.'  <p>'.$e($l)."</p>\n";
        }

        return $xml.$indent."</processinfo>\n";
    }
}

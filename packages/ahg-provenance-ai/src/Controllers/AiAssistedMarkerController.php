<?php

/**
 * AiAssistedMarkerController - settings for the public "AI-assisted" field
 * marker (heratio#1805). Admin only (route group in routes/web.php).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgProvenanceAi\Controllers;

use AhgCore\Services\AhgSettingsService;
use AhgProvenanceAi\Services\AiAssistedFieldService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AiAssistedMarkerController extends Controller
{
    public function save(Request $request)
    {
        $data = $request->validate([
            'enabled' => 'nullable|boolean',
            'threshold' => 'required|numeric|min:0.5|max:0.99',
            'locale' => ['nullable', 'string', 'max:10', 'regex:/^[a-z]{2,3}(_[A-Za-z]{2,4})?$/'],
            'label' => 'nullable|string|max:60',
            'edited_label' => 'nullable|string|max:80',
        ]);
        AhgSettingsService::set('ai_assisted_marker_enabled', ! empty($data['enabled']) ? '1' : '0', 'ai_governance');
        AhgSettingsService::set('ai_assisted_similarity_threshold', (string) round((float) $data['threshold'], 2), 'ai_governance');
        $suffix = ! empty($data['locale']) && $data['locale'] !== 'en' ? '_'.$data['locale'] : '';
        AhgSettingsService::set('ai_assisted_label'.$suffix, trim((string) ($data['label'] ?? '')), 'ai_governance');
        AhgSettingsService::set('ai_assisted_edited_label'.$suffix, trim((string) ($data['edited_label'] ?? '')), 'ai_governance');

        return redirect()->route('admin.governance.index')->with('success', __('AI-assisted marker settings saved.'));
    }

    /** Values for the settings card on the governance page. */
    public static function current(): array
    {
        return [
            'enabled' => AiAssistedFieldService::publicEnabled(),
            'threshold' => AiAssistedFieldService::threshold(),
            'label' => (string) AhgSettingsService::get('ai_assisted_label', ''),
            'edited_label' => (string) AhgSettingsService::get('ai_assisted_edited_label', ''),
        ];
    }
}

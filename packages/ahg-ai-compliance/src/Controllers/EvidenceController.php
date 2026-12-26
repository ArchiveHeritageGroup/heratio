<?php
/**
 * Heratio - provable archive: evidence bundles, the explainer page, the
 * in-browser verifier and the visitor settings (heratio#1850).
 *
 * @copyright Copyright (c) 2026, Plain Sailing Information Systems
 * @author    Johan Pieterse <johan@plainsailingisystems.co.za>
 * @license   AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgAiCompliance\Controllers;

use AhgAiCompliance\Evidence\EvidenceAccess;
use AhgAiCompliance\Evidence\EvidenceBundleBuilder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

final class EvidenceController
{
    /** Most records in one selection bundle. */
    public const MAX_SELECTION = 100;

    public function __construct(private EvidenceAccess $access, private EvidenceBundleBuilder $builder)
    {
    }

    public function about()
    {
        return view('ahg-ai-compliance::evidence.about', [
            'panelPublic' => $this->access->setting(EvidenceAccess::PANEL_PUBLIC),
            'bundlePublic' => $this->access->setting(EvidenceAccess::BUNDLE_PUBLIC),
        ]);
    }

    public function verifier(): Response
    {
        $file = base_path('tools/evidence-verifier/index.html');
        abort_unless(is_file($file), 404);

        return response((string) file_get_contents($file), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => "default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; connect-src 'none'; form-action 'none'",
        ]);
    }

    public function recordBundle(string $slug): Response
    {
        $id = $this->access->objectIdForSlug($slug);
        abort_if($id === null, 404);
        abort_unless($this->access->canDownload($id), auth()->check() ? 403 : 404);
        $staff = $this->access->isStaff($id);

        return $this->download([$id], $this->access->showNames($id), $staff ? 'staff' : 'public', 'heratio-evidence-'.$slug);
    }

    public function selectionBundle(Request $request): Response
    {
        $data = $request->validate([
            'ids' => ['required', 'string', 'max:2000', 'regex:/^\d+(,\d+)*$/'],
        ]);
        $ids = array_values(array_unique(array_map('intval', explode(',', $data['ids']))));
        abort_if(count($ids) > self::MAX_SELECTION, 422, __('At most :n records per bundle.', ['n' => self::MAX_SELECTION]));
        foreach ($ids as $id) {
            abort_unless($this->access->isStaff($id), 403);
        }

        return $this->download($ids, true, 'staff', 'heratio-evidence-selection-'.now()->format('Ymd-His'));
    }

    public function settings()
    {
        return view('ahg-ai-compliance::evidence.settings', [
            'values' => array_combine(EvidenceAccess::SETTINGS, array_map(fn ($k) => $this->access->setting($k), EvidenceAccess::SETTINGS)),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $rules = array_fill_keys(EvidenceAccess::SETTINGS, ['nullable', 'boolean']);
        $data = $request->validate($rules);
        $this->access->saveSettings(array_map(fn ($v) => (bool) $v, $data + array_fill_keys(EvidenceAccess::SETTINGS, false)));

        return redirect()->route('ai-evidence.settings')->with('success', __('Evidence settings saved.'));
    }

    private function download(array $ids, bool $names, string $audience, string $filename): Response
    {
        try {
            $bundle = $this->builder->build($ids, $names, $audience);
        } catch (RuntimeException $e) {
            report($e);
            abort(503, __('The evidence bundle cannot be signed right now.'));
        }

        return response(json_encode($bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.preg_replace('/[^A-Za-z0-9._-]/', '-', $filename).'.json"',
            'Cache-Control' => 'no-store',
        ]);
    }
}

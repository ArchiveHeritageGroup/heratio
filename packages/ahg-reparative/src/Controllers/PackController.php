<?php

/**
 * heratio#1862 - guideline packs and their rules; import and export in the
 * MicroPasts JSON and CSV format; settings. Administrators only.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Controllers;

use AhgCore\Services\AhgSettingsService;
use AhgCore\Support\DropdownOptions;
use AhgReparative\Services\GuidelineFormat;
use AhgReparative\Services\PackService;
use AhgReparative\Services\RuleEngine;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PackController extends Controller
{
    public function __construct(private PackService $packs, private GuidelineFormat $format)
    {
    }

    public function index()
    {
        return view('reparative::packs', ['packs' => $this->packs->all()]);
    }

    public function create()
    {
        return view('reparative::pack-form', ['pack' => null]);
    }

    public function store(Request $request)
    {
        $id = $this->packs->savePack($this->validatePack($request, null), null, (int) auth()->id());

        return redirect()->route('reparative.packs.show', $id)->with('success', __('Pack saved.'));
    }

    public function show(int $pack)
    {
        return view('reparative::pack', $this->lookups() + ['pack' => $this->packs->find($pack), 'rules' => $this->packs->rules($pack), 'rule' => null]);
    }

    public function edit(int $pack)
    {
        return view('reparative::pack-form', ['pack' => $this->packs->find($pack)]);
    }

    public function update(Request $request, int $pack)
    {
        $this->packs->find($pack);
        $this->packs->savePack($this->validatePack($request, $pack), $pack, (int) auth()->id());

        return redirect()->route('reparative.packs.show', $pack)->with('success', __('Pack saved.'));
    }

    public function storeRule(Request $request, int $pack)
    {
        $this->packs->find($pack);
        $this->packs->saveRule($pack, $this->validateRule($request, $pack, null), null);

        return redirect()->route('reparative.packs.show', $pack)->with('success', __('Rule saved.'));
    }

    public function editRule(int $pack, int $rule)
    {
        $row = $this->packs->rules($pack)->firstWhere('id', $rule) ?? abort(404);

        return view('reparative::pack', $this->lookups() + ['pack' => $this->packs->find($pack), 'rules' => $this->packs->rules($pack), 'rule' => $row]);
    }

    public function updateRule(Request $request, int $pack, int $rule)
    {
        abort_unless($this->packs->rules($pack)->contains('id', $rule), 404);
        $this->packs->saveRule($pack, $this->validateRule($request, $pack, $rule), $rule);

        return redirect()->route('reparative.packs.show', $pack)->with('success', __('Rule saved.'));
    }

    public function destroyRule(int $pack, int $rule)
    {
        $this->packs->deleteRule($pack, $rule);

        return redirect()->route('reparative.packs.show', $pack)->with('success', __('Rule removed.'));
    }

    public function importForm()
    {
        return view('reparative::pack-import', ['packs' => $this->packs->all()]);
    }

    public function import(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:json,csv,txt'],
            'replace_id' => ['nullable', 'integer', 'exists:reparative_pack,id'],
            'code' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9-]*$/'],
        ]);
        $raw = (string) file_get_contents($request->file('file')->getRealPath());
        $isCsv = strtolower($request->file('file')->getClientOriginalExtension()) === 'csv';
        $res = $isCsv ? $this->format->parseCsv($raw) : $this->format->validate(json_decode($raw, true));
        if (! $res['valid']) {
            return back()->withErrors(['file' => implode(' ', $res['errors'])]);
        }
        $pack = $res['normalized'];
        if (! empty($data['code'])) {
            $pack['code'] = $data['code'];
        }
        $out = $this->packs->import($pack, (int) auth()->id(), false, isset($data['replace_id']) ? (int) $data['replace_id'] : null);
        if (! $out['ok']) {
            return back()->withErrors(['file' => $out['reason']]);
        }

        return redirect()->route('reparative.packs.show', $out['id'])->with('success', __(':n rules imported.', ['n' => count($pack['rules'])])
            .($res['warnings'] ? ' '.implode(' ', $res['warnings']) : ''));
    }

    public function export(int $pack, string $format)
    {
        abort_unless(in_array($format, ['json', 'csv'], true), 404);
        $data = $this->packs->export($pack);
        $name = Str::slug($data['code'].'-'.$data['version']).'.'.$format;

        return response($format === 'json' ? $this->format->toJson($data) : $this->format->toCsv($data), 200, [
            'Content-Type' => $format === 'json' ? 'application/json; charset=UTF-8' : 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    public function sync()
    {
        $res = $this->packs->sync();

        return back()->with('success', __('Installed: :i. Already installed: :s.', ['i' => count($res['installed']), 's' => count($res['skipped'])]))
            ->withErrors($res['errors'] ? ['sync' => implode(' ', $res['errors'])] : []);
    }

    public function settings()
    {
        return view('reparative::settings', [
            'aiEnabled' => AhgSettingsService::getBool('reparative_ai_enabled', false),
            'blur' => AhgSettingsService::getBool('reparative_blur_severe', true),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['ai_enabled' => ['nullable', 'boolean'], 'blur_severe' => ['nullable', 'boolean']]);
        AhgSettingsService::set('reparative_ai_enabled', ! empty($data['ai_enabled']) ? '1' : '0', 'reparative');
        AhgSettingsService::set('reparative_blur_severe', ! empty($data['blur_severe']) ? '1' : '0', 'reparative');
        AhgSettingsService::clearCache();

        return back()->with('success', __('Settings saved.'));
    }

    private function lookups(): array
    {
        return [
            'categories' => DropdownOptions::resolve(PackService::CATEGORY_TAXONOMY, ['custom' => __('Institutional guideline')]),
            'severities' => DropdownOptions::resolve(PackService::SEVERITY_TAXONOMY, ['high' => __('High'), 'medium' => __('Medium'), 'low' => __('Low')]),
        ];
    }

    private function validatePack(Request $request, ?int $id): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9-]*$/',
                Rule::unique('reparative_pack', 'code')->where('version', (string) $request->input('version'))->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'version' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:5000'],
            'market' => ['nullable', 'string', 'max:50'],
            'language' => ['nullable', 'string', 'max:20'],
            'authors' => ['required', 'string', 'max:5000'],
            'license' => ['nullable', 'string', 'max:100'],
            'source_url' => ['nullable', 'url', 'max:500'],
            'attribution' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function validateRule(Request $request, int $pack, ?int $rule): array
    {
        $data = $request->validate([
            'rule_key' => ['required', 'string', 'max:150', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('reparative_rule', 'rule_key')->where('pack_id', $pack)->ignore($rule)],
            'term' => ['required', 'string', 'max:255'],
            'pattern' => ['nullable', 'string', 'max:2000'],
            'is_regex' => ['nullable', 'boolean'],
            'case_sensitive' => ['nullable', 'boolean'],
            'category' => ['required', Rule::in(array_keys($this->lookups()['categories']))],
            'severity' => ['required', Rule::in(array_intersect(array_keys($this->lookups()['severities']), GuidelineFormat::SEVERITIES))],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'alternatives' => ['nullable', 'string', 'max:5000'],
            'citation' => ['nullable', 'string', 'max:2000'],
            'exempt_in_quotes' => ['nullable', 'boolean'],
            'exempt_contexts' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $pattern = ($data['pattern'] ?? '') ?: $data['term'];
        if (RuleEngine::compile($pattern, ! empty($data['is_regex']), ! empty($data['case_sensitive'])) === null) {
            throw \Illuminate\Validation\ValidationException::withMessages(['pattern' => __('The pattern is not a valid regular expression.')]);
        }

        return $data;
    }
}

<?php

/**
 * heratio#1862 - guideline packs: create, edit, import, export and install.
 *
 * Import takes a validated MicroPasts-format pack (GuidelineFormat) and stores
 * it with its authorship and version; export rebuilds the same structure, so a
 * file exported here imports back unchanged. Category codes a pack brings that
 * the Dropdown Manager does not hold yet are added to reparative_category.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PackService
{
    public const CATEGORY_TAXONOMY = 'reparative_category';

    public const SEVERITY_TAXONOMY = 'reparative_severity';

    public function __construct(private GuidelineFormat $format)
    {
    }

    public function all()
    {
        return DB::table('reparative_pack as p')
            ->select('p.*', DB::raw('(SELECT COUNT(*) FROM reparative_rule r WHERE r.pack_id = p.id) AS rule_count'))
            ->orderByDesc('p.is_core')->orderBy('p.name')->orderBy('p.version')->get();
    }

    public function find(int $id): object
    {
        return DB::table('reparative_pack')->where('id', $id)->first() ?? abort(404);
    }

    public function rules(int $packId)
    {
        return DB::table('reparative_rule')->where('pack_id', $packId)->orderBy('sort_order')->orderBy('id')->get();
    }

    /** Active rules of every active pack, with the pack code and version. */
    public function activeRules()
    {
        return DB::table('reparative_rule as r')->join('reparative_pack as p', 'p.id', '=', 'r.pack_id')
            ->where('r.is_active', 1)->where('p.is_active', 1)
            ->select('r.*', 'p.code as pack_code', 'p.version as pack_version')
            ->orderBy('p.id')->orderBy('r.sort_order')->orderBy('r.id')->get();
    }

    public function savePack(array $data, ?int $id, ?int $userId): int
    {
        $row = [
            'code' => $data['code'], 'name' => $data['name'], 'version' => $data['version'],
            'description' => $data['description'] ?? null, 'market' => $data['market'] ?? null, 'language' => $data['language'] ?? null,
            'authors' => $data['authors'] ?? null, 'license' => $data['license'] ?? null, 'source_url' => $data['source_url'] ?? null,
            'attribution' => $data['attribution'] ?? null, 'is_active' => ! empty($data['is_active']) ? 1 : 0, 'updated_at' => now(),
        ];
        if ($id) {
            DB::table('reparative_pack')->where('id', $id)->update($row);

            return $id;
        }

        return (int) DB::table('reparative_pack')->insertGetId($row + ['categories' => '{}', 'created_by' => $userId, 'created_at' => now()]);
    }

    public function saveRule(int $packId, array $data, ?int $ruleId): int
    {
        $row = [
            'rule_key' => $data['rule_key'], 'term' => $data['term'], 'pattern' => ($data['pattern'] ?? '') ?: $data['term'],
            'is_regex' => ! empty($data['is_regex']) ? 1 : 0, 'case_sensitive' => ! empty($data['case_sensitive']) ? 1 : 0,
            'category' => $data['category'], 'severity' => $data['severity'], 'explanation' => $data['explanation'] ?? null,
            'alternatives' => json_encode($this->lines($data['alternatives'] ?? ''), JSON_UNESCAPED_UNICODE),
            'citation' => $data['citation'] ?? null, 'exempt_in_quotes' => ! empty($data['exempt_in_quotes']) ? 1 : 0,
            'exempt_contexts' => json_encode($this->lines($data['exempt_contexts'] ?? '', '/\R/'), JSON_UNESCAPED_UNICODE),
            'is_active' => ! empty($data['is_active']) ? 1 : 0, 'updated_at' => now(),
        ];
        if ($ruleId) {
            DB::table('reparative_rule')->where('id', $ruleId)->where('pack_id', $packId)->update($row);

            return $ruleId;
        }
        $row['sort_order'] = (int) DB::table('reparative_rule')->where('pack_id', $packId)->max('sort_order') + 10;

        return (int) DB::table('reparative_rule')->insertGetId($row + ['pack_id' => $packId, 'created_at' => now()]);
    }

    public function deleteRule(int $packId, int $ruleId): void
    {
        DB::table('reparative_rule')->where('id', $ruleId)->where('pack_id', $packId)->delete();
    }

    /**
     * Store a normalised pack. With $replaceId the rules of that pack are
     * replaced; otherwise the code and version must be new.
     *
     * @return array{ok:bool,id:?int,reason:?string}
     */
    public function import(array $pack, ?int $userId, bool $isCore = false, ?int $replaceId = null): array
    {
        $code = Str::slug(($pack['code'] ?? '') ?: $pack['name']) ?: 'pack';
        $code = substr($code, 0, 100);
        $existing = DB::table('reparative_pack')->where('code', $code)->where('version', $pack['version'])->value('id');
        if ($existing && (int) $existing !== $replaceId) {
            return ['ok' => false, 'id' => (int) $existing, 'reason' => __('A pack with the code :code and version :version is installed already.', ['code' => $code, 'version' => $pack['version']])];
        }

        $id = DB::transaction(function () use ($pack, $code, $userId, $isCore, $replaceId) {
            $row = [
                'code' => $code, 'name' => mb_substr($pack['name'], 0, 255), 'version' => mb_substr($pack['version'], 0, 50),
                'description' => $pack['description'] ?: null, 'market' => ($pack['market'] ?? '') ?: null, 'language' => ($pack['language'] ?? '') ?: null,
                'authors' => ($pack['authors'] ?? '') ?: null, 'license' => ($pack['license'] ?? '') ?: null,
                'source_url' => ($pack['source'] ?? '') ? mb_substr($pack['source'], 0, 500) : null, 'attribution' => ($pack['attribution'] ?? '') ?: null,
                'categories' => json_encode((object) $pack['categories'], JSON_UNESCAPED_UNICODE), 'updated_at' => now(),
            ];
            if ($replaceId) {
                DB::table('reparative_pack')->where('id', $replaceId)->update($row);
                DB::table('reparative_rule')->where('pack_id', $replaceId)->delete();
                $id = $replaceId;
            } else {
                $id = (int) DB::table('reparative_pack')->insertGetId($row + ['is_core' => $isCore ? 1 : 0, 'is_active' => 1, 'created_by' => $userId, 'created_at' => now()]);
            }
            foreach ($pack['rules'] as $i => $r) {
                DB::table('reparative_rule')->insert([
                    'pack_id' => $id, 'rule_key' => mb_substr($r['id'], 0, 150), 'term' => mb_substr($r['term'], 0, 255), 'pattern' => $r['pattern'],
                    'is_regex' => $r['isRegex'] ? 1 : 0, 'case_sensitive' => $r['caseSensitive'] ? 1 : 0,
                    'category' => mb_substr($r['category'], 0, 100), 'severity' => $r['severity'],
                    'explanation' => $r['explanation'] ?: null, 'alternatives' => json_encode($r['alternatives'], JSON_UNESCAPED_UNICODE),
                    'citation' => $r['citation'] ?: null, 'exempt_in_quotes' => $r['exemptInQuotes'] ? 1 : 0,
                    'exempt_contexts' => json_encode($r['exemptContexts'], JSON_UNESCAPED_UNICODE),
                    'is_active' => 1, 'sort_order' => ($i + 1) * 10, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return $id;
        });
        $this->addCategories($pack['categories']);

        return ['ok' => true, 'id' => $id, 'reason' => null];
    }

    /** The pack as a MicroPasts-format structure (with Heratio's pack keys). */
    public function export(int $packId): array
    {
        $p = $this->find($packId);
        $categories = json_decode((string) $p->categories, true) ?: [];
        $labels = \AhgCore\Support\DropdownOptions::resolve(self::CATEGORY_TAXONOMY, []);
        $rules = [];
        foreach ($this->rules($packId) as $r) {
            if ($r->category !== 'custom' && ! isset($categories[$r->category])) {
                $categories[$r->category] = $labels[$r->category] ?? $r->category;
            }
            $rules[] = [
                'id' => $r->rule_key, 'term' => $r->term, 'pattern' => $r->pattern, 'isRegex' => (bool) $r->is_regex,
                'caseSensitive' => (bool) $r->case_sensitive, 'category' => $r->category, 'severity' => $r->severity,
                'explanation' => (string) $r->explanation, 'alternatives' => json_decode((string) $r->alternatives, true) ?: [],
                'citation' => (string) $r->citation, 'exemptInQuotes' => (bool) $r->exempt_in_quotes,
                'exemptContexts' => json_decode((string) $r->exempt_contexts, true) ?: [],
            ];
        }

        return [
            'name' => $p->name, 'version' => $p->version, 'description' => (string) $p->description,
            'code' => $p->code, 'market' => (string) $p->market, 'language' => (string) $p->language, 'authors' => (string) $p->authors,
            'license' => (string) $p->license, 'source' => (string) $p->source_url, 'attribution' => (string) $p->attribution,
            'categories' => (object) $categories, 'rules' => $rules,
        ];
    }

    /**
     * Install every registered pack file whose code and version are new.
     *
     * @return array{installed:list<string>,skipped:list<string>,errors:list<string>}
     */
    public function sync(): array
    {
        $out = ['installed' => [], 'skipped' => [], 'errors' => []];
        foreach (array_unique(array_merge([PackRegistry::corePack()], PackRegistry::paths())) as $path) {
            $res = $this->importFile($path, null, $path === PackRegistry::corePack());
            $key = $res['ok'] ? 'installed' : ($res['id'] ? 'skipped' : 'errors');
            $out[$key][] = basename(dirname($path)).'/'.basename($path).($res['ok'] ? '' : ': '.$res['reason']);
        }

        return $out;
    }

    /** @return array{ok:bool,id:?int,reason:?string} */
    public function importFile(string $path, ?int $userId, bool $isCore = false): array
    {
        $raw = is_readable($path) ? (string) file_get_contents($path) : '';
        $res = str_ends_with(strtolower($path), '.csv') ? $this->format->parseCsv($raw) : $this->format->validate(json_decode($raw, true));
        if (! $res['valid']) {
            return ['ok' => false, 'id' => null, 'reason' => implode(' ', $res['errors'])];
        }

        return $this->import($res['normalized'], $userId, $isCore);
    }

    /** @param array<string,string> $categories */
    private function addCategories(array $categories): void
    {
        $order = (int) DB::table('ahg_dropdown')->where('taxonomy', self::CATEGORY_TAXONOMY)->max('sort_order');
        foreach ($categories as $code => $label) {
            $code = mb_substr((string) $code, 0, 100);
            if ($code === '' || DB::table('ahg_dropdown')->where('taxonomy', self::CATEGORY_TAXONOMY)->where('code', $code)->exists()) {
                continue;
            }
            $order += 10;
            DB::table('ahg_dropdown')->insertOrIgnore([
                'taxonomy' => self::CATEGORY_TAXONOMY, 'taxonomy_label' => 'Reparative Description Category', 'taxonomy_section' => 'reparative',
                'code' => $code, 'label' => mb_substr((string) $label, 0, 255), 'sort_order' => $order, 'is_active' => 1, 'created_at' => now(),
            ]);
        }
    }

    /** @return list<string> */
    private function lines(string|array $v, string $split = '/\R|;/'): array
    {
        $items = is_array($v) ? $v : preg_split($split, $v);

        return array_values(array_filter(array_map('trim', $items), fn ($x) => $x !== ''));
    }
}

<?php
/**
 * Heratio - versions of the per-service AI review policy (heratio#1850).
 *
 * The live ai_oversight_policy table holds only the current state. Every
 * change is kept here with its hash and the time it came into force, so an
 * evidence bundle can state the policy in force on the date of each AI
 * contribution.
 *
 * @copyright Copyright (c) 2026, Plain Sailing Information Systems
 * @author    Johan Pieterse <johan@plainsailingisystems.co.za>
 * @license   AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgAiCompliance\Evidence;

use AhgInferenceReceipts\JcsEncoder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class PolicyVersionService
{
    public const TABLE = 'ai_oversight_policy_version';

    /** Inference service names (ahg_ai_inference.service_name) to policy services. */
    private const SERVICE_ALIASES = ['translation' => 'translate', 'summarize' => 'llm', 'summarise' => 'llm', 'description' => 'llm'];

    /** @var array<string, list<object>> */
    private array $cache = [];

    /** The fields of a policy that decide review. Floats as strings so every verifier hashes the same bytes. */
    public static function canonical(array $row): array
    {
        return [
            'service' => (string) ($row['service'] ?? ''),
            'requires_human_review' => (bool) ($row['requires_human_review'] ?? true),
            'confidence_threshold' => number_format((float) ($row['confidence_threshold'] ?? 0), 3, '.', ''),
            'dual_review_required' => (bool) ($row['dual_review_required'] ?? false),
            'halted' => (bool) ($row['halted'] ?? false),
        ];
    }

    public static function hash(array $canonical): string
    {
        return hash('sha256', JcsEncoder::encode($canonical));
    }

    public static function policyService(string $service): string
    {
        $s = strtolower(trim($service));

        return self::SERVICE_ALIASES[$s] ?? $s;
    }

    public static function available(): bool
    {
        try {
            return Schema::hasTable(self::TABLE);
        } catch (Throwable) {
            return false;
        }
    }

    /** Record the policy as a new version when it differs from the latest one. Called on every policy save. */
    public function record(array $row): void
    {
        if (! self::available() || empty($row['service'])) {
            return;
        }
        $policy = self::canonical($row);
        $hash = self::hash($policy);
        $latest = DB::table(self::TABLE)->where('service', $policy['service'])->orderByDesc('valid_from')->orderByDesc('id')->value('policy_hash');
        if ($latest === $hash) {
            return;
        }
        DB::table(self::TABLE)->insert([
            'service' => $policy['service'],
            'policy_json' => json_encode($policy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'policy_hash' => $hash,
            'valid_from' => now()->format('Y-m-d H:i:s.v'),
            'created_at' => now()->format('Y-m-d H:i:s.v'),
        ]);
        unset($this->cache[$policy['service']]);
    }

    /**
     * The version in force at $at, or the earliest known one flagged as later
     * than the date (stated, not hidden). Null when the service has no policy.
     *
     * @return array{id:int, service:string, policy:array, policy_hash:string, valid_from:string, in_force:bool}|null
     */
    public function versionAt(string $service, ?string $at): ?array
    {
        $service = self::policyService($service);
        $versions = $this->versionsFor($service);
        if ($versions === []) {
            return null;
        }
        $chosen = null;
        // Compared to the second: the inference tables keep whole seconds.
        $at = $at === null ? null : substr($at, 0, 19);
        foreach ($versions as $v) {
            if ($at !== null && substr((string) $v->valid_from, 0, 19) <= $at) {
                $chosen = $v;
            }
        }
        $inForce = $chosen !== null;
        $chosen ??= $versions[0];

        return [
            'id' => (int) $chosen->id,
            'service' => (string) $chosen->service,
            'policy' => json_decode((string) $chosen->policy_json, true) ?: [],
            'policy_hash' => (string) $chosen->policy_hash,
            'valid_from' => (string) $chosen->valid_from,
            'in_force' => $inForce,
        ];
    }

    /** @return list<object> oldest first */
    private function versionsFor(string $service): array
    {
        if (array_key_exists($service, $this->cache)) {
            return $this->cache[$service];
        }
        if (! self::available()) {
            return $this->cache[$service] = [];
        }

        return $this->cache[$service] = DB::table(self::TABLE)->where('service', $service)
            ->orderBy('valid_from')->orderBy('id')->get()->all();
    }
}

<?php
/**
 * Heratio - resolves a Ed25519 kid to its public-key bytes via ai_inference_key.
 *
 * @copyright Copyright (c) 2026, Plain Sailing Information Systems
 * @author    Johan Pieterse <johan@plainsailingisystems.co.za>
 * @license   AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgAiCompliance\Services;

use Illuminate\Support\Facades\DB;

final class KeyResolver
{
    /** @var array<string,string> in-memory cache keyed by kid */
    private array $cache = [];

    public function publicKey(string $kid): ?string
    {
        if (array_key_exists($kid, $this->cache)) {
            return $this->cache[$kid];
        }

        $row = DB::table('ai_inference_key')
            ->where('kid', $kid)
            ->first();
        if ($row === null) {
            return null;
        }

        $bytes = (string) $row->public_key;
        $this->cache[$kid] = $bytes;
        return $bytes;
    }

    public function activeKid(): ?string
    {
        $row = DB::table('ai_inference_key')
            ->where('active', 1)
            ->when($this->hasCompromiseColumns(), fn ($q) => $q->whereNull('compromised_at'))
            ->orderByDesc('id')
            ->first();
        return $row === null ? null : (string) $row->kid;
    }

    /**
     * Keys whose private half was published. Known in code, not only in the
     * database, so a fresh install that still carries the shipped key file
     * (and has no registry row for it) also refuses to sign with it.
     */
    public const KNOWN_COMPROMISED = ['127596d1e0e37e7f'];

    /** A key marked compromised must never sign again; it stays for checking old receipts. */
    public function isCompromised(string $kid): bool
    {
        if (in_array($kid, self::KNOWN_COMPROMISED, true)) {
            return true;
        }

        return $this->hasCompromiseColumns()
            && DB::table('ai_inference_key')->where('kid', $kid)->whereNotNull('compromised_at')->exists();
    }

    /** Record a compromised key in the registry (for verifiers) if it is not there yet. */
    public function recordCompromised(string $kid, string $publicKeyBytes, string $note): void
    {
        if (! $this->hasCompromiseColumns()) {
            return;
        }
        if (! DB::table('ai_inference_key')->where('kid', $kid)->exists()) {
            DB::table('ai_inference_key')->insert([
                'kid' => $kid, 'public_key' => $publicKeyBytes, 'alg' => 'ed25519', 'active' => 0,
                'created_at' => now(), 'rotated_at' => now(), 'compromised_at' => now(), 'compromise_note' => mb_substr($note, 0, 500),
            ]);

            return;
        }
        $this->markCompromised($kid, $note);
    }

    public function markCompromised(string $kid, string $note): bool
    {
        if (! $this->hasCompromiseColumns()) {
            return false;
        }

        return DB::table('ai_inference_key')->where('kid', $kid)->update([
            'active' => 0, 'compromised_at' => now(), 'rotated_at' => now(), 'compromise_note' => mb_substr($note, 0, 500),
        ]) > 0;
    }

    private function hasCompromiseColumns(): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::hasColumn('ai_inference_key', 'compromised_at');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function register(string $kid, string $publicKeyBytes, bool $active): void
    {
        // A compromised key is never made active again.
        if ($active && $this->isCompromised($kid)) {
            $active = false;
        }
        if ($active) {
            DB::table('ai_inference_key')
                ->where('active', 1)
                ->update(['active' => 0, 'rotated_at' => now()]);
        }

        DB::table('ai_inference_key')->updateOrInsert(
            ['kid' => $kid],
            [
                'public_key' => $publicKeyBytes,
                'alg'        => 'ed25519',
                'active'     => $active ? 1 : 0,
                'created_at' => now(),
            ],
        );

        $this->cache[$kid] = $publicKeyBytes;
    }
}

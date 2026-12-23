<?php

/**
 * SpectrumInsuranceService - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgSpectrum\Services;

use AhgCore\Support\DropdownOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-object insurance and indemnity (#122, heratio#1822).
 *
 * Backed by spectrum_object_insurance (install.sql; lazy-created here for
 * installs that never re-ran it). Each row is one cover for one object: an
 * insurance policy, or an indemnity (for example a government indemnity for
 * a loan). A cover may name the loan it covers. The institution-wide
 * blanket policies stay in gallery_insurance_policy.
 *
 * Kinds, policy types and currencies come from the Dropdown Manager
 * (insurance_cover_kind, insurance_policy_type, loan_currency).
 */
class SpectrumInsuranceService
{
    public const TABLE = 'spectrum_object_insurance';

    public const POLICY = 'policy';

    public const INDEMNITY = 'indemnity';

    /** Fields a person fills in on the form. */
    private const FIELDS = ['cover_kind', 'loan_id', 'policy_number', 'insurer', 'policy_type', 'coverage_amount', 'currency', 'start_date', 'end_date', 'renewal_date', 'notes'];

    /**
     * Lazily ensure the table exists. Idempotent. Only checks when called, so
     * no request pays for it unless it reads or writes insurance.
     */
    public static function ensureTable(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            return;
        }

        Schema::create(self::TABLE, function ($t) {
            $t->id();
            $t->integer('object_id');
            $t->string('cover_kind', 30)->default(self::POLICY);
            $t->integer('loan_id')->nullable();
            $t->string('policy_number', 100);
            $t->string('insurer', 255);
            $t->string('policy_type', 60)->nullable();
            $t->decimal('coverage_amount', 15, 2)->nullable();
            $t->string('currency', 3)->nullable();
            $t->date('start_date');
            $t->date('end_date');
            $t->date('renewal_date')->nullable();
            $t->boolean('is_active')->default(true);
            $t->text('notes')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->integer('created_by')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->integer('updated_by')->nullable();
            $t->index('object_id');
            $t->index(['is_active', 'start_date', 'end_date'], 'idx_active_dates');
        });
    }

    // ---------- Vocabularies (Dropdown Manager) -----------------------

    /** The two kinds drive the form, so only their labels are editable. */
    public static function coverKinds(): array
    {
        return DropdownOptions::known('insurance_cover_kind', [self::POLICY => 'Insurance policy', self::INDEMNITY => 'Indemnity']);
    }

    public static function policyTypes(): array
    {
        return DropdownOptions::resolve('insurance_policy_type', ['all_risk' => 'All risk', 'named_perils' => 'Named perils', 'transit' => 'Transit', 'exhibition' => 'Exhibition', 'permanent_collection' => 'Permanent collection']);
    }

    public static function currencies(): array
    {
        return DropdownOptions::resolve('loan_currency', ['ZAR' => 'ZAR', 'USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP']);
    }

    public static function defaultCurrency(): string
    {
        return app(SpectrumSettings::class)->defaultCurrency();
    }

    // ---------- Read --------------------------------------------------

    public static function hasCurrentForObject(int $objectId): bool
    {
        self::ensureTable();
        $today = now()->toDateString();

        return DB::table(self::TABLE)
            ->where('object_id', $objectId)
            ->where('is_active', 1)
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->exists();
    }

    /** Every cover of the object, newest first, with its loan number when it names one. */
    public static function listForObject(int $objectId): \Illuminate\Support\Collection
    {
        self::ensureTable();
        $q = DB::table(self::TABLE.' as i')->where('i.object_id', $objectId);
        if (Schema::hasTable('ahg_loan')) {
            $q->leftJoin('ahg_loan as l', 'l.id', '=', 'i.loan_id')->select('i.*', 'l.loan_number', 'l.title as loan_title');
        } else {
            $q->select('i.*');
        }
        $today = now()->toDateString();

        return $q->orderByDesc('i.start_date')->orderByDesc('i.id')->get()->map(function ($r) use ($today) {
            $r->is_current = $r->is_active && $r->start_date <= $today && $r->end_date >= $today;
            $r->renewal_due = $r->is_active && $r->renewal_date && $r->renewal_date <= now()->addDays(30)->toDateString();

            return $r;
        });
    }

    public static function find(int $objectId, int $coverId): ?object
    {
        self::ensureTable();

        return DB::table(self::TABLE)->where('id', $coverId)->where('object_id', $objectId)->first();
    }

    /** Loans out that include the object, for the "covers loan" choice: id => "number - title". */
    public static function loansOutForObject(int $objectId): array
    {
        if (! Schema::hasTable('ahg_loan_object') || ! Schema::hasTable('ahg_loan')) {
            return [];
        }

        return DB::table('ahg_loan_object as lo')->join('ahg_loan as l', 'l.id', '=', 'lo.loan_id')
            ->where('lo.information_object_id', $objectId)->where('l.loan_type', '!=', 'in')
            ->orderByDesc('l.start_date')->get(['l.id', 'l.loan_number', 'l.title'])
            ->mapWithKeys(fn ($l) => [(int) $l->id => trim(($l->loan_number ?: '#'.$l->id).' - '.($l->title ?? ''), ' -')])
            ->all();
    }

    /**
     * The object's current valuation, the figure cover is usually set from:
     * the collections procedure valuation first, then the gallery valuation.
     * Returns amount, currency, date and source, or null.
     */
    public static function currentValuation(int $objectId): ?object
    {
        if (Schema::hasTable('spectrum_valuation')) {
            $v = DB::table('spectrum_valuation')->where('object_id', $objectId)->where('is_current', 1)
                ->orderByDesc('valuation_date')->orderByDesc('id')
                ->first(['valuation_amount as amount', DB::raw('COALESCE(valuation_currency, currency) as currency'), 'valuation_date as date']);
            if ($v && $v->amount !== null) {
                $v->source = 'procedure';

                return $v;
            }
        }
        if (Schema::hasTable('gallery_valuation')) {
            $v = DB::table('gallery_valuation')->where('object_id', $objectId)->where('is_current', 1)
                ->orderByDesc('valuation_date')->orderByDesc('id')
                ->first(['value_amount as amount', 'currency', 'valuation_date as date']);
            if ($v && $v->amount !== null) {
                $v->source = 'gallery';

                return $v;
            }
        }

        return null;
    }

    // ---------- Write -------------------------------------------------

    /**
     * Record a cover on an object. Required: policy_number, insurer,
     * start_date, end_date. Returns the new id.
     *
     * @throws \InvalidArgumentException on missing fields or bad dates
     */
    public static function recordPolicy(int $objectId, array $data, ?int $userId = null): int
    {
        self::ensureTable();

        $payload = array_merge([
            'cover_kind' => self::POLICY,
            'currency' => self::defaultCurrency(),
        ], self::only($data), [
            'object_id' => $objectId,
            'is_active' => 1,
            'created_at' => now(),
            'created_by' => $userId,
        ]);
        self::check($payload);

        $newId = (int) DB::table(self::TABLE)->insertGetId($payload);

        \AhgCore\Support\AuditLog::captureMutation($newId, self::TABLE, 'create', [
            'data' => array_intersect_key($payload, array_flip(['object_id', 'cover_kind', 'loan_id', 'policy_number', 'insurer', 'start_date', 'end_date'])),
        ]);

        return $newId;
    }

    /** Change a cover of this object. Returns false when it is not the object's. */
    public static function updatePolicy(int $objectId, int $coverId, array $data, ?int $userId = null): bool
    {
        $before = self::find($objectId, $coverId);
        if (! $before) {
            return false;
        }
        $payload = array_merge((array) $before, self::only($data));
        self::check($payload);

        $changes = array_merge(self::only($data), ['updated_at' => now(), 'updated_by' => $userId]);
        DB::table(self::TABLE)->where('id', $coverId)->update($changes);

        \AhgCore\Support\AuditLog::captureMutation($coverId, self::TABLE, 'update', [
            'data' => self::only($data),
        ]);

        return true;
    }

    /** Soft-deactivate a cover (sets is_active=0). Returns true on hit. */
    public static function expirePolicy(int $policyId, ?int $userId = null): bool
    {
        self::ensureTable();
        $affected = DB::table(self::TABLE)
            ->where('id', $policyId)
            ->where('is_active', 1)
            ->update(['is_active' => 0, 'updated_at' => now(), 'updated_by' => $userId]);

        if ($affected > 0) {
            \AhgCore\Support\AuditLog::captureMutation($policyId, self::TABLE, 'expire', [
                'data' => ['expired_by' => $userId],
            ]);
        }

        return $affected > 0;
    }

    private static function only(array $data): array
    {
        $out = array_intersect_key($data, array_flip(self::FIELDS));
        foreach (['loan_id', 'coverage_amount', 'policy_type', 'renewal_date', 'notes'] as $f) {
            if (array_key_exists($f, $out) && $out[$f] === '') {
                $out[$f] = null;
            }
        }

        return $out;
    }

    private static function check(array $payload): void
    {
        foreach (['policy_number', 'insurer', 'start_date', 'end_date'] as $f) {
            if (empty($payload[$f])) {
                throw new \InvalidArgumentException("Insurance cover: missing required field '{$f}'.");
            }
        }
        if ($payload['end_date'] < $payload['start_date']) {
            throw new \InvalidArgumentException('Insurance cover: the end date must be on or after the start date.');
        }
    }
}

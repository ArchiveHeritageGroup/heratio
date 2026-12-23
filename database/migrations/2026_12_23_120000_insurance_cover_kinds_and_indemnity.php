<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Insurance and indemnity records for the collections procedure (heratio#1822).
 * spectrum_object_insurance gains: what kind of cover it is (an insurance
 * policy or an indemnity), the loan it covers, a renewal date and who last
 * changed it. The kinds are a Dropdown Manager group; insertOrIgnore on
 * (taxonomy, code) never overwrites an edit. Additive only.
 */
return new class extends Migration
{
    public const TAXONOMIES = [
        ['insurance_cover_kind', 'Insurance cover kind', [['policy', 'Insurance policy'], ['indemnity', 'Indemnity']]],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('spectrum_object_insurance') && class_exists(\AhgSpectrum\Services\SpectrumInsuranceService::class)) {
            \AhgSpectrum\Services\SpectrumInsuranceService::ensureTable();
        }
        if (Schema::hasTable('spectrum_object_insurance')) {
            foreach ([
                'cover_kind' => fn (Blueprint $t) => $t->string('cover_kind', 30)->default('policy')->after('object_id'),
                'loan_id' => fn (Blueprint $t) => $t->integer('loan_id')->nullable()->after('cover_kind'),
                'renewal_date' => fn (Blueprint $t) => $t->date('renewal_date')->nullable()->after('end_date'),
                'updated_at' => fn (Blueprint $t) => $t->timestamp('updated_at')->nullable()->after('created_by'),
                'updated_by' => fn (Blueprint $t) => $t->integer('updated_by')->nullable()->after('updated_at'),
            ] as $column => $add) {
                if (! Schema::hasColumn('spectrum_object_insurance', $column)) {
                    Schema::table('spectrum_object_insurance', $add);
                }
            }
        }

        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach (self::TAXONOMIES as [$taxonomy, $taxonomyLabel, $values]) {
            foreach ($values as $i => [$code, $label]) {
                DB::table('ahg_dropdown')->insertOrIgnore([
                    'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => 'spectrum',
                    'code' => $code, 'label' => $label, 'sort_order' => ($i + 1) * 10, 'is_default' => $i === 0 ? 1 : 0, 'is_active' => 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Additive only.
    }
};

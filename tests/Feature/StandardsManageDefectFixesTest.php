<?php

/**
 * StandardsManageDefectFixesTest - the six defects private audit H-25 found
 * (and first pinned unchanged) in the per-standard description editors and
 * the DACS / RAD sidecar importers, each fixed and held here:
 *
 *  1. Term access points saved by DACS, RAD, DC and MODS get an object row
 *     first, so a save with term ids works under strict SQL mode.
 *  2. Publication status saves without a non-existent source_culture column.
 *  3. Every save is audited, and the diff includes the i18n fields.
 *  4. The DC / MODS field partials read the same type taxonomy as the editor
 *     (62 DC type, 63 MODS resource type).
 *  5. The RiC-O editor syncs the triplestore once per save.
 *  6. The ahg_io_dacs / ahg_io_rad sidecars carry every serializer column, so
 *     a full DACS / RAD XML import commits.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgMetadataExport\Services\Exporters\DacsSerializer;
use AhgMetadataExport\Services\Exporters\RadSerializer;
use AhgMetadataExport\Services\Importers\DacsXmlImporter;
use AhgMetadataExport\Services\Importers\RadXmlImporter;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StandardsManageDefectFixesTest extends TestCase
{
    use DatabaseTransactions;

    private const ROUTES = [
        'dacs' => 'ahgdacsmanage.edit', 'rad' => 'ahgradmanage.edit', 'ric' => 'ahgricmanage.edit',
        'dc' => 'ahgdcmanage.edit', 'mods' => 'ahgmodsmanage.edit',
    ];

    /** The type-taxonomy field each standard posts besides subject / place. */
    private const TYPE_FIELDS = [
        'dacs' => ['genreAccessPointIds', 78], 'rad' => ['materialTypeIds', 50], 'ric' => ['genreAccessPointIds', 78],
        'dc' => ['dcTypeIds', 62], 'mods' => ['modsTypeIds', 63],
    ];

    public static function standards(): array
    {
        return ['dacs' => ['dacs'], 'rad' => ['rad'], 'ric' => ['ric'], 'dc' => ['dc'], 'mods' => ['mods']];
    }

    // 1 ----------------------------------------------------------------------

    #[DataProvider('standards')]
    public function test_term_access_points_save_with_object_rows(string $std): void
    {
        $io = $this->record();
        $subject = $this->term(35);
        $place = $this->term(42);
        [$typeField, $typeTax] = self::TYPE_FIELDS[$std];
        $type = $this->term($typeTax);
        $old = $this->term(35);
        DB::table('object_term_relation')->insert(['id' => $oldRel = $this->obj('QubitObjectTermRelation'), 'object_id' => $io, 'term_id' => $old]);

        $this->post_($std, $io, ['title' => 'T', 'subjectAccessPointIds' => [$subject], 'placeAccessPointIds' => [$place], $typeField => [$type]])
            ->assertStatus(302)->assertSessionHas('success');

        $rows = DB::table('object_term_relation')->where('object_id', $io)->get();
        $this->assertEqualsCanonicalizing([$subject, $place, $type], $rows->pluck('term_id')->map(fn ($v) => (int) $v)->all(), 'the replaced subject link is gone');
        foreach ($rows as $r) {
            $this->assertSame('QubitObjectTermRelation', DB::table('object')->where('id', $r->id)->value('class_name'));
        }
        $this->assertFalse(DB::table('object')->where('id', $oldRel)->exists(), 'the old link\'s object row is removed with it');
    }

    // 2 ----------------------------------------------------------------------

    #[DataProvider('standards')]
    public function test_publication_status_saves(string $std): void
    {
        $io = $this->record();
        $this->post_($std, $io, ['title' => 'T', 'publication_status_id' => 159])->assertStatus(302)->assertSessionHas('success');
        $this->assertSame([159], DB::table('status')->where('object_id', $io)->where('type_id', 158)->pluck('status_id')->map(fn ($v) => (int) $v)->all());
    }

    // 3 ----------------------------------------------------------------------

    #[DataProvider('standards')]
    public function test_every_save_is_audited_with_i18n_changes(string $std): void
    {
        $io = $this->record();
        // No display_standard_id posted: before the fix this edit left no audit row.
        $this->post_($std, $io, ['title' => 'A new title', 'identifier' => 'H25-FIX'])->assertStatus(302);

        $changed = DB::table('security_audit_log')->where('object_id', $io)->pluck('details')
            ->flatMap(fn ($d) => json_decode((string) $d, true)['changed_fields'] ?? [])->all();
        $this->assertContains('title', $changed);
        $this->assertContains('identifier', $changed);
    }

    // 4 ----------------------------------------------------------------------

    public static function partials(): array
    {
        return [
            'dc' => [\AhgDcManage\Controllers\DcManageController::class, 'dcTypes', 62],
            'mods' => [\AhgModsManage\Controllers\ModsManageController::class, 'modsTypes', 63],
        ];
    }

    #[DataProvider('partials')]
    public function test_fields_partial_reads_the_editors_type_taxonomy(string $controller, string $key, int $taxonomy): void
    {
        $io = $this->record();
        $type = $this->term($taxonomy);
        $genre = $this->term(78);
        foreach ([$type, $genre] as $t) {
            DB::table('object_term_relation')->insert(['id' => $this->obj('QubitObjectTermRelation'), 'object_id' => $io, 'term_id' => $t]);
        }
        $this->actingAs($this->staff());
        $data = app($controller)->fieldsPartial(Request::create('/'), "h25-fix-$io")->getData();
        $this->assertSame([$type], $data[$key]->pluck('term_id')->map(fn ($v) => (int) $v)->all());
    }

    // 5 ----------------------------------------------------------------------

    public function test_ric_save_syncs_the_triplestore_once(): void
    {
        $io = $this->record();
        $fake = new class
        {
            public array $calls = [];

            public function syncRecord(int $id): void
            {
                $this->calls[] = $id;
            }
        };
        $this->app->instance(\AhgRic\Services\FusekiSyncService::class, $fake);

        $this->post_('ric', $io, ['title' => 'T'])->assertStatus(302);
        $this->assertSame([$io], $fake->calls);
    }

    // 6 ----------------------------------------------------------------------

    public static function importers(): array
    {
        return [
            'dacs' => ['dacs', 'ahg_io_dacs'],
            'rad' => ['rad', 'ahg_io_rad'],
        ];
    }

    #[DataProvider('importers')]
    public function test_full_sidecar_import_commits_every_field(string $fmt, string $table): void
    {
        $io = $this->record();
        [$importer, $ns, $root, $idEl, $map] = $fmt === 'dacs'
            ? [new DacsXmlImporter, DacsSerializer::NAMESPACE_URI, 'dacsDescription', 'recordIdentifier', DacsSerializer::FIELD_MAP]
            : [new RadXmlImporter, RadSerializer::NAMESPACE_URI, 'radDescription', 'identifier', RadSerializer::FIELD_MAP];
        $xml = "<?xml version=\"1.0\"?><$root xmlns=\"$ns\"><$idEl>H25-FIX-$io</$idEl>";
        foreach (array_keys($map) as $el) {
            $xml .= "<$el>v-$el</$el>";
        }
        $xml .= "</$root>";

        $result = $importer->commit($xml)[0];
        $this->assertSame([], $result['warnings']);
        $this->assertTrue($result['upserted'] ?? false);
        $row = (array) DB::table($table)->where('information_object_id', $io)->first();
        foreach ($map as $el => $cols) {
            $this->assertSame("v-$el", $row[$cols[0]] ?? null, "$table.$cols[0]");
        }
    }

    public function test_sidecar_column_migration_is_idempotent(): void
    {
        $migration = require base_path('packages/ahg-metadata-export/database/migrations/2026_12_07_000001_add_serializer_columns_to_io_sidecars.php');
        $migration->up();
        $migration->up();
        foreach (['ahg_io_dacs' => DacsSerializer::FIELD_MAP, 'ahg_io_rad' => RadSerializer::FIELD_MAP] as $table => $map) {
            foreach ($map as $cols) {
                $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn($table, $cols[0]), "$table.$cols[0]");
            }
        }
    }

    // ---------------------------------------------------------------- helpers

    private function post_(string $std, int $io, array $payload)
    {
        return $this->actingAs($this->staff())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route(self::ROUTES[$std], ['slug' => "h25-fix-$io"]), $payload);
    }

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(): int
    {
        $id = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => "H25-FIX-$id"]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => "Fix $id"]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => "h25-fix-$id"]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);

        return $id;
    }

    private function term(int $taxonomy): int
    {
        $id = $this->obj('QubitTerm');
        DB::table('term')->insert(['id' => $id, 'taxonomy_id' => $taxonomy, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => "Fix term $id"]);

        return $id;
    }

    private function staff(): User
    {
        $id = $this->obj('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'h25f-'.$id, 'email' => "h25f-$id@example.test", 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 101]); // editor
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }
}

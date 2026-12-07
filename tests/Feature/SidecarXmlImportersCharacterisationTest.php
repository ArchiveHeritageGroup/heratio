<?php

/**
 * SidecarXmlImportersCharacterisationTest - pins the preview / commit results
 * and the sidecar rows the DACS and RAD XML importers produce, so their shared
 * parse / match / upsert plumbing can live in one place (private audit H-25)
 * without changing what an import does.
 *
 * Golden: tests/fixtures/sidecar-xml-importers.json (RECORD_SNAPSHOTS=1 to
 * re-record).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgMetadataExport\Services\Exporters\DacsSerializer;
use AhgMetadataExport\Services\Exporters\RadSerializer;
use AhgMetadataExport\Services\Importers\DacsXmlImporter;
use AhgMetadataExport\Services\Importers\RadXmlImporter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SidecarXmlImportersCharacterisationTest extends TestCase
{
    use DatabaseTransactions;

    private array $map = [];

    public static function formats(): array
    {
        return ['dacs' => ['dacs'], 'rad' => ['rad']];
    }

    #[DataProvider('formats')]
    public function test_preview_and_commit(string $fmt): void
    {
        [$importer, $ns, $root, $idEl, $fieldMap, $table] = $fmt === 'dacs'
            ? [new DacsXmlImporter, DacsSerializer::NAMESPACE_URI, 'dacsDescription', 'recordIdentifier', DacsSerializer::FIELD_MAP, 'ahg_io_dacs']
            : [new RadXmlImporter, RadSerializer::NAMESPACE_URI, 'radDescription', 'identifier', RadSerializer::FIELD_MAP, 'ahg_io_rad'];

        $a = $this->io('ioA', 'H25-IMP-A');
        $b = $this->io('ioB', null);
        $c = $this->io('ioC', 'H25-IMP-C');
        DB::table($table)->insert(['information_object_id' => $b, 'created_at' => '2001-01-01 00:00:00', 'updated_at' => '2001-01-01 00:00:00']);

        $fields = function (string $tag) use ($fieldMap) {
            $x = '';
            foreach (array_slice(array_keys($fieldMap), 0, 4) as $el) {
                $x .= "<$el> $el $tag </$el>";
            }

            return $x.'<dateOfDescriptions>2026-01-01</dateOfDescriptions><levelOfDetail>Full</levelOfDetail><emptyOne></emptyOne>';
        };
        $rec = fn (string $id, string $tag, string $extra = '') => "<$root><$idEl>$id</$idEl>".$fields($tag).$extra."</$root>";

        $collection = '<?xml version="1.0"?><collection xmlns="'.$ns.'">'
            .$rec('H25-IMP-A', 'a')
            .$rec('heratio-io-'.$b, 'b')
            .$rec('NO-SUCH-RECORD', 'x', $fmt === 'dacs' ? '<referenceCode>H25-IMP-C</referenceCode>' : '')
            .$rec('', 'blank')
            .'</collection>';
        $bare = '<?xml version="1.0"?><wrapper>'.$rec('H25-IMP-C', 'bare').'</wrapper>';
        $single = '<?xml version="1.0"?>'.$rec('H25-IMP-A', 'single');

        $out = [
            'preview_collection' => $importer->preview($collection),
            'preview_bare' => $importer->preview($bare),
            'preview_single' => $importer->preview($single),
            'preview_malformed' => $importer->preview('<not xml'),
            'preview_empty_root' => $importer->preview('<?xml version="1.0"?><other/>'),
            'commit_collection' => $importer->commit($collection),
            'commit_single_again' => $importer->commit($single),
            // Only columns the installed sidecar actually has, so the write
            // path succeeds: an id-only record, and (DACS) publicationNote.
            'commit_writable' => $importer->commit('<?xml version="1.0"?><collection xmlns="'.$ns.'">'
                ."<$root><$idEl>H25-IMP-C</$idEl></$root>"
                .($fmt === 'dacs' ? "<$root><$idEl>H25-IMP-A</$idEl><publicationNote> PN </publicationNote></$root>" : '')
                .'</collection>'),
        ];
        $out['sidecar'] = DB::table($table)->whereIn('information_object_id', [$a, $b, $c])->orderBy('information_object_id')->get()
            ->map(function ($r) {
                $r = (array) $r;
                unset($r['id']);
                $r['created_at'] = $r['created_at'] === '2001-01-01 00:00:00' ? 'fixture' : ($r['created_at'] ? 'set' : null);
                $r['updated_at'] = $r['updated_at'] === '2001-01-01 00:00:00' ? 'fixture' : ($r['updated_at'] ? 'set' : null);

                return array_filter($r, fn ($v) => $v !== null);
            });

        $this->assertSnapshot($fmt, $this->norm(json_decode(json_encode($out), true)));
    }

    private function io(string $key, ?string $identifier): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => $identifier]);
        $this->map[$id] = $key;

        return $id;
    }

    private function norm($v)
    {
        if (is_array($v)) {
            return array_map(fn ($x) => $this->norm($x), $v);
        }
        if (is_int($v) && isset($this->map[$v])) {
            return '@'.$this->map[$v];
        }
        if (is_string($v)) {
            $v = preg_replace('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', '<ts>', $v);
            foreach ($this->map as $id => $label) {
                $v = preg_replace('/(?<!\d)'.$id.'(?!\d)/', '@'.$label, $v);
            }
        }

        return $v;
    }

    private function assertSnapshot(string $case, $actual): void
    {
        $file = base_path('tests/fixtures/sidecar-xml-importers.json');
        $all = is_file($file) ? json_decode(file_get_contents($file), true) : [];
        if (getenv('RECORD_SNAPSHOTS')) {
            $all[$case] = $actual;
            ksort($all);
            file_put_contents($file, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        }
        $this->assertArrayHasKey($case, $all, "No golden for $case - run with RECORD_SNAPSHOTS=1");
        $this->assertSame($all[$case], $actual, "$case differs from its golden");
    }
}

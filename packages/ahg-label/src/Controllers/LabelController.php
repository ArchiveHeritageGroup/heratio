<?php

/**
 * LabelController - Controller for Heratio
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

namespace AhgLabel\Controllers;

use AhgCore\Services\AclService;
use AhgLabel\Models\LabelTemplate;
use AhgLabel\Services\BarcodeService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class LabelController extends Controller
{
    /**
     * Show label printing page for a single entity identified by slug.
     *
     * Every barcode is drawn here on the server (Code 128 SVG); the page only
     * switches between images it already has, so no identifier is sent to an
     * outside service and the page prints offline.
     */
    public function index(string $slug)
    {
        $culture = app()->getLocale() ?? 'en';

        $objectId = DB::table('slug')->where('slug', $slug)->value('object_id');
        if (! $objectId) {
            abort(404);
        }

        $className = DB::table('object')->where('id', $objectId)->value('class_name');

        // A box has its own label sheet, with its own code.
        if ($className === 'QubitPhysicalObject') {
            return redirect()->route('ahglabel.container.labels', ['ids' => [$objectId]]);
        }

        [$entity, $entityType] = $this->loadEntity((int) $objectId, (string) $className);
        if (! $entity) {
            abort(404);
        }

        [$title, $identifier] = $this->titleAndIdentifier($entity, $entityType, (int) $objectId, $culture);

        $sector = DB::table('display_object_config')->where('object_id', $objectId)->value('object_type') ?: 'archive';
        $barcodeSources = $this->barcodeSources($entity, $entityType, (int) $objectId, $identifier, $title, $slug, $sector);

        $template = LabelTemplate::resolveDefault();
        $preferred = array_unique(array_filter(['assigned', $template?->barcode_source, 'isbn', 'issn', 'barcode', 'accession', 'identifier', 'slug', 'title']));
        $defaultSource = collect($preferred)->first(fn ($k) => ! empty($barcodeSources[$k]['value']));
        $defaultBarcodeData = $defaultSource ? $barcodeSources[$defaultSource]['value'] : '';

        $repositoryName = $entityType === 'information_object' ? $this->repositoryName($entity, $culture) : '';

        // QR: the record's page, or (template choice) the same code as the barcode.
        $qrUrl = ($template?->qr_target === 'identifier' && $defaultBarcodeData !== '') ? $defaultBarcodeData : url('/'.$slug);

        $sectorLabel = [
            'library' => 'Library Item',
            'archive' => 'Archival Record',
            'museum' => 'Museum Object',
            'gallery' => 'Gallery Artwork',
        ][$sector] ?? 'Record';

        $show = [
            'barcode' => (bool) ($template->show_barcode ?? true),
            'qr' => (bool) ($template->show_qr ?? true),
            'title' => (bool) ($template->show_title ?? true),
            'identifier' => (bool) ($template->show_identifier ?? true),
            'repo' => (bool) ($template->show_repository ?? true),
        ];

        // Staff who may edit the record can give it a barcode (e.g. a pre-printed sticker).
        $assignUrl = $entityType === 'information_object' && Route::has('ahgspectrum.barcode-assign.form')
            && AclService::hasPermission(Auth::id(), 'update', (int) $objectId)
            ? route('ahgspectrum.barcode-assign.form', ['slug' => $slug]) : null;

        return view('label::index', compact(
            'slug', 'title', 'identifier', 'entityType', 'objectId', 'barcodeSources', 'defaultSource',
            'defaultBarcodeData', 'repositoryName', 'qrUrl', 'sector', 'sectorLabel', 'template', 'show', 'assignUrl'
        ));
    }

    /** [row, type] for a record, actor or accession; [null, ''] otherwise. */
    private function loadEntity(int $objectId, string $className): array
    {
        $type = match ($className) {
            'QubitActor', 'QubitRepository' => 'actor',
            'QubitAccession' => 'accession',
            default => 'information_object',
        };

        return [DB::table($type)->where('id', $objectId)->first(), $type];
    }

    private function titleAndIdentifier(object $entity, string $entityType, int $objectId, string $culture): array
    {
        return match ($entityType) {
            'actor' => [
                html_entity_decode((string) DB::table('actor_i18n')->where('id', $objectId)->where('culture', $culture)->value('authorized_form_of_name'), ENT_QUOTES, 'UTF-8'),
                (string) ($entity->description_identifier ?? ''),
            ],
            'accession' => [(string) ($entity->identifier ?? ''), (string) ($entity->identifier ?? '')],
            default => [
                html_entity_decode((string) DB::table('information_object_i18n')->where('id', $objectId)->where('culture', $culture)->value('title'), ENT_QUOTES, 'UTF-8'),
                (string) ($entity->identifier ?? ''),
            ],
        };
    }

    /**
     * key => [label, value, img] for every code this entity could carry. The
     * assigned barcode (spectrum barcode table) is listed first: it is the code
     * the scanner already knows the object by.
     */
    private function barcodeSources(object $entity, string $entityType, int $objectId, string $identifier, string $title, string $slug, string &$sector): array
    {
        $sources = [];
        if ($entityType === 'information_object') {
            $sources['assigned'] = ['label' => 'Assigned barcode', 'value' => BarcodeService::assignedFor($objectId)];
            $item = DB::table('library_item')->where('information_object_id', $objectId)->first();
            if ($item && ! empty($item->isbn)) {
                $sector = 'library';
            }
            foreach (['isbn' => 'ISBN', 'issn' => 'ISSN', 'lccn' => 'LCCN', 'openlibrary_id' => 'OpenLibrary ID', 'barcode' => 'Barcode', 'call_number' => 'Call Number'] as $col => $label) {
                $sources[$col === 'openlibrary_id' ? 'openlibrary' : $col] = ['label' => $label, 'value' => $item->{$col} ?? null];
            }
        }
        if ($entityType === 'accession') {
            $sources['accession'] = ['label' => 'Accession Number', 'value' => $entity->identifier ?? null];
        }
        $sources['identifier'] = ['label' => 'Identifier', 'value' => $identifier];
        if ($identifier === '') {
            $sources['slug'] = ['label' => 'Record name in the address', 'value' => $slug];
        }
        $sources['title'] = ['label' => 'Title', 'value' => $title];

        $sources = array_filter($sources, fn ($s) => ! empty($s['value']));
        foreach ($sources as $key => $s) {
            $sources[$key]['img'] = BarcodeService::code128DataUri((string) $s['value']);
        }

        return $sources;
    }

    /** The repository, walking up the tree when the record has none of its own. */
    private function repositoryName(object $entity, string $culture): string
    {
        $repoId = $entity->repository_id ?? null;
        $ancestorId = $entity->parent_id ?? null;
        $maxDepth = 50;
        while (! $repoId && $ancestorId && $ancestorId > 1 && $maxDepth-- > 0) {
            $ancestor = DB::table('information_object')->where('id', $ancestorId)->first(['repository_id', 'parent_id']);
            if (! $ancestor) {
                break;
            }
            $repoId = $ancestor->repository_id;
            $ancestorId = $ancestor->parent_id;
        }

        return $repoId
            ? (string) (DB::table('actor_i18n')->where('id', $repoId)->where('culture', $culture)->value('authorized_form_of_name') ?? '')
            : '';
    }

    /**
     * Generate a label with selected options (POST).
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'slug' => 'required|string|max:255',
            'barcode_source' => 'required|string|max:500',
            'label_size' => 'required|in:200,300,400',
            'show_barcode' => 'sometimes|boolean',
            'show_qr' => 'sometimes|boolean',
            'show_title' => 'sometimes|boolean',
            'show_repo' => 'sometimes|boolean',
        ]);

        // Redirect back to label page with selected options as query params
        return redirect()->route('ahglabel.index', ['slug' => $validated['slug']])
            ->with('label_options', $validated);
    }

    /**
     * Batch print labels for multiple objects (POST).
     */
    public function batchPrint(Request $request)
    {
        $validated = $request->validate([
            'slugs' => 'required|array|min:1|max:100',
            'slugs.*' => 'required|string|max:255',
            'barcode_source' => 'sometimes|string|max:50',
            'label_size' => 'sometimes|in:200,300,400',
            'template_id' => 'sometimes|integer',
            'show_barcode' => 'sometimes|boolean',
            'show_qr' => 'sometimes|boolean',
            'show_title' => 'sometimes|boolean',
            'show_identifier' => 'sometimes|boolean',
            'show_repo' => 'sometimes|boolean',
        ]);

        // #1281: resolve the sheet template (explicit choice, else the default).
        $template = $request->filled('template_id') ? LabelTemplate::find((int) $request->input('template_id')) : null;
        $template = $template ?: LabelTemplate::resolveDefault();
        $source = $validated['barcode_source'] ?? ($template->barcode_source ?? 'identifier');

        $culture = app()->getLocale() ?? 'en';
        $labels = [];
        foreach ($validated['slugs'] as $slug) {
            $label = $this->batchLabel($slug, $source, $template, $culture);
            if ($label !== null) {
                $labels[] = $label;
            }
        }

        $labelSize = $validated['label_size'] ?? '300';
        // Show flags: explicit request value wins, otherwise fall back to the
        // template's flags (#1281), otherwise on.
        $flag = fn (string $req, string $col, bool $default) => $request->has($req) ? $request->boolean($req) : (bool) ($template->{$col} ?? $default);
        $showBarcode = $flag('show_barcode', 'show_barcode', true);
        $showQr = $flag('show_qr', 'show_qr', false);
        $showTitle = $flag('show_title', 'show_title', true);
        $showIdentifier = $flag('show_identifier', 'show_identifier', true);
        $showRepo = $flag('show_repo', 'show_repository', false);

        return view('label::batch', compact(
            'labels', 'labelSize', 'showBarcode', 'showQr', 'showTitle', 'showIdentifier', 'showRepo', 'template'
        ));
    }

    /**
     * One label of a batch, or null for a slug that is not a record, actor or
     * accession. The code is the assigned barcode when there is one, else the
     * template's source, else what BarcodeService prints for the record - so
     * every label scans back on the Scan page.
     */
    private function batchLabel(string $slug, string $source, ?LabelTemplate $template, string $culture): ?array
    {
        $objectId = (int) DB::table('slug')->where('slug', $slug)->value('object_id');
        $className = (string) DB::table('object')->where('id', $objectId)->value('class_name');
        if (! in_array($className, ['QubitInformationObject', 'QubitActor', 'QubitRepository', 'QubitAccession'], true)) {
            return null;
        }

        [$entity, $type] = $this->loadEntity($objectId, $className);
        if (! $entity) {
            return null;
        }
        [$title, $identifier] = $this->titleAndIdentifier($entity, $type, $objectId, $culture);

        $code = $identifier ?: $title;
        if ($type === 'information_object') {
            $item = DB::table('library_item')->where('information_object_id', $objectId)->first();
            $fromSource = match ($source) {
                'isbn' => $item->isbn ?? null,
                'call_number' => $item->call_number ?? null,
                'identifier' => $identifier ?: null,
                default => null,
            };
            $code = BarcodeService::assignedFor($objectId) ?? $fromSource ?? BarcodeService::codeForRecord($objectId) ?? $title;
        }
        if ($source === 'title') {
            $code = $title;
        }

        return [
            'slug' => $slug,
            'title' => $title,
            'identifier' => $identifier,
            'barcodeData' => $code,
            'barcodeImg' => BarcodeService::code128DataUri((string) $code),
            'qrUrl' => ($template?->qr_target === 'identifier' && $code !== '') ? $code : url('/'.$slug),
            'repository' => $type === 'information_object' ? $this->repositoryName($entity, $culture) : '',
        ];
    }
}

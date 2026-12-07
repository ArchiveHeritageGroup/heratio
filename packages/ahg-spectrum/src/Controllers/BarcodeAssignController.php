<?php

/**
 * BarcodeAssignController - give a record a barcode (#123), from a form.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgSpectrum\Controllers;

use AhgCore\Services\AclService;
use AhgSpectrum\Services\SpectrumBarcodeService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Reached from a record's label page. Typical use: scan a pre-printed barcode
 * sticker into the box, save, and the label page then prints that code and the
 * Scan page finds the record by it. Needs update permission on the record.
 */
class BarcodeAssignController extends Controller
{
    public function form(Request $request)
    {
        $record = $this->record((string) $request->query('slug', ''));

        return view('spectrum::barcode-assign', [
            'record' => $record,
            'barcodes' => SpectrumBarcodeService::listForObject((int) $record->id),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'object_id' => 'required|integer|exists:information_object,id',
            'barcode' => 'required|string|max:255',
            'label' => 'nullable|string|max:255',
        ]);

        $objectId = (int) $data['object_id'];
        abort_unless(AclService::hasPermission(Auth::id(), 'update', $objectId), 403);

        try {
            SpectrumBarcodeService::assign($objectId, $data['barcode'], $data['label'] ?? null, Auth::id());
        } catch (\DomainException|\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['barcode' => $e->getMessage()]);
        }

        $slug = DB::table('slug')->where('object_id', $objectId)->value('slug');

        return redirect()->route('ahgspectrum.barcode-assign.form', ['slug' => $slug])
            ->with('success', __('Barcode :code assigned. Labels now print it and the Scan page finds the record by it.', ['code' => trim($data['barcode'])]));
    }

    /** The record behind a slug, if the viewer may update it. */
    private function record(string $slug): object
    {
        $culture = app()->getLocale() ?: 'en';
        $record = DB::table('slug')
            ->join('object', 'object.id', '=', 'slug.object_id')
            ->join('information_object as io', 'io.id', '=', 'slug.object_id')
            ->leftJoin('information_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'io.id')->where('i.culture', $culture))
            ->where('slug.slug', $slug)
            ->where('object.class_name', 'QubitInformationObject')
            ->first(['io.id', 'io.identifier', 'i.title', 'slug.slug']);

        abort_unless($record, 404);
        abort_unless(AclService::hasPermission(Auth::id(), 'update', (int) $record->id), 403);

        return $record;
    }
}

<?php

namespace AhgLabel\Controllers;

use AhgCore\Services\QrCodeService;
use AhgLabel\Services\BarcodeService;
use AhgLabel\Services\ScanService;
use AhgStorageManage\Services\StorageLocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Routing\Controller;
use AhgCore\Support\I18nFallback;

/**
 * Storage containers: what is in a box, and labels to put on it.
 *
 * A QR on a storage label has to resolve to something, and until now there was
 * nowhere for it to go - `physical_object` had an API endpoint and a reporting
 * aggregate, but no page. Scanning a box should answer the question a person
 * standing in front of it actually has: what is in here? So the QR points at
 * the container's holdings list.
 */
class ContainerController extends Controller
{
    /** Relation type linking a container (subject) to a record (object). */
    private const HAS_PHYSICAL_OBJECT = 147;

    private function available(): bool
    {
        return Schema::hasTable('physical_object') && Schema::hasTable('physical_object_i18n');
    }

    /** All containers, with a holdings count so empty boxes are obvious. */
    public function index(Request $request)
    {
        if (! $this->available()) {
            abort(404);
        }

        $culture = app()->getLocale();

        $containers = DB::table('physical_object as p')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n as pi', 'p.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ty', 'p.type_id', $culture))
            ->select('p.id', I18nFallback::col('pi', 'name', 'name'), I18nFallback::col('pi', 'location', 'location'), I18nFallback::col('ty', 'name', 'type_name'))
            ->selectSub(
                DB::table('relation')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('relation.subject_id', 'p.id')
                    ->where('relation.type_id', self::HAS_PHYSICAL_OBJECT),
                'holdings'
            )
            ->orderBy(I18nFallback::col('pi', 'name'))
            ->get();

        return view('label::containers.index', compact('containers'));
    }

    /** One container and the records it holds - what a scanned QR lands on. */
    public function show(int $id)
    {
        if (! $this->available()) {
            abort(404);
        }

        $culture = app()->getLocale();

        $container = DB::table('physical_object as p')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n as pi', 'p.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ty', 'p.type_id', $culture))
            ->where('p.id', $id)
            ->select('p.id', I18nFallback::col('pi', 'name', 'name'), I18nFallback::col('pi', 'location', 'location'), I18nFallback::col('pi', 'description', 'description'), I18nFallback::col('ty', 'name', 'type_name'))
            ->first();

        if (! $container) {
            abort(404);
        }

        // Holdings are ACL-filtered, not merely listed: a box label must not
        // become a way to enumerate records the viewer could not open directly.
        $holdings = DB::table('relation as r')
            ->join('information_object as io', 'io.id', '=', 'r.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->where('r.subject_id', $id)
            ->where('r.type_id', self::HAS_PHYSICAL_OBJECT)
            ->select('io.id', 'io.identifier', I18nFallback::col('ioi', 'title', 'title'), 's.slug')
            ->orderBy('io.identifier')
            ->get()
            ->filter(fn ($h) => \AhgCore\Services\AclService::check((object) ['id' => $h->id], 'read'))
            ->values();

        $qr = QrCodeService::dataUri(url('/admin/storage/container/'.$id), 200);

        return view('label::containers.show', compact('container', 'holdings', 'qr'));
    }

    /** Printable labels for the selected containers. */
    public function print(Request $request)
    {
        if (! $this->available()) {
            abort(404);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'required|integer',
        ]);

        $culture = app()->getLocale();

        $labels = DB::table('physical_object as p')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n as pi', 'p.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ty', 'p.type_id', $culture))
            ->whereIn('p.id', $validated['ids'])
            ->select('p.id', I18nFallback::col('pi', 'name', 'name'), I18nFallback::col('pi', 'location', 'location'), I18nFallback::col('ty', 'name', 'type_name'))
            ->orderBy(I18nFallback::col('pi', 'name'))
            ->get()
            ->map(fn ($c) => [
                'name' => $c->name ?: __('(unnamed)'),
                'lines' => array_filter([$c->type_name, $c->location, __('Container').' #'.$c->id]),
                'code' => $code = BarcodeService::codeForBox((int) $c->id),
                'barcode' => BarcodeService::code128DataUri($code, 0.3, 10),
                'qr' => QrCodeService::dataUri(url('/admin/storage/container/'.$c->id), 120),
            ]);

        return view('label::containers.labels', compact('labels'));
    }

    /**
     * Labels for storage locations (shelves, bays, rooms): the location, and
     * with ?children=1 everything directly under it, so a new rack can be
     * labelled shelf by shelf in one print. The code is LOC-<id>, which the
     * Scan page reads back.
     */
    public function locationLabels(Request $request)
    {
        if (! ScanService::available()) {
            abort(404);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'required|integer',
            'children' => 'sometimes|boolean',
        ]);

        $ids = array_map('intval', $validated['ids']);
        if ($request->boolean('children')) {
            $ids = array_merge($ids, DB::table('ahg_storage_location')->whereIn('parent_id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all());
        }

        $scan = new ScanService(app()->getLocale() ?: 'en');
        $types = new StorageLocationService;
        $labels = DB::table('ahg_storage_location')->whereIn('id', array_unique($ids))->orderBy('level')->orderBy('name')->get()
            ->map(fn ($l) => [
                'name' => $l->name,
                'lines' => array_filter([$l->location_type ? $types->typeLabel($l->location_type) : null, $scan->pathText((int) $l->id)]),
                'code' => $code = BarcodeService::codeForLocation((int) $l->id),
                'barcode' => BarcodeService::code128DataUri($code, 0.3, 10),
                'qr' => QrCodeService::dataUri(url('/storagelocation/'.$l->slug), 120),
            ]);

        return view('label::containers.labels', compact('labels'));
    }
}

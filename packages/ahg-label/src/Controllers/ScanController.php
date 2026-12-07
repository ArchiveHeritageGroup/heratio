<?php

/**
 * ScanController - the barcode scan page: look up, confirm a location, move.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgLabel\Controllers;

use AhgCore\Services\AclService;
use AhgLabel\Services\BarcodeService;
use AhgLabel\Services\ScanService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

/**
 * One input, fed by a USB or Bluetooth scanner (which types the code and
 * presses Enter), by the phone camera, or by hand. Each scan is a plain form
 * post, so it works with no JavaScript at all.
 *
 * The page remembers the last thing scanned (the "subject"). An artwork or box
 * followed by a location, or a location followed by artworks or boxes, is a
 * check: found where the system says gets "Location confirmed" written to its
 * history; found elsewhere is moved there (or only reported, in check-only mode).
 */
class ScanController extends Controller
{
    public function index(Request $request)
    {
        if (! ScanService::available()) {
            abort(404);
        }

        // An old link (/admin/spectrum/barcode/scan?barcode=) lands here with the code.
        $code = trim((string) $request->query('code', $request->query('barcode', '')));
        if ($code !== '') {
            return $this->scan($request->merge(['code' => $code]));
        }

        return view('label::scan', ['mode' => ScanService::MODE_MOVE, 'open' => false, 'camera' => false]);
    }

    public function scan(Request $request)
    {
        if (! ScanService::available()) {
            abort(404);
        }

        $data = $request->validate([
            'code' => 'required|string|max:1000',
            'subject' => ['nullable', 'string', 'regex:/^(record|box|location):\d+$/'],
            'mode' => 'nullable|in:move,check',
        ]);

        $service = new ScanService(app()->getLocale() ?: 'en');
        $view = [
            'code' => $data['code'],
            'mode' => $data['mode'] ?? ScanService::MODE_MOVE,
            'open' => $request->boolean('open'),
            'camera' => $request->boolean('camera'),
        ];

        $hit = BarcodeService::resolve($data['code']);
        if ($hit['type'] === 'many') {
            $matches = array_values(array_filter(array_map(fn ($id) => $this->readable($service->describe(['type' => 'record', 'id' => $id])), $hit['ids'])));

            return view('label::scan', $view + ['matches' => $matches]);
        }

        $item = $this->readable($service->describe($hit));
        if ($item === null) {
            return view('label::scan', $view + ['notFound' => true]);
        }

        $subject = $this->subject($data['subject'] ?? null, $service);
        if ($subject !== null && (($item['kind'] === 'location') xor ($subject['kind'] === 'location'))) {
            return $this->place($service, $view, $item, $subject);
        }

        if ($view['open'] && $item['kind'] === 'record' && $item['url']) {
            return redirect()->away($item['url']);
        }

        return view('label::scan', $view + ['item' => $item, 'subject' => $item]);
    }

    /** A location and a thing, in either order: check it, and move it if asked. */
    private function place(ScanService $service, array $view, array $item, array $subject)
    {
        [$thing, $location] = $item['kind'] === 'location' ? [$subject, $item] : [$item, $subject];

        if (! AclService::hasPermission(Auth::id(), 'update', $thing['kind'] === 'record' ? $thing['id'] : null)) {
            return view('label::scan', $view + ['item' => $item, 'subject' => $item, 'result' => ['status' => 'denied']]);
        }

        $result = $service->place($thing['kind'], $thing['id'], $location['id'], $view['mode']);
        $thing = $service->describe(['type' => $thing['kind'], 'id' => $thing['id']]);

        // Location first: it stays the subject, so a whole shelf can be checked
        // by scanning one item after another.
        $keep = $subject['kind'] === 'location' ? $subject : null;

        return view('label::scan', $view + ['item' => $thing, 'location' => $location, 'subject' => $keep, 'result' => $result]);
    }

    private function subject(?string $key, ScanService $service): ?array
    {
        if ($key === null || $key === '') {
            return null;
        }
        [$kind, $id] = explode(':', $key);

        return $this->readable($service->describe(['type' => $kind, 'id' => (int) $id]));
    }

    /** Records the viewer may not open are treated as not found. */
    private function readable(?array $item): ?array
    {
        if ($item !== null && $item['kind'] === 'record' && ! AclService::check((object) ['id' => $item['id']], 'read')) {
            return null;
        }

        return $item;
    }
}

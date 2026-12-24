<?php

/**
 * MuseumLidoController - LIDO 1.1 export of one museum object (heratio#1829).
 *
 * Kept out of MuseumController so that hotspot does not grow (audit H-26). It
 * extends it only to reuse the same museum service and gates.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgMuseum\Controllers;

class MuseumLidoController extends MuseumController
{
    /**
     * heratio#1829: the object as a LIDO 1.1 record, for exchange with other
     * collections systems and aggregators. Same gates as the object page.
     */
    public function lido(string $slug)
    {
        $museum = $this->service->getBySlug($slug);
        if (! $museum) {
            abort(404);
        }
        if (class_exists(\AhgIcip\Services\IcipAccessService::class)) {
            app(\AhgIcip\Services\IcipAccessService::class)->enforce((int) $museum->id);
        }
        if (! \AhgCore\Services\TermProtocolGate::allowsRecord((int) $museum->id)) {
            abort(404);
        }
        $xml = (new \AhgMuseum\Services\LidoExportService(app()->getLocale()))->export((int) $museum->id);
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($museum->identifier ?: $museum->slug)).'-lido.xml';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }
}

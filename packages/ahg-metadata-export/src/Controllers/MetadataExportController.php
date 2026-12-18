<?php

/**
 * MetadataExportController - Controller for Heratio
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

namespace AhgMetadataExport\Controllers;

use AhgMetadataExport\Services\Exporters\CidocCrmActorSerializer;
use AhgMetadataExport\Services\Exporters\CidocCrmSerializer;
use AhgMetadataExport\Services\Exporters\CidocCrmTermSerializer;
use AhgMetadataExport\Services\Exporters\DacsSerializer;
use AhgMetadataExport\Services\Exporters\DublinCoreQualifiedSerializer;
use AhgMetadataExport\Services\Exporters\ModsSerializer;
use AhgMetadataExport\Services\Exporters\PremisSerializer;
use AhgMetadataExport\Services\Exporters\RadSerializer;
use AhgMetadataExport\Services\Importers\DacsXmlImporter;
use AhgMetadataExport\Services\Importers\RadXmlImporter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class MetadataExportController extends Controller
{
    /**
     * Metadata export dashboard - list available formats.
     */
    public function index()
    {
        $formats = $this->formatList();

        $repositories = DB::table('repository')
            ->join('actor_i18n', function ($join) {
                $join->on('repository.id', '=', 'actor_i18n.id')
                    ->where('actor_i18n.culture', '=', 'en');
            })
            ->select('repository.id', 'actor_i18n.authorized_form_of_name as name')
            ->orderBy('actor_i18n.authorized_form_of_name')
            ->get();

        return view('ahg-metadata-export::index', compact('formats', 'repositories'));
    }

    /**
     * Preview a single record in the selected metadata format.
     */
    public function preview(Request $request, \AhgMetadataExport\Services\ExportPreview $exports)
    {
        $slug = trim((string) $request->query('slug', ''));
        $format = (string) $request->query('format', '');
        $culture = app()->getLocale() ?: 'en';
        $supported = $exports->supports($format);
        $kind = $exports->kind($format);
        $resource = ($supported && $slug !== '') ? $exports->resolve($format, $slug, $culture) : null;
        // The Quick Export tick box sends nothing when it is cleared.
        $includeChildren = $request->boolean('include_children');
        $preview = null;
        $error = null;

        if ($resource) {
            try {
                $preview = $exports->build($format, (int) $resource->id, $culture, $includeChildren);
            } catch (\Throwable $e) {
                report($e);
                $error = __('The record could not be exported in this format.');
            }
            if ($preview !== null && $request->boolean('download')) {
                return new Response($preview, 200, [
                    'Content-Type' => $exports->mimeType($format).'; charset=UTF-8',
                    'Content-Disposition' => 'attachment; filename="'.sprintf('heratio-%s-%d.%s', $format, $resource->id, $exports->extension($format)).'"',
                ]);
            }
        } elseif ($supported && $slug !== '') {
            $error = __('Nothing with that slug can be exported in this format.');
        }

        $formats = $this->formatList();
        $formatName = $formats[$format]['name'] ?? $format;
        $mimeType = $exports->mimeType($format);

        return view('ahg-metadata-export::preview', compact('slug', 'format', 'formats', 'includeChildren', 'formatName', 'supported', 'kind', 'resource', 'preview', 'error', 'mimeType'));
    }

    /** Export formats offered on the export page, keyed by format code. */
    private function formatList(): array
    {
        return [
            'dc' => ['name' => 'Dublin Core (RDF/XML)', 'icon' => 'bi-file-earmark-code'],
            'dcterms' => ['name' => 'Dublin Core Qualified (dcterms)', 'icon' => 'bi-file-earmark-code'],
            'mods' => ['name' => 'MODS (XML)', 'icon' => 'bi-file-earmark-code'],
            'rad' => ['name' => 'RAD (Canadian) XML', 'icon' => 'bi-file-earmark-code'],
            'dacs' => ['name' => 'DACS (US) XML', 'icon' => 'bi-file-earmark-code'],
            'ead' => ['name' => 'EAD 2002 (XML)', 'icon' => 'bi-file-earmark-code'],
            'eac' => ['name' => 'EAC-CPF (XML)', 'icon' => 'bi-file-earmark-code'],
            'eac2' => ['name' => 'EAC-CPF 2.0 (XML)', 'icon' => 'bi-file-earmark-code'],
            'eac-f' => ['name' => 'EAC-F Functions (XML)', 'icon' => 'bi-file-earmark-code'],
            'eag' => ['name' => 'EAG 3.0 (XML)', 'icon' => 'bi-file-earmark-code'],
            'json-ld' => ['name' => 'JSON-LD', 'icon' => 'bi-braces'],
            'turtle' => ['name' => 'Turtle (TTL)', 'icon' => 'bi-file-earmark-text'],
            'ntriples' => ['name' => 'N-Triples', 'icon' => 'bi-file-earmark-text'],
            'cidoc-crm' => ['name' => 'CIDOC-CRM (Turtle / RDF/XML)', 'icon' => 'bi-diagram-3'],
            'premis' => ['name' => 'PREMIS 3.0 (Preservation XML)', 'icon' => 'bi-shield-check'],
        ];
    }


    /**
     * Bulk export page.
     */
    public function bulk(Request $request)
    {
        $format = $request->query('format', 'dc');
        $formatInfo = ['name' => strtoupper($format)];

        $repositories = DB::table('repository')
            ->join('actor_i18n', function ($join) {
                $join->on('repository.id', '=', 'actor_i18n.id')
                    ->where('actor_i18n.culture', '=', 'en');
            })
            ->select('repository.id', 'actor_i18n.authorized_form_of_name as authorizedFormOfName', 'repository.id')
            ->orderBy('actor_i18n.authorized_form_of_name')
            ->get();

        return view('ahg-metadata-export::bulk', compact('format', 'formatInfo', 'repositories'));
    }

    /**
     * Run a bulk export submitted from the bulk page (POST, CSRF-checked,
     * admin only). EAG 3.0 writes the selected repository, EAC-F writes every
     * ISDF function (functions are not held by a repository). Each record is
     * one XML file inside the ZIP. Other formats have no bulk writer here yet,
     * so the page says so instead of failing.
     */
    public function bulkExport(Request $request)
    {
        $format = (string) $request->input('format', $request->query('format', ''));
        $culture = app()->getLocale() ?: 'en';

        if (! in_array($format, ['eag', 'eac-f'], true)) {
            return redirect()->route('ahgmetadataexport.bulk', ['format' => $format])
                ->with('error', __('Bulk download is available for EAG and EAC-F. Use the single-record download for this format.'));
        }

        $files = [];
        if ($format === 'eag') {
            $request->validate(['repository_id' => 'required|integer|exists:repository,id']);
            $id = (int) $request->input('repository_id');
            $files["eag-{$id}.xml"] = (new \AhgMetadataExport\Services\Exporters\EagSerializer())->serializeRepository($id, $culture);
        } else {
            $serializer = new \AhgMetadataExport\Services\Exporters\EacFSerializer();
            foreach (DB::table('function_object')->orderBy('id')->pluck('id') as $id) {
                $files["eac-f-{$id}.xml"] = $serializer->serializeFunction((int) $id, $culture);
            }
        }

        if ($files === []) {
            return redirect()->route('ahgmetadataexport.bulk', ['format' => $format])
                ->with('error', __('There are no records to export.'));
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'heratio-bulk-');
        $zip = new \ZipArchive();
        $zip->open($zipPath, \ZipArchive::OVERWRITE);
        foreach ($files as $name => $xml) {
            $zip->addFromString($name, $xml);
        }
        $zip->close();

        return response()->download($zipPath, sprintf('heratio-%s-%s.zip', $format, date('Ymd-His')), [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Download a single information_object in DC qualified / MODS / RAD /
     * DACS XML. The four endpoints share this dispatcher so the view
     * layer only needs one named route + format param. #662 Phase 3.
     */
    public function downloadStandard(Request $request, string $format)
    {
        $ioId = (int) $request->query('io', 0);
        $culture = (string) $request->query('culture', app()->getLocale() ?: 'en');
        if ($ioId < 1) {
            abort(400, 'Missing io parameter');
        }

        $xml = match ($format) {
            'dcterms' => (new DublinCoreQualifiedSerializer())->serializeRecord($ioId, $culture),
            'mods' => '<?xml version="1.0" encoding="UTF-8"?>'."\n".(new ModsSerializer())->serializeRecord($ioId, $culture),
            'rad' => '<?xml version="1.0" encoding="UTF-8"?>'."\n".(new RadSerializer())->serializeRecord($ioId, $culture),
            'dacs' => '<?xml version="1.0" encoding="UTF-8"?>'."\n".(new DacsSerializer())->serializeRecord($ioId, $culture),
            default => null,
        };

        if ($xml === null || $xml === '') {
            abort(404, 'No record produced for format '.$format);
        }

        $filename = sprintf('heratio-%s-%d.xml', $format, $ioId);

        return new Response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Download a single information_object plus its digital object(s) as a
     * PREMIS 3.0 (Library of Congress) preservation-metadata XML document.
     * Twin to downloadStandard / downloadCidocCrm: ?io=NNN required, optional
     * ?culture=. The serialiser emits premis:object (fixity / size / format /
     * originalName) per digital_object, premis:event rows for recorded
     * preservation events, and premis:agent rows for the responsible systems.
     * A .xml path variant is exposed via the same handler.
     *
     * Advances issue #1197 (unified metadata) and the digital preservation
     * epics #1244 / #1243. Read-only: delegates to PremisSerializer which
     * never writes the database. Lives under /admin/metadata-export so the IO
     * slug catch-all in ahg-information-object-manage cannot intercept it.
     */
    public function downloadPremis(Request $request, ?string $ext = null)
    {
        $ioId = (int) $request->query('io', 0);
        $culture = (string) $request->query('culture', app()->getLocale() ?: 'en');
        if ($ioId < 1) {
            abort(400, 'Missing io parameter');
        }

        // Operator endpoint (web+auth middleware): emit even unpublished
        // records for staff review. publicOnly stays false here; the
        // serializer's published-records gate is reserved for any future
        // unauthenticated preservation-metadata surface.
        $xml = (new PremisSerializer())->serializeRecord($ioId, $culture, false);

        if ($xml === '') {
            abort(404, 'No record produced for PREMIS export');
        }

        $filename = sprintf('heratio-premis-%d.xml', $ioId);

        return new Response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Download a single information_object as a CIDOC-CRM (ISO 21127) RDF
     * document. Twin to downloadStandard but RDF rather than XML-envelope:
     * the graph is emitted as Turtle (default) or RDF/XML depending on the
     * ?rdf format hint (ttl | rdf | rdfxml), and the ahgmetadataexport.cidoc
     * route exposes a .ttl / .rdf path variant via the same handler.
     *
     * Part of issue #1197 (unified G/L/A/M knowledge graph). Read-only:
     * delegates to CidocCrmSerializer which never writes the database.
     */
    /**
     * Download a single record as RiC-O (Records in Contexts) RDF (#1425 A2).
     * Mirrors downloadCidocCrm's format negotiation: Turtle by default, RDF/XML
     * via ?rdf=rdf or the .rdf/.xml path extension; ?io=NNN required.
     *
     * Reuses the ahg/ric engine (RicSerializationService) - the JSON-LD from
     * serializeRecord() is rendered to Turtle or RDF/XML by the same static
     * serialisers the OAI `rico` prefix uses. Guarded: 404 when the engine is
     * absent, so this endpoint degrades cleanly on a minimal install.
     */
    public function downloadRic(Request $request, ?string $ext = null)
    {
        if (! class_exists(\AhgRic\Services\RicSerializationService::class)) {
            abort(404, 'RiC-O export requires the ahg/ric engine.');
        }

        $ioId = (int) $request->query('io', 0);
        if ($ioId < 1) {
            abort(400, 'Missing io parameter');
        }

        $hint = strtolower((string) ($ext ?: $request->query('rdf', 'ttl')));
        $isRdfXml = in_array($hint, ['rdf', 'rdfxml', 'rdf+xml', 'xml'], true);
        $isJsonLd = in_array($hint, ['jsonld', 'json', 'ld+json'], true);

        try {
            $jsonLd = app(\AhgRic\Services\RicSerializationService::class)->serializeRecord($ioId);
        } catch (\Throwable $e) {
            $jsonLd = null;
        }
        if (! is_array($jsonLd) || isset($jsonLd['error']) || empty($jsonLd['@id'])) {
            abort(404, 'No record produced for RiC-O export');
        }

        if ($isJsonLd) {
            $body = json_encode($jsonLd, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $contentType = 'application/ld+json; charset=UTF-8';
            $filename = sprintf('heratio-ric-%d.jsonld', $ioId);
        } elseif ($isRdfXml) {
            $body = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                .\AhgRic\Services\RicSerializationService::toRdfXml($jsonLd);
            $contentType = 'application/rdf+xml; charset=UTF-8';
            $filename = sprintf('heratio-ric-%d.rdf', $ioId);
        } else {
            $body = \AhgRic\Services\RicSerializationService::toTurtle($jsonLd);
            $contentType = 'text/turtle; charset=UTF-8';
            $filename = sprintf('heratio-ric-%d.ttl', $ioId);
        }

        if (trim((string) $body) === '') {
            abort(404, 'No record produced for RiC-O export');
        }

        return new Response($body, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function downloadCidocCrm(Request $request, ?string $ext = null)
    {
        $ioId = (int) $request->query('io', 0);
        $culture = (string) $request->query('culture', app()->getLocale() ?: 'en');
        if ($ioId < 1) {
            abort(400, 'Missing io parameter');
        }

        // Format precedence: path extension (.ttl/.rdf) > ?rdf= query > default ttl.
        $hint = strtolower((string) ($ext ?: $request->query('rdf', 'ttl')));
        $isRdfXml = in_array($hint, ['rdf', 'rdfxml', 'rdf+xml', 'xml'], true);

        $format = $isRdfXml ? CidocCrmSerializer::FORMAT_RDFXML : CidocCrmSerializer::FORMAT_TURTLE;

        // Operator endpoint (web+auth middleware) - emit even unpublished
        // records for staff review. publicOnly stays false here; the
        // serializer's published-records gate is reserved for any future
        // unauthenticated Linked Data surface.
        $body = (new CidocCrmSerializer())->serializeRecord($ioId, $culture, $format, false);

        if ($body === '') {
            abort(404, 'No record produced for CIDOC-CRM export');
        }

        if ($isRdfXml) {
            $contentType = 'application/rdf+xml; charset=UTF-8';
            $filename = sprintf('heratio-cidoc-crm-%d.rdf', $ioId);
        } else {
            $contentType = 'text/turtle; charset=UTF-8';
            $filename = sprintf('heratio-cidoc-crm-%d.ttl', $ioId);
        }

        return new Response($body, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Download a single actor as a CIDOC-CRM (ISO 21127) RDF document. Sibling
     * to downloadCidocCrm, mirroring its format negotiation exactly: Turtle by
     * default, RDF/XML when ?rdf=rdf or via the .rdf path extension; ?actor=NNN
     * required.
     *
     * Part of issue #1197 (unified G/L/A/M knowledge graph). Read-only:
     * delegates to CidocCrmActorSerializer which never writes the database.
     */
    public function downloadCidocCrmActor(Request $request, ?string $ext = null)
    {
        $actorId = (int) $request->query('actor', 0);
        $culture = (string) $request->query('culture', app()->getLocale() ?: 'en');
        if ($actorId < 1) {
            abort(400, 'Missing actor parameter');
        }

        $hint = strtolower((string) ($ext ?: $request->query('rdf', 'ttl')));
        $isRdfXml = in_array($hint, ['rdf', 'rdfxml', 'rdf+xml', 'xml'], true);
        $format = $isRdfXml ? CidocCrmActorSerializer::FORMAT_RDFXML : CidocCrmActorSerializer::FORMAT_TURTLE;

        // Operator endpoint (web+auth): publicOnly stays false so the linked
        // produced-record list includes drafts for staff review. The gate is
        // reserved for any future unauthenticated Linked Data surface.
        $body = (new CidocCrmActorSerializer())->serializeActor($actorId, $culture, $format, false);

        if ($body === '') {
            abort(404, 'No actor produced for CIDOC-CRM export');
        }

        if ($isRdfXml) {
            $contentType = 'application/rdf+xml; charset=UTF-8';
            $filename = sprintf('heratio-cidoc-crm-actor-%d.rdf', $actorId);
        } else {
            $contentType = 'text/turtle; charset=UTF-8';
            $filename = sprintf('heratio-cidoc-crm-actor-%d.ttl', $actorId);
        }

        return new Response($body, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Download a single term (subject / genre / place) as a CIDOC-CRM
     * (ISO 21127) RDF document. Sibling to downloadCidocCrm, mirroring its
     * format negotiation exactly: Turtle by default, RDF/XML when ?rdf=rdf or
     * via the .rdf path extension; ?term=NNN required. Place terms serialise as
     * E53 Place, every other taxonomy as E55 Type.
     *
     * Part of issue #1197 (unified G/L/A/M knowledge graph). Read-only:
     * delegates to CidocCrmTermSerializer which never writes the database.
     */
    public function downloadCidocCrmTerm(Request $request, ?string $ext = null)
    {
        $termId = (int) $request->query('term', 0);
        $culture = (string) $request->query('culture', app()->getLocale() ?: 'en');
        if ($termId < 1) {
            abort(400, 'Missing term parameter');
        }

        $hint = strtolower((string) ($ext ?: $request->query('rdf', 'ttl')));
        $isRdfXml = in_array($hint, ['rdf', 'rdfxml', 'rdf+xml', 'xml'], true);
        $format = $isRdfXml ? CidocCrmTermSerializer::FORMAT_RDFXML : CidocCrmTermSerializer::FORMAT_TURTLE;

        $body = (new CidocCrmTermSerializer())->serializeTerm($termId, $culture, $format, false);

        if ($body === '') {
            abort(404, 'No term produced for CIDOC-CRM export');
        }

        if ($isRdfXml) {
            $contentType = 'application/rdf+xml; charset=UTF-8';
            $filename = sprintf('heratio-cidoc-crm-term-%d.rdf', $termId);
        } else {
            $contentType = 'text/turtle; charset=UTF-8';
            $filename = sprintf('heratio-cidoc-crm-term-%d.ttl', $termId);
        }

        return new Response($body, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Two-phase XML import for the per-standard sidecar tables. format =
     * "rad" or "dacs". Use ?dryRun=1 (default) for preview, dryRun=0 to
     * commit. Operators authenticate via the route's web+auth middleware.
     */
    public function importStandard(Request $request, string $format)
    {
        if (! in_array($format, ['rad', 'dacs'], true)) {
            abort(404);
        }

        $xml = '';
        if ($request->hasFile('xml_file')) {
            $xml = (string) file_get_contents($request->file('xml_file')->getRealPath());
        } elseif ($request->filled('xml')) {
            $xml = (string) $request->input('xml');
        }
        if ($xml === '') {
            return response()->json(['error' => 'No XML payload supplied'], 422);
        }

        $culture = (string) $request->input('culture', app()->getLocale() ?: 'en');
        $write = $request->input('dryRun') === '0' || $request->input('dryRun') === 0 || $request->boolean('commit');

        $importer = $format === 'rad' ? new RadXmlImporter() : new DacsXmlImporter();
        $results = $write ? $importer->commit($xml, $culture) : $importer->preview($xml, $culture);

        return response()->json([
            'format' => $format,
            'committed' => $write,
            'records' => $results,
        ]);
    }
}

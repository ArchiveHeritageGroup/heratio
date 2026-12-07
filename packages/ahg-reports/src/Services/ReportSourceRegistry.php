<?php

/**
 * ReportSourceRegistry - the data sources the Report Builder can query.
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

namespace AhgReports\Services;

use AhgCore\Constants\TermId;
use AhgCore\Support\I18nFallback;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Each source is a fixed base query plus a curated list of columns. A report
 * definition names columns by key only, so a saved report can never reach a
 * table or column that is not listed here (no free SQL, no password hashes,
 * no internal ids unless the "Internal ID" column is chosen).
 *
 * A column is [label, SQL expression, type, optional dropdown taxonomy]. The
 * expression is trusted code; user input only ever reaches the query as a
 * bound value. Types: text, longtext, number, money, date, datetime, bool,
 * url. A dropdown column stores a code and is shown with the Dropdown
 * Manager label.
 *
 * `record` names the information-object id column of a row, when there is
 * one: the runner drops records the user may not read and records under
 * embargo, ICIP protocol, security classification, ODRL prohibition or in
 * another tenant (AclService + DisclosureGate). `tenant` names a plain
 * repository_id column (loans), filtered to the active tenant.
 */
final class ReportSourceRegistry
{
    /** Sources offered in the builder, in display order: key => [label, description]. */
    public static function options(): array
    {
        return [
            'gallery_artwork' => [__('Gallery artworks'), __('Artworks in the gallery collection, with artist, medium and current valuation')],
            'museum_object' => [__('Museum objects'), __('Objects in the museum collection')],
            'archival_description' => [__('Archival descriptions'), __('Fonds, series, files and items')],
            'accession' => [__('Accessions'), __('Accession records')],
            'loan' => [__('Loans'), __('Incoming and outgoing loans')],
            'valuation' => [__('Valuations'), __('Valuations of artworks and objects')],
            'exhibition' => [__('Exhibitions'), __('Exhibitions and their venues')],
        ];
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::options());
    }

    /**
     * The full definition of one source for a culture, or null.
     *
     * @return array{label:string, base:\Closure, record:?string, tenant:?string, columns:array, defaults:array, sort:string}|null
     */
    public static function get(string $key, ?string $culture = null): ?array
    {
        if (! self::has($key)) {
            return null;
        }
        $culture ??= (string) app()->getLocale();
        $def = (new self($culture))->{self::camel($key)}();
        $def['label'] = self::options()[$key][0];

        return $def;
    }

    private static function camel(string $key): string
    {
        return lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $key))));
    }

    private function __construct(private string $culture)
    {
    }

    // ── Sources ─────────────────────────────────────────────────────

    private function galleryArtwork(): array
    {
        $cur = '(SELECT %s FROM gallery_valuation v WHERE v.object_id = io.id AND v.is_current = 1 ORDER BY v.valuation_date DESC, v.id DESC LIMIT 1)';

        return [
            'base' => fn (): Builder => $this->sectorObjects('gallery'),
            'record' => 'io.id',
            'tenant' => null,
            'columns' => [
                'identifier' => [__('Identifier'), 'io.identifier', 'text'],
                'title' => [__('Title'), I18nFallback::sql('i18n', 'title'), 'text'],
                'artist' => [__('Artist'), "COALESCE(NULLIF(mm.creator_display, ''), mm.creator_identity)", 'text'],
                'date' => [__('Date'), 'mm.creation_date_display', 'text'],
                'work_type' => [__('Work type'), 'mm.work_type', 'text'],
                'medium' => [__('Medium'), "COALESCE(NULLIF(mm.materials_display, ''), mm.materials)", 'text'],
                'dimensions' => [__('Dimensions'), "COALESCE(NULLIF(mm.dimensions_display, ''), mm.dimensions)", 'text'],
                'credit_line' => [__('Credit line'), 'mm.credit_line', 'text'],
                'location' => [__('Location'), "COALESCE(NULLIF(mm.location_within_repository, ''), mm.current_location)", 'text'],
                'condition' => [__('Condition'), "COALESCE(NULLIF(mm.condition_summary, ''), mm.condition_term)", 'text'],
                'value' => [__('Current value'), sprintf($cur, 'v.value_amount'), 'money'],
                'currency' => [__('Currency'), sprintf($cur, 'v.currency'), 'text'],
                'valuation_type' => [__('Valuation type'), sprintf($cur, 'v.valuation_type'), 'text', 'gallery_valuation_type'],
                'valuation_date' => [__('Valuation date'), sprintf($cur, 'v.valuation_date'), 'date'],
                'valuer' => [__('Valuer'), sprintf($cur, 'v.appraiser_name'), 'text'],
                'publication_status' => [__('Publication status'), $this->publicationStatus(), 'text'],
                'url' => [__('Link'), $this->link('/gallery/'), 'url'],
                'created' => [__('Created'), 'obj.created_at', 'datetime'],
                'updated' => [__('Updated'), 'obj.updated_at', 'datetime'],
                'id' => [__('Internal ID'), 'io.id', 'number'],
            ],
            'defaults' => ['identifier', 'title', 'artist', 'date', 'medium', 'value', 'currency'],
            'sort' => 'title',
        ];
    }

    private function museumObject(): array
    {
        return [
            'base' => fn (): Builder => $this->sectorObjects('museum'),
            'record' => 'io.id',
            'tenant' => null,
            'columns' => [
                'identifier' => [__('Identifier'), 'io.identifier', 'text'],
                'title' => [__('Title'), I18nFallback::sql('i18n', 'title'), 'text'],
                'object_name' => [__('Object name'), "COALESCE(NULLIF(mm.object_type, ''), mm.work_type)", 'text'],
                'classification' => [__('Classification'), 'mm.classification', 'text'],
                'maker' => [__('Maker'), "COALESCE(NULLIF(mm.creator_display, ''), mm.creator_identity)", 'text'],
                'date' => [__('Date'), 'mm.creation_date_display', 'text'],
                'materials' => [__('Materials'), "COALESCE(NULLIF(mm.materials_display, ''), mm.materials)", 'text'],
                'techniques' => [__('Techniques'), 'mm.techniques', 'text'],
                'dimensions' => [__('Dimensions'), "COALESCE(NULLIF(mm.dimensions_display, ''), mm.dimensions)", 'text'],
                'culture' => [__('Culture or group'), "COALESCE(NULLIF(mm.cultural_context, ''), mm.cultural_group)", 'text'],
                'period' => [__('Period or style'), "COALESCE(NULLIF(mm.style_period, ''), mm.period)", 'text'],
                'provenance' => [__('Provenance'), "COALESCE(NULLIF(mm.provenance_text, ''), mm.provenance)", 'longtext'],
                'condition' => [__('Condition'), "COALESCE(NULLIF(mm.condition_summary, ''), mm.condition_term)", 'text'],
                'location' => [__('Location'), "COALESCE(NULLIF(mm.location_within_repository, ''), mm.current_location)", 'text'],
                'credit_line' => [__('Credit line'), 'mm.credit_line', 'text'],
                'legal_status' => [__('Legal status'), 'mm.legal_status', 'text'],
                'publication_status' => [__('Publication status'), $this->publicationStatus(), 'text'],
                'url' => [__('Link'), $this->link('/museum/'), 'url'],
                'created' => [__('Created'), 'obj.created_at', 'datetime'],
                'updated' => [__('Updated'), 'obj.updated_at', 'datetime'],
                'id' => [__('Internal ID'), 'io.id', 'number'],
            ],
            'defaults' => ['identifier', 'title', 'object_name', 'maker', 'date', 'materials'],
            'sort' => 'identifier',
        ];
    }

    private function archivalDescription(): array
    {
        return [
            'base' => function (): Builder {
                $q = DB::table('information_object as io')
                    ->join('object as obj', 'io.id', '=', 'obj.id')
                    ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
                    ->where('io.id', '!=', 1)
                    // Museum, gallery, library and DAM records have their own sources.
                    ->whereNotExists(fn ($s) => $s->select(DB::raw(1))->from('display_object_config as doc')
                        ->whereColumn('doc.object_id', 'io.id')->whereIn('doc.object_type', ['museum', 'gallery', 'library', 'dam']));
                I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $this->culture);

                return $q;
            },
            'record' => 'io.id',
            'tenant' => null,
            'columns' => [
                'identifier' => [__('Identifier'), 'io.identifier', 'text'],
                'title' => [__('Title'), I18nFallback::sql('i18n', 'title'), 'text'],
                'level' => [__('Level of description'), $this->termName('io.level_of_description_id'), 'text'],
                'repository' => [__('Repository'), $this->actorName('io.repository_id'), 'text'],
                'dates' => [__('Dates of creation'), '(SELECT COALESCE(ei.date, CONCAT_WS(\' - \', e.start_date, e.end_date)) FROM event e LEFT JOIN event_i18n ei ON ei.id = e.id AND ei.culture = '.$this->q($this->culture).' WHERE e.object_id = io.id AND e.type_id = '.TermId::EVENT_TYPE_CREATION.' ORDER BY e.id LIMIT 1)', 'text'],
                'extent' => [__('Extent and medium'), I18nFallback::sql('i18n', 'extent_and_medium'), 'longtext'],
                'scope' => [__('Scope and content'), I18nFallback::sql('i18n', 'scope_and_content'), 'longtext'],
                'access_conditions' => [__('Conditions of access'), I18nFallback::sql('i18n', 'access_conditions'), 'longtext'],
                'publication_status' => [__('Publication status'), $this->publicationStatus(), 'text'],
                'url' => [__('Link'), $this->link('/'), 'url'],
                'created' => [__('Created'), 'obj.created_at', 'datetime'],
                'updated' => [__('Updated'), 'obj.updated_at', 'datetime'],
                'id' => [__('Internal ID'), 'io.id', 'number'],
            ],
            'defaults' => ['identifier', 'title', 'level', 'dates', 'publication_status'],
            'sort' => 'identifier',
        ];
    }

    private function accession(): array
    {
        return [
            'base' => function (): Builder {
                $q = DB::table('accession as a');
                I18nFallback::join($q, 'accession_i18n as i18n', 'a.id', $this->culture);

                return $q;
            },
            'record' => null,
            'tenant' => null,
            'columns' => [
                'identifier' => [__('Accession number'), 'a.identifier', 'text'],
                'title' => [__('Title'), I18nFallback::sql('i18n', 'title'), 'text'],
                'date' => [__('Accession date'), 'a.date', 'date'],
                'acquisition_type' => [__('Acquisition type'), $this->termName('a.acquisition_type_id'), 'text'],
                'resource_type' => [__('Resource type'), $this->termName('a.resource_type_id'), 'text'],
                'processing_status' => [__('Processing status'), $this->termName('a.processing_status_id'), 'text'],
                'processing_priority' => [__('Processing priority'), $this->termName('a.processing_priority_id'), 'text'],
                'source' => [__('Source of acquisition'), I18nFallback::sql('i18n', 'source_of_acquisition'), 'longtext'],
                'extent' => [__('Received extent'), I18nFallback::sql('i18n', 'received_extent_units'), 'longtext'],
                'scope' => [__('Scope and content'), I18nFallback::sql('i18n', 'scope_and_content'), 'longtext'],
                'location' => [__('Location information'), I18nFallback::sql('i18n', 'location_information'), 'longtext'],
                'created' => [__('Created'), 'a.created_at', 'datetime'],
                'updated' => [__('Updated'), 'a.updated_at', 'datetime'],
                'id' => [__('Internal ID'), 'a.id', 'number'],
            ],
            'defaults' => ['identifier', 'title', 'date', 'acquisition_type', 'processing_status'],
            'sort' => 'date',
        ];
    }

    private function loan(): array
    {
        return [
            'base' => fn (): Builder => DB::table('ahg_loan as l'),
            'record' => null,
            'tenant' => 'l.repository_id',
            'columns' => [
                'loan_number' => [__('Loan number'), 'l.loan_number', 'text'],
                'loan_type' => [__('Direction'), 'l.loan_type', 'text', 'loan_type'],
                'sector' => [__('Sector'), 'l.sector', 'text', 'loan_sector'],
                'title' => [__('Title'), 'l.title', 'text'],
                'partner' => [__('Partner institution'), 'l.partner_institution', 'text'],
                'contact' => [__('Partner contact'), 'l.partner_contact_name', 'text'],
                'purpose' => [__('Purpose'), 'l.purpose', 'text', 'loan_purpose'],
                'status' => [__('Status'), 'l.status', 'text', 'loan_status'],
                'request_date' => [__('Request date'), 'l.request_date', 'date'],
                'start_date' => [__('Start date'), 'l.start_date', 'date'],
                'end_date' => [__('End date'), 'l.end_date', 'date'],
                'return_date' => [__('Return date'), 'l.return_date', 'date'],
                'insurance_value' => [__('Insurance value'), 'l.insurance_value', 'money'],
                'insurance_currency' => [__('Insurance currency'), 'l.insurance_currency', 'text'],
                'loan_fee' => [__('Loan fee'), 'l.loan_fee', 'money'],
                'object_count' => [__('Objects'), '(SELECT COUNT(*) FROM ahg_loan_object lo WHERE lo.loan_id = l.id)', 'number'],
                'objects' => [__('Object titles'), "(SELECT GROUP_CONCAT(lo.object_title ORDER BY lo.id SEPARATOR '; ') FROM ahg_loan_object lo WHERE lo.loan_id = l.id)", 'longtext'],
                'exhibition' => [__('Exhibition'), '(SELECT ex.title FROM exhibition ex WHERE ex.id = l.exhibition_id)', 'text'],
                'created' => [__('Created'), 'l.created_at', 'datetime'],
                'id' => [__('Internal ID'), 'l.id', 'number'],
            ],
            'defaults' => ['loan_number', 'loan_type', 'title', 'partner', 'status', 'start_date', 'end_date'],
            'sort' => 'loan_number',
        ];
    }

    private function valuation(): array
    {
        return [
            'base' => function (): Builder {
                $q = DB::table('gallery_valuation as gv')
                    ->join('information_object as io', 'io.id', '=', 'gv.object_id')
                    ->leftJoin('museum_metadata as mm', 'mm.object_id', '=', 'io.id');
                I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $this->culture);

                return $q;
            },
            'record' => 'gv.object_id',
            'tenant' => null,
            'columns' => [
                'identifier' => [__('Object identifier'), 'io.identifier', 'text'],
                'title' => [__('Object title'), I18nFallback::sql('i18n', 'title'), 'text'],
                'artist' => [__('Artist or maker'), "COALESCE(NULLIF(mm.creator_display, ''), mm.creator_identity)", 'text'],
                'valuation_type' => [__('Valuation type'), 'gv.valuation_type', 'text', 'gallery_valuation_type'],
                'value' => [__('Value'), 'gv.value_amount', 'money'],
                'currency' => [__('Currency'), 'gv.currency', 'text'],
                'valuation_date' => [__('Valuation date'), 'gv.valuation_date', 'date'],
                'valid_until' => [__('Valid until'), 'gv.valid_until', 'date'],
                'valuer' => [__('Valuer'), 'gv.appraiser_name', 'text'],
                'organisation' => [__('Valuer organisation'), 'gv.appraiser_organization', 'text'],
                'current' => [__('Current'), 'gv.is_current', 'bool'],
                'methodology' => [__('Methodology'), 'gv.methodology', 'longtext'],
                'notes' => [__('Notes'), 'gv.notes', 'longtext'],
                'created' => [__('Created'), 'gv.created_at', 'datetime'],
                'id' => [__('Internal ID'), 'gv.id', 'number'],
            ],
            'defaults' => ['identifier', 'title', 'valuation_type', 'value', 'currency', 'valuation_date', 'current'],
            'sort' => 'valuation_date',
        ];
    }

    private function exhibition(): array
    {
        return [
            'base' => fn (): Builder => DB::table('exhibition as e')->leftJoin('exhibition_venue as ev', 'ev.id', '=', 'e.venue_id'),
            'record' => null,
            'tenant' => null,
            'columns' => [
                'title' => [__('Title'), 'e.title', 'text'],
                'subtitle' => [__('Subtitle'), 'e.subtitle', 'text'],
                'type' => [__('Type'), 'e.exhibition_type', 'text', 'exhibition_type'],
                'status' => [__('Status'), 'e.status', 'text', 'exhibition_status'],
                'opening_date' => [__('Opening date'), 'e.opening_date', 'date'],
                'closing_date' => [__('Closing date'), 'e.closing_date', 'date'],
                'venue' => [__('Venue'), 'COALESCE(ev.name, e.venue_name)', 'text'],
                'city' => [__('City'), 'COALESCE(ev.city, e.venue_city)', 'text'],
                'object_count' => [__('Objects'), '(SELECT COUNT(*) FROM exhibition_object eo WHERE eo.exhibition_id = e.id AND eo.withdrawn_at IS NULL)', 'number'],
                'expected_visitors' => [__('Expected visitors'), 'e.expected_visitors', 'number'],
                'actual_visitors' => [__('Actual visitors'), 'e.actual_visitors', 'number'],
                'budget' => [__('Budget'), 'e.budget_amount', 'money'],
                'budget_currency' => [__('Budget currency'), 'e.budget_currency', 'text'],
                'actual_cost' => [__('Actual cost'), 'e.actual_cost', 'money'],
                'insurance_value' => [__('Insurance value'), 'e.total_insurance_value', 'money'],
                'id' => [__('Internal ID'), 'e.id', 'number'],
            ],
            'defaults' => ['title', 'type', 'status', 'opening_date', 'closing_date', 'venue', 'object_count'],
            'sort' => 'opening_date',
        ];
    }

    // ── Helpers ─────────────────────────────────────────────────────

    /** Museum or gallery records, found the way their browse pages find them. */
    private function sectorObjects(string $sector): Builder
    {
        $q = DB::table('information_object as io')
            ->join('object as obj', 'io.id', '=', 'obj.id')
            ->join('display_object_config as doc', function ($j) use ($sector) {
                $j->on('io.id', '=', 'doc.object_id')->where('doc.object_type', '=', $sector);
            })
            ->leftJoin('museum_metadata as mm', 'mm.object_id', '=', 'io.id')
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id');
        I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $this->culture);

        return $q;
    }

    /** A term's name in the current culture, else the fallback culture. */
    private function termName(string $idExpr): string
    {
        $c = $this->q($this->culture);
        $f = $this->q(I18nFallback::fallback());

        return "(SELECT COALESCE(MAX(CASE WHEN ti.culture = {$c} THEN ti.name END), MAX(CASE WHEN ti.culture = {$f} THEN ti.name END)) FROM term_i18n ti WHERE ti.id = {$idExpr})";
    }

    private function actorName(string $idExpr): string
    {
        $c = $this->q($this->culture);
        $f = $this->q(I18nFallback::fallback());

        return "(SELECT COALESCE(MAX(CASE WHEN ai.culture = {$c} THEN ai.authorized_form_of_name END), MAX(CASE WHEN ai.culture = {$f} THEN ai.authorized_form_of_name END)) FROM actor_i18n ai WHERE ai.id = {$idExpr})";
    }

    private function publicationStatus(): string
    {
        return $this->termName('(SELECT s.status_id FROM status s WHERE s.object_id = io.id AND s.type_id = '.TermId::STATUS_TYPE_PUBLICATION.' LIMIT 1)');
    }

    private function link(string $prefix): string
    {
        return 'CASE WHEN slug.slug IS NULL THEN NULL ELSE CONCAT('.$this->q(rtrim(url('/'), '/').$prefix).', slug.slug) END';
    }

    private function q(string $s): string
    {
        return DB::getPdo()->quote($s);
    }
}

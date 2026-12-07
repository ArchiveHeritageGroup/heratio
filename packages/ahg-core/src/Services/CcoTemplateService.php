<?php

/**
 * CcoTemplateService - CCO object templates for the museum and gallery forms.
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

namespace AhgCore\Services;

use AhgCore\Support\PropertyRow;
use Illuminate\Support\Facades\DB;

/**
 * The fourteen Cataloguing Cultural Objects templates (painting, sculpture,
 * ..., generic). Each one gives every CCO field a level: required,
 * recommended, optional or hidden. The edit forms show and badge fields by
 * that level, the store/update actions refuse a record that lacks a required
 * field (unless the cataloguer chooses "Save anyway"), and the chosen
 * template is kept on the record as the `ccoTemplate` property.
 *
 * Ported from the earlier PHP implementation (ahgCCOTemplates in the museum
 * plugin, ahgGalleryCCOTemplates in the gallery plugin). The levels below are
 * a faithful copy; the gallery set is the museum set plus one field,
 * exhibition_history (optional everywhere).
 *
 * Field names are the CCO field names the forms use as data-field and, with
 * the exceptions in FORM_COLUMNS / INPUT_NAMES, as input names. Where the
 * record keeps a value under another column, FORM_COLUMNS says which. The
 * creator is not a column: it is the record's Creation event (see
 * EventRow::setCreator / EventRow::creator).
 */
class CcoTemplateService
{
    public const REQUIRED = 'required';
    public const RECOMMENDED = 'recommended';
    public const OPTIONAL = 'optional';
    public const HIDDEN = 'hidden';

    public const GENERIC = 'generic';

    /** Property name on the record, as in the earlier implementation. */
    public const PROPERTY = 'ccoTemplate';

    /**
     * Form field name => record column, where they differ. The forms post the
     * CCO names; the museum and gallery services write these columns. Used in
     * both directions: on save (form to column) and on edit (column to form).
     */
    public const FORM_COLUMNS = [
        'object_number' => 'identifier',               // information_object
        'repository' => 'repository_id',               // information_object
        'description' => 'scope_and_content',          // information_object_i18n
        'alternate_titles' => 'alternate_title',       // information_object_i18n
        'physical_description' => 'physical_characteristics', // information_object_i18n
        'culture' => 'cultural_context',               // museum_metadata (as the earlier sync)
        'signature' => 'mark_description',             // museum_metadata (as the earlier sync)
        'support' => 'physical_appearance',            // museum_metadata (as the earlier sync)
        'rights_statement' => 'rights_remarks',        // museum_metadata (as the earlier sync)
        'state' => 'state_identification',             // museum_metadata
        'related_works' => 'related_work_label',       // museum_metadata
        'relationship_type' => 'related_work_relationship', // museum_metadata
        'copyright_holder' => 'rights_holder',         // museum_metadata
    ];

    /** CCO field => form input name, where the input is named differently. */
    public const INPUT_NAMES = [
        'alternate_titles' => 'alternate_title',
    ];

    /**
     * CCO fields Heratio cannot keep, which are badged but not checked on save
     * (they would come back empty on every edit). Empty since 2026_12_07_200000:
     * title_type, credit_line, marks and exhibition_history have columns, and
     * the creator is a Creation event (EventRow::setCreator). Keep the check
     * for any field added to the templates before it has storage.
     */
    public const UNSTORED = [];

    /** English labels, as in the earlier field definitions; translated at use. */
    public const LABELS = [
        'work_type' => 'Work Type',
        'work_type_qualifier' => 'Work Type Qualifier',
        'components_count' => 'Components/Parts',
        'object_number' => 'Object Number',
        'title' => 'Title',
        'title_type' => 'Title Type',
        'title_language' => 'Title Language',
        'alternate_titles' => 'Alternate Titles',
        'creator_display' => 'Creator (Display)',
        'creator' => 'Creator (Authority)',
        'creator_role' => 'Creator Role',
        'attribution_qualifier' => 'Attribution Qualifier',
        'creation_date_display' => 'Date (Display)',
        'creation_date_earliest' => 'Earliest Date',
        'creation_date_latest' => 'Latest Date',
        'creation_place' => 'Place of Creation',
        'culture' => 'Culture/People',
        'style' => 'Style',
        'period' => 'Period',
        'school_group' => 'School/Group',
        'dimensions_display' => 'Dimensions (Display)',
        'height_value' => 'Height',
        'width_value' => 'Width',
        'depth_value' => 'Depth',
        'weight_value' => 'Weight',
        'dimension_notes' => 'Dimension Notes',
        'materials_display' => 'Medium (Display)',
        'materials' => 'Materials (Indexed)',
        'techniques' => 'Techniques',
        'support' => 'Support',
        'subject_display' => 'Subject (Display)',
        'subjects_depicted' => 'Subjects Depicted',
        'iconography' => 'Iconography',
        'named_subjects' => 'Named Subjects',
        'inscriptions' => 'Inscriptions',
        'signature' => 'Signature',
        'marks' => 'Marks/Labels',
        'edition_number' => 'Edition Number',
        'edition_size' => 'Edition Size',
        'state' => 'State',
        'impression_quality' => 'Impression Quality',
        'description' => 'Description',
        'physical_description' => 'Physical Description',
        'condition_summary' => 'Condition Summary',
        'condition_notes' => 'Condition Notes',
        'repository' => 'Repository',
        'location_within_repository' => 'Location',
        'credit_line' => 'Credit Line',
        'related_works' => 'Related Works',
        'relationship_type' => 'Relationship Type',
        'exhibition_history' => 'Exhibition History',
        'rights_statement' => 'Rights Statement',
        'copyright_holder' => 'Copyright Holder',
        'reproduction_conditions' => 'Reproduction Conditions',
    ];

    /**
     * Template id => label, description, icon, default work type and the
     * changes it makes to the painting base. `null` means "same as painting".
     * Font Awesome 5 icons stand in for the earlier FA4 / Bootstrap icons.
     */
    private const DEFINITIONS = [
        'painting' => ['Painting', 'Oil, acrylic, watercolor, tempera, and other painted works on canvas, panel, or paper.', 'fa-palette', 'painting', []],
        'sculpture' => ['Sculpture', 'Three-dimensional works in stone, bronze, wood, mixed media, etc.', 'fa-cube', 'sculpture', [
            'depth_value' => self::REQUIRED, 'weight_value' => self::RECOMMENDED, 'support' => self::HIDDEN,
        ]],
        'photograph' => ['Photograph', 'Photographic prints, negatives, transparencies, and digital photographs.', 'fa-camera', 'photograph', [
            'support' => self::RECOMMENDED, 'edition_number' => self::OPTIONAL, 'edition_size' => self::OPTIONAL,
        ]],
        'print' => ['Print', 'Etchings, engravings, lithographs, woodcuts, screenprints, etc.', 'fa-clone', 'print', [
            'edition_number' => self::REQUIRED, 'edition_size' => self::REQUIRED,
            'state' => self::RECOMMENDED, 'impression_quality' => self::RECOMMENDED,
        ]],
        'drawing' => ['Drawing', 'Works on paper: pencil, charcoal, pastel, ink drawings.', 'fa-pencil-alt', 'drawing', []],
        'textile' => ['Textile', 'Woven, embroidered, printed, or constructed fabric objects.', 'fa-th', 'textile', [
            'creator' => self::RECOMMENDED, 'culture' => self::REQUIRED,
        ]],
        'ceramic' => ['Ceramic', 'Pottery, porcelain, earthenware, stoneware objects.', 'fa-coffee', 'ceramic', [
            'depth_value' => self::REQUIRED, 'weight_value' => self::OPTIONAL,
            'culture' => self::RECOMMENDED, 'support' => self::HIDDEN,
        ]],
        'furniture' => ['Furniture', 'Chairs, tables, cabinets, and other functional objects.', 'fa-chair', 'furniture', [
            'depth_value' => self::REQUIRED, 'weight_value' => self::OPTIONAL, 'support' => self::HIDDEN,
            'signature' => self::OPTIONAL, 'marks' => self::RECOMMENDED,
        ]],
        'decorative_art' => ['Decorative Art', 'Metalwork, glass, jewelry, and other decorative objects.', 'fa-gem', 'decorative art', [
            'depth_value' => self::RECOMMENDED, 'weight_value' => self::OPTIONAL,
            'support' => self::HIDDEN, 'marks' => self::RECOMMENDED,
        ]],
        'archival_object' => ['Archival Object', 'Documents, manuscripts, letters, and paper-based archives.', 'fa-file-alt', 'document', [
            'creator' => self::OPTIONAL, 'creator_role' => self::OPTIONAL,
            'style' => self::HIDDEN, 'subject_display' => self::REQUIRED,
        ]],
        'book_manuscript' => ['Book/Manuscript', 'Printed books, illuminated manuscripts, rare books.', 'fa-book', 'book', [
            'components_count' => self::RECOMMENDED,
        ]],
        'numismatic' => ['Numismatic', 'Coins, medals, tokens, and currency.', 'fa-coins', 'coin', [
            'weight_value' => self::REQUIRED, 'depth_value' => self::HIDDEN,
            'support' => self::HIDDEN, 'inscriptions' => self::REQUIRED,
        ]],
        'natural_specimen' => ['Natural Specimen', 'Botanical, geological, paleontological, and zoological specimens.', 'fa-leaf', 'specimen', [
            'creator' => self::HIDDEN, 'creator_display' => self::HIDDEN, 'creator_role' => self::HIDDEN,
            'attribution_qualifier' => self::HIDDEN, 'style' => self::HIDDEN, 'signature' => self::HIDDEN,
            'creation_place' => self::REQUIRED, 'creation_date_display' => self::REQUIRED,
        ]],
        'generic' => ['Generic Object', 'General template for objects not fitting other categories.', 'fa-archive', 'object', []],
    ];

    /** The painting field set, which every other template starts from. */
    public static function paintingFields(string $sector = 'museum'): array
    {
        $fields = [
            // Object/Work
            'work_type' => self::REQUIRED,
            'work_type_qualifier' => self::OPTIONAL,
            'components_count' => self::OPTIONAL,
            'object_number' => self::REQUIRED,
            // Titles
            'title' => self::REQUIRED,
            'title_type' => self::REQUIRED,
            'title_language' => self::OPTIONAL,
            'alternate_titles' => self::OPTIONAL,
            // Creation
            'creator_display' => self::REQUIRED,
            'creator' => self::REQUIRED,
            'creator_role' => self::REQUIRED,
            'attribution_qualifier' => self::RECOMMENDED,
            'creation_date_display' => self::REQUIRED,
            'creation_date_earliest' => self::RECOMMENDED,
            'creation_date_latest' => self::RECOMMENDED,
            'creation_place' => self::RECOMMENDED,
            'culture' => self::OPTIONAL,
            // Styles
            'style' => self::RECOMMENDED,
            'period' => self::OPTIONAL,
            'school_group' => self::OPTIONAL,
            // Measurements
            'dimensions_display' => self::REQUIRED,
            'height_value' => self::RECOMMENDED,
            'width_value' => self::RECOMMENDED,
            'depth_value' => self::OPTIONAL,
            'weight_value' => self::OPTIONAL,
            'dimension_notes' => self::OPTIONAL,
            // Materials
            'materials_display' => self::REQUIRED,
            'materials' => self::RECOMMENDED,
            'techniques' => self::RECOMMENDED,
            'support' => self::REQUIRED,
            // Subject
            'subject_display' => self::RECOMMENDED,
            'subjects_depicted' => self::RECOMMENDED,
            'iconography' => self::OPTIONAL,
            'named_subjects' => self::OPTIONAL,
            // Inscriptions
            'inscriptions' => self::OPTIONAL,
            'signature' => self::RECOMMENDED,
            'marks' => self::OPTIONAL,
            // State/Edition
            'edition_number' => self::HIDDEN,
            'edition_size' => self::HIDDEN,
            'state' => self::HIDDEN,
            'impression_quality' => self::HIDDEN,
            // Description
            'description' => self::RECOMMENDED,
            'physical_description' => self::OPTIONAL,
            // Condition
            'condition_summary' => self::RECOMMENDED,
            'condition_notes' => self::OPTIONAL,
            // Location
            'repository' => self::REQUIRED,
            'location_within_repository' => self::RECOMMENDED,
            'credit_line' => self::RECOMMENDED,
            // Related
            'related_works' => self::OPTIONAL,
            'relationship_type' => self::OPTIONAL,
        ];
        if ($sector === 'gallery') {
            $fields['exhibition_history'] = self::OPTIONAL;
        }
        // Rights
        $fields['rights_statement'] = self::RECOMMENDED;
        $fields['copyright_holder'] = self::OPTIONAL;
        $fields['reproduction_conditions'] = self::OPTIONAL;

        return $fields;
    }

    /**
     * All templates, keyed by id, in the order the sidebar lists them.
     *
     * @return array<string, array{label:string, description:string, icon:string, defaultWorkType:string, fields:array<string,string>}>
     */
    public static function templates(string $sector = 'museum'): array
    {
        $base = self::paintingFields($sector);
        $out = [];
        foreach (self::DEFINITIONS as $id => [$label, $description, $icon, $workType, $changes]) {
            $out[$id] = [
                'label' => $label,
                'description' => $description,
                'icon' => $icon,
                'defaultWorkType' => $workType,
                'fields' => array_replace($base, $changes),
            ];
        }

        return $out;
    }

    public static function exists(?string $templateId, string $sector = 'museum'): bool
    {
        return $templateId !== null && isset(self::DEFINITIONS[$templateId]);
    }

    /** The template, or generic when the id is unknown (as before). */
    public static function template(?string $templateId, string $sector = 'museum'): array
    {
        $all = self::templates($sector);

        return $all[self::exists($templateId) ? $templateId : self::GENERIC];
    }

    public static function fieldLevel(?string $templateId, string $field, string $sector = 'museum'): string
    {
        return self::template($templateId, $sector)['fields'][$field] ?? self::OPTIONAL;
    }

    public static function isFieldVisible(?string $templateId, string $field, string $sector = 'museum'): bool
    {
        return self::fieldLevel($templateId, $field, $sector) !== self::HIDDEN;
    }

    /** @return string[] */
    public static function requiredFields(?string $templateId, string $sector = 'museum'): array
    {
        return array_keys(array_filter(
            self::template($templateId, $sector)['fields'],
            fn ($level) => $level === self::REQUIRED
        ));
    }

    public static function label(string $field): string
    {
        return __(self::LABELS[$field] ?? $field);
    }

    /**
     * Check a record against its template. $data is keyed by CCO field name
     * (see formData()). Fields in UNSTORED, if any, are skipped.
     *
     * @return array{valid:bool, errors:array, warnings:array, completeness:int}
     */
    public static function validateRecord(?string $templateId, array $data, string $sector = 'museum'): array
    {
        $template = self::template($templateId, $sector);
        $errors = [];
        $warnings = [];

        foreach ($template['fields'] as $field => $level) {
            if (in_array($field, self::UNSTORED, true) || self::filled($data[$field] ?? null)) {
                continue;
            }
            if ($level === self::REQUIRED) {
                $errors[$field] = __(':field is required for the :template template.', [
                    'field' => self::label($field), 'template' => __($template['label']),
                ]);
            } elseif ($level === self::RECOMMENDED) {
                $warnings[$field] = __(':field is recommended for the :template template.', [
                    'field' => self::label($field), 'template' => __($template['label']),
                ]);
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'warnings' => $warnings,
            'completeness' => self::calculateCompleteness($templateId, $data, $sector),
        ];
    }

    /**
     * Check a submitted edit form. Returns null when there is nothing to
     * refuse: the request names no template (API, import and older callers
     * are not template-driven), the cataloguer pressed "Save anyway", or every
     * required field is filled. A new record's empty object number counts as
     * filled, because the save generates one from the numbering settings.
     */
    public static function checkSubmission(array $input, string $sector, bool $isNew): ?array
    {
        $templateId = $input['template'] ?? null;
        if (! is_string($templateId) || $templateId === '' || ! empty($input['saveAnyway'])) {
            return null;
        }
        $data = self::formData($input);
        if ($isNew && ! self::filled($data['object_number'] ?? null)) {
            $data['object_number'] = 'auto';
        }
        $check = self::validateRecord($templateId, $data, $sector);

        return $check['valid'] ? null : $check;
    }

    /**
     * Object Template data for an edit form: all fourteen templates, the one in
     * use (an old() value after a refused save, else the record's stored
     * choice, else the ?template= request, else generic) and the completeness.
     */
    public static function viewData(?object $record, string $sector, $requested = null): array
    {
        $stored = $record && isset($record->id) ? self::storedTemplate((int) $record->id) : null;
        $templateId = old('template', $stored ?? (is_string($requested) ? $requested : null));
        if (! self::exists($templateId)) {
            $templateId = self::GENERIC;
        }

        return [
            'ccoTemplates' => self::forView($sector),
            'ccoTemplateId' => $templateId,
            'ccoCompleteness' => self::calculateCompleteness($templateId, self::recordData($record), $sector),
            // Name shown in the creator picker: after a refused save, the
            // actor that was chosen; otherwise the record's linked creator.
            'ccoCreatorName' => self::creatorName(old('creator'), $record),
        ];
    }

    /**
     * A redirect back to the form when the chosen template's required fields
     * are empty, or null to go ahead and save.
     */
    public static function refuse(\Illuminate\Http\Request $request, string $sector, bool $isNew): ?\Illuminate\Http\RedirectResponse
    {
        $check = self::checkSubmission($request->all(), $sector, $isNew);
        if ($check === null) {
            return null;
        }

        return back()->withInput()
            ->withErrors($check['errors'], 'template')
            ->with('template_warnings', array_values($check['warnings']));
    }

    /**
     * After a save: keep the chosen template on the record saved under $slug,
     * and, when the form posted a creator, link that actor as the record's
     * Creation event (an empty choice unlinks it).
     */
    public static function remember(string $slug, \Illuminate\Http\Request $request): void
    {
        $id = (int) \AhgCore\Models\Slug::idFor($slug);
        if (! $id) {
            return;
        }
        $templateId = $request->input('template');
        if (is_string($templateId) && self::exists($templateId)) {
            self::storeTemplate($id, $templateId);
        }
        if ($request->has('creator')) {
            $actorId = (int) $request->input('creator');
            \AhgCore\Support\EventRow::setCreator($id, $actorId > 0 ? $actorId : null, self::sourceCulture($id));
        }
    }

    /** Percentage of the template's visible fields that hold a value. */
    public static function calculateCompleteness(?string $templateId, array $data, string $sector = 'museum'): int
    {
        $visible = array_filter(self::template($templateId, $sector)['fields'], fn ($l) => $l !== self::HIDDEN);
        if ($visible === []) {
            return 0;
        }
        $filled = 0;
        foreach (array_keys($visible) as $field) {
            if (self::filled($data[$field] ?? null)) {
                $filled++;
            }
        }

        return (int) round($filled / count($visible) * 100);
    }

    /** Submitted form input keyed by CCO field name (input names resolved). */
    public static function formData(array $input): array
    {
        $out = $input;
        foreach (self::INPUT_NAMES as $field => $inputName) {
            if (array_key_exists($inputName, $input)) {
                $out[$field] = $input[$inputName];
            }
        }

        return $out;
    }

    /**
     * Copy each CCO-named form value to the column the record service writes,
     * unless the request already carries that column itself. Without this the
     * services saw no `identifier`, `repository_id` or `scope_and_content` and
     * wrote null over them on every edit.
     */
    public static function mapFormInput(array $input): array
    {
        foreach (self::FORM_COLUMNS as $field => $column) {
            $inputName = self::INPUT_NAMES[$field] ?? $field;
            if ($inputName !== $column && array_key_exists($inputName, $input) && ! array_key_exists($column, $input)) {
                $input[$column] = $input[$inputName];
            }
        }

        return $input;
    }

    /**
     * Put the stored column values back under the form names, so the edit
     * form shows what was saved. Leaves a value already present alone.
     */
    public static function fillFormFields(?object $record): ?object
    {
        if ($record === null) {
            return null;
        }
        foreach (self::FORM_COLUMNS as $field => $column) {
            $inputName = self::INPUT_NAMES[$field] ?? $field;
            if (! isset($record->{$inputName}) && isset($record->{$column})) {
                $record->{$inputName} = $record->{$column};
            }
        }
        // The creator authority is the record's Creation event.
        if (! isset($record->creator) && isset($record->id)) {
            $creator = \AhgCore\Support\EventRow::creator((int) $record->id);
            $record->creator = $creator['id'] ?? null;
            $record->creator_name = $creator['name'] ?? null;
        }

        return $record;
    }

    /** Record values keyed by CCO field name, for the completeness meter. */
    public static function recordData(?object $record): array
    {
        if ($record === null) {
            return [];
        }

        return self::formData((array) self::fillFormFields(clone $record));
    }

    /** The template stored on a record, or null when none was chosen. */
    public static function storedTemplate(int $objectId): ?string
    {
        $v = PropertyRow::get($objectId, self::PROPERTY, null, self::sourceCulture($objectId));

        return self::exists($v) ? $v : null;
    }

    public static function storeTemplate(int $objectId, string $templateId): void
    {
        if (! self::exists($templateId)) {
            return;
        }
        PropertyRow::set($objectId, self::PROPERTY, $templateId, null, self::sourceCulture($objectId));
    }

    /**
     * The values the sidebar and the in-page script need: every template with
     * translated label and description, plus the level of each field.
     */
    public static function forView(string $sector = 'museum'): array
    {
        $out = [];
        foreach (self::templates($sector) as $id => $t) {
            $out[$id] = [
                'label' => __($t['label']),
                'description' => __($t['description']),
                'icon' => $t['icon'],
                'fields' => $t['fields'],
            ];
        }

        return $out;
    }

    /**
     * Values the show pages need for the template fields: the title type's
     * label from the Dropdown Manager and the linked creator authority
     * (id, name, slug) from the Creation event.
     */
    public static function decorateForShow(?object $record): void
    {
        if ($record === null) {
            return;
        }
        $code = $record->title_type ?? null;
        $record->title_type_label = $code
            ? (\AhgCore\Support\DropdownOptions::resolve('cco_title_type', [])[$code] ?? $code)
            : null;
        $creator = isset($record->id) ? \AhgCore\Support\EventRow::creator((int) $record->id) : null;
        if ($creator) {
            $creator['slug'] = DB::table('slug')->where('object_id', $creator['id'])->value('slug');
        }
        $record->creator_actor = $creator;
    }

    private static function creatorName($oldCreator, ?object $record): ?string
    {
        if ((int) $oldCreator > 0) {
            return DB::table('actor_i18n')->where('id', (int) $oldCreator)
                ->orderByRaw('culture = ? DESC', [app()->getLocale()])
                ->value('authorized_form_of_name');
        }
        if ($oldCreator !== null) {
            return null; // the cataloguer cleared it
        }

        return $record->creator_name ?? null;
    }

    private static function sourceCulture(int $objectId): string
    {
        // A template id is not language-dependent: keep one value per record,
        // in the record's own source culture, whatever language edits it.
        $c = DB::table('information_object')->where('id', $objectId)->value('source_culture');

        return $c ?: (string) config('app.fallback_locale', 'en');
    }

    private static function filled($value): bool
    {
        if (is_array($value)) {
            return array_filter($value, fn ($v) => self::filled($v)) !== [];
        }

        return $value !== null && trim((string) $value) !== '';
    }
}

<?php

/**
 * heratio#1862 - which text the reparative scan reads, and how a reviewed
 * revision is written back.
 *
 *   information_object  every ISAD(G) text field in information_object_i18n
 *   note                ISAD(G) notes (3.6.1 and others) on a description
 *   actor               authority record text in actor_i18n (user accounts left out)
 *   term                term names in term_i18n
 *   digital_object      captions of the files attached to a description
 *   image_alt_text      text alternatives written for images
 *
 * Descriptions and authority records are versioned by ahg-version-control;
 * the other kinds keep their earlier text in reparative_decision.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FieldCatalogue
{
    public const IO_FIELDS = [
        'title' => 'Title', 'alternate_title' => 'Alternate title', 'edition' => 'Edition',
        'extent_and_medium' => 'Extent and medium', 'archival_history' => 'Archival history',
        'acquisition' => 'Immediate source of acquisition or transfer', 'scope_and_content' => 'Scope and content',
        'appraisal' => 'Appraisal, destruction and scheduling', 'accruals' => 'Accruals', 'arrangement' => 'System of arrangement',
        'access_conditions' => 'Conditions governing access', 'reproduction_conditions' => 'Conditions governing reproduction',
        'physical_characteristics' => 'Physical characteristics and technical requirements', 'finding_aids' => 'Finding aids',
        'location_of_originals' => 'Existence and location of originals', 'location_of_copies' => 'Existence and location of copies',
        'related_units_of_description' => 'Related units of description', 'rules' => 'Rules or conventions',
        'sources' => 'Sources', 'revision_history' => 'Dates of creation, revision and deletion',
    ];

    public const ACTOR_FIELDS = [
        'authorized_form_of_name' => 'Authorized form of name', 'dates_of_existence' => 'Dates of existence', 'history' => 'History',
        'places' => 'Places', 'legal_status' => 'Legal status', 'functions' => 'Functions, occupations and activities',
        'mandates' => 'Mandates', 'internal_structures' => 'Internal structures', 'general_context' => 'General context', 'sources' => 'Sources',
    ];

    /** entity type => [table, key column, culture column or null, fields, label] */
    public const TYPES = [
        'information_object' => ['information_object_i18n', 'id', 'culture', self::IO_FIELDS, 'Archival description'],
        'note' => ['note_i18n', 'id', 'culture', ['content' => 'Note'], 'Note'],
        'actor' => ['actor_i18n', 'id', 'culture', self::ACTOR_FIELDS, 'Authority record'],
        'term' => ['term_i18n', 'id', 'culture', ['name' => 'Term'], 'Term'],
        'digital_object' => ['information_object_digital_object', 'id', null, ['caption' => 'Caption'], 'Digital object caption'],
        'image_alt_text' => ['image_alt_text', 'id', 'lang', ['alt_text' => 'Text alternative'], 'Image text alternative'],
    ];

    /** Kinds versioned by ahg-version-control, with the entity name it uses. */
    public const VERSIONED = ['information_object' => 'information_object', 'actor' => 'actor'];

    public static function label(string $type): string
    {
        return __(self::TYPES[$type][4] ?? $type);
    }

    public static function fieldLabel(string $type, string $field): string
    {
        return __(self::TYPES[$type][3][$field] ?? $field);
    }

    public static function available(string $type): bool
    {
        return isset(self::TYPES[$type]) && Schema::hasTable(self::TYPES[$type][0]);
    }

    /** The current text of one field, or null when the row is gone. */
    public static function read(string $type, int $id, string $culture, string $field): ?string
    {
        [$table, $key, $cultureCol, $fields] = self::TYPES[$type];
        if (! isset($fields[$field])) {
            return null;
        }
        $q = DB::table($table)->where($key, $id);
        if ($cultureCol) {
            $q->where($cultureCol, $culture);
        }
        $v = $q->value($field);

        return $v === null ? null : (string) $v;
    }

    public static function write(string $type, int $id, string $culture, string $field, string $text): void
    {
        [$table, $key, $cultureCol, $fields] = self::TYPES[$type];
        abort_unless(isset($fields[$field]), 422);
        $q = DB::table($table)->where($key, $id);
        if ($cultureCol) {
            $q->where($cultureCol, $culture);
        }
        $values = [$field => $text];
        if (in_array($type, ['digital_object', 'image_alt_text'], true)) {
            $values['updated_at'] = now();
        }
        $q->update($values);
    }

    /** The description a match belongs to (itself, or the description it hangs from). */
    public static function descriptionId(string $type, int $id): ?int
    {
        $v = match ($type) {
            'information_object' => $id,
            'note' => DB::table('note')->where('id', $id)->value('object_id'),
            'digital_object' => DB::table('information_object_digital_object')->where('id', $id)->value('information_object_id'),
            'image_alt_text' => DB::table('image_alt_text as a')->join('digital_object as d', 'd.id', '=', 'a.digital_object_id')->where('a.id', $id)->value('d.object_id'),
            default => null,
        };

        return $v ? (int) $v : null;
    }

    /** Top-level description (collection) of a description, by nested set. */
    public static function collectionId(?int $ioId): ?int
    {
        if (! $ioId) {
            return null;
        }
        $io = DB::table('information_object')->where('id', $ioId)->first(['id', 'lft', 'rgt', 'parent_id']);
        if (! $io) {
            return null;
        }
        if ((int) $io->parent_id === 1 || $io->lft === null) {
            return (int) $io->id;
        }
        $top = DB::table('information_object')->where('parent_id', 1)->where('lft', '<=', $io->lft)->where('rgt', '>=', $io->rgt)->value('id');

        return $top ? (int) $top : (int) $io->id;
    }

    /** A title and a link for showing the record in the queue. */
    public static function describe(string $type, int $id): array
    {
        $ioId = self::descriptionId($type, $id);
        $objectId = $ioId ?? $id;
        $title = match ($type) {
            'actor' => DB::table('actor_i18n')->where('id', $id)->value('authorized_form_of_name'),
            'term' => DB::table('term_i18n')->where('id', $id)->value('name'),
            default => DB::table('information_object_i18n')->where('id', $objectId)->value('title'),
        };
        $slug = DB::table('slug')->where('object_id', $objectId)->value('slug');
        $url = $slug ? url(match ($type) { 'actor' => '/actor/'.$slug, 'term' => '/term/'.$slug, default => '/'.$slug }) : null;

        return ['title' => (string) ($title ?: '['.__('Untitled').']'), 'url' => $url, 'description_id' => $ioId];
    }
}

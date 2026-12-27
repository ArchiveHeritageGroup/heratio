<?php

/**
 * heratio#1862 - historical-context and content notes.
 *
 * A note explains harmful language a record keeps (a quoted historical title,
 * an inscription). Public notes show on the record page (beside the cultural
 * notices), in the API and in the Linked Art, IIIF and RiC-O exports.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Services;

use Illuminate\Support\Facades\DB;

class ContentNoteService
{
    public const TYPE_TAXONOMY = 'reparative_note_type';

    public static function types(): array
    {
        return \AhgCore\Support\DropdownOptions::resolve(self::TYPE_TAXONOMY, ['historical_context' => __('Historical context note'), 'content_note' => __('Content note')]);
    }

    public function forEntity(string $type, int $id, bool $publicOnly = false)
    {
        return DB::table('reparative_content_note')->where('entity_type', $type)->where('entity_id', $id)
            ->when($publicOnly, fn ($q) => $q->where('is_public', 1))->orderBy('id')->get();
    }

    /** Public notes in the visitor's language first, else any language. */
    public function publicNotes(string $type, int $id)
    {
        $notes = $this->forEntity($type, $id, true);
        $here = $notes->where('culture', app()->getLocale());

        return $here->isNotEmpty() ? $here->values() : $notes;
    }

    public function save(array $data, ?int $noteId, int $userId): int
    {
        $row = [
            'note_type' => $data['note_type'], 'note' => $data['note'], 'culture' => $data['culture'] ?? app()->getLocale(),
            'is_public' => ! empty($data['is_public']) ? 1 : 0, 'updated_by' => $userId, 'updated_at' => now(),
        ];
        if ($noteId) {
            DB::table('reparative_content_note')->where('id', $noteId)->update($row);

            return $noteId;
        }

        return (int) DB::table('reparative_content_note')->insertGetId($row + [
            'entity_type' => $data['entity_type'], 'entity_id' => (int) $data['entity_id'], 'decision_id' => $data['decision_id'] ?? null,
            'ai_assisted' => ! empty($data['ai_assisted']) ? 1 : 0, 'created_by' => $userId, 'created_at' => now(),
        ]);
    }

    public function delete(int $noteId): void
    {
        DB::table('reparative_content_note')->where('id', $noteId)->delete();
    }

    public function all(int $perPage = 50)
    {
        return DB::table('reparative_content_note')->orderByDesc('updated_at')->orderByDesc('id')->paginate($perPage);
    }

    /** Notes and revisions of a description, for the REST API. */
    public static function apiBlock(int $ioId): array
    {
        $types = self::types();
        $notes = app(self::class)->publicNotes('information_object', $ioId)->map(fn ($n) => [
            'type' => $n->note_type, 'label' => $types[$n->note_type] ?? $n->note_type, 'language' => $n->culture, 'note' => $n->note,
        ])->values()->all();

        return ['content_notes' => $notes, 'revisions' => app(LinkedDataExporter::class)->revisions('information_object', $ioId)];
    }
}

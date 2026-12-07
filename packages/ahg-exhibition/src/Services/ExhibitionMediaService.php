<?php

/**
 * ExhibitionMediaService - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Installation images of an exhibition (exhibition_media): upload with
 * caption, credit and use, list, serve and delete.
 */
class ExhibitionMediaService
{
    /** exhibition_media_usage codes => labels (installation view, press ...). */
    public function getMediaUsages(): array
    {
        return AhgSettingsService::getDropdownChoices('exhibition_media_usage', false);
    }

    // Installation images (exhibition_media). Files are kept in Heratio's own
    // uploads folder under exhibition-media/<exhibition id>/ with a generated
    // name; they are served only through the exhibition.media.file route.

    public const MEDIA_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /** Images of an exhibition, primary first, then in upload order. */
    public function getMedia(int $exhibitionId): \Illuminate\Support\Collection
    {
        if (! Schema::hasTable('exhibition_media')) {
            return collect();
        }
        $usages = $this->getMediaUsages();

        return DB::table('exhibition_media')
            ->where('exhibition_id', $exhibitionId)
            ->where('media_type', 'image')
            ->orderByDesc('is_primary')
            ->orderBy('sequence_order')
            ->orderBy('id')
            ->get()
            ->map(function ($m) use ($usages) {
                $m->usage_label = $usages[$m->usage_type] ?? ucfirst(str_replace('_', ' ', (string) $m->usage_type));

                return $m;
            });
    }

    public function getMediaItem(int $exhibitionId, int $mediaId): ?object
    {
        return DB::table('exhibition_media')->where('id', $mediaId)->where('exhibition_id', $exhibitionId)->first();
    }

    /** Store an uploaded image and its caption, credit and use. Returns the new id. */
    public function addMedia(int $exhibitionId, \Illuminate\Http\UploadedFile $file, array $data): int
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: (string) $file->guessExtension());
        if (! in_array($ext, self::MEDIA_EXTS, true)) {
            $ext = 'jpg';
        }
        $dir = $this->mediaDir($exhibitionId);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $name = 'img-'.date('Ymd').'-'.bin2hex(random_bytes(8)).'.'.$ext;
        $size = $file->getSize();
        $mime = $file->getMimeType();
        $original = mb_substr($file->getClientOriginalName(), 0, 255);
        $file->move($dir, $name);

        $primary = ! empty($data['is_primary']);

        return DB::transaction(function () use ($exhibitionId, $data, $name, $size, $mime, $original, $primary) {
            if ($primary) {
                DB::table('exhibition_media')->where('exhibition_id', $exhibitionId)->update(['is_primary' => 0]);
            }

            return (int) DB::table('exhibition_media')->insertGetId([
                'exhibition_id' => $exhibitionId,
                'section_id' => $data['section_id'] ?? null,
                'media_type' => 'image',
                'usage_type' => $data['usage_type'] ?? 'installation',
                'file_path' => 'exhibition-media/'.$exhibitionId.'/'.$name,
                'file_name' => $original,
                'mime_type' => $mime,
                'file_size' => $size,
                'title' => $data['title'] ?? null,
                'caption' => $data['caption'] ?? null,
                'credits' => $data['credits'] ?? null,
                'is_primary' => $primary ? 1 : 0,
                'is_public' => ($data['usage_type'] ?? '') === 'internal' ? 0 : 1,
                'sequence_order' => ((int) DB::table('exhibition_media')->where('exhibition_id', $exhibitionId)->max('sequence_order')) + 1,
                'created_at' => now(),
            ]);
        });
    }

    /** Delete an image row and its file. */
    public function deleteMedia(int $exhibitionId, int $mediaId): bool
    {
        $row = $this->getMediaItem($exhibitionId, $mediaId);
        if (! $row) {
            return false;
        }
        $path = $this->mediaAbsolutePath($row);
        DB::table('exhibition_media')->where('id', $mediaId)->delete();
        if ($path !== null) {
            @unlink($path);
        }

        return true;
    }

    /**
     * Absolute path of an image's file, or null when it is missing or its
     * stored path would leave the exhibition's media folder.
     */
    public function mediaAbsolutePath(object $row): ?string
    {
        $base = realpath($this->mediaDir((int) $row->exhibition_id));
        $real = realpath(rtrim((string) config('heratio.uploads_path'), '/').'/'.ltrim((string) $row->file_path, '/'));
        if ($base === false || $real === false || ! str_starts_with($real, $base.DIRECTORY_SEPARATOR) || ! is_file($real)) {
            return null;
        }

        return $real;
    }

    private function mediaDir(int $exhibitionId): string
    {
        return rtrim((string) config('heratio.uploads_path'), '/').'/exhibition-media/'.$exhibitionId;
    }
}

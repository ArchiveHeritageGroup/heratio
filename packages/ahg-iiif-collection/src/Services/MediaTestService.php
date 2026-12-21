<?php

/**
 * MediaTestService - checks one record's digital object for the media
 * processing test page: is the file there and readable, and which derivatives
 * exist or would be made. It only looks; it never makes or changes a file.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgIiifCollection\Services;

use AhgCore\Services\DigitalObjectService;
use Illuminate\Support\Facades\DB;

class MediaTestService
{
    /** Image types PHP can open; others are left to ImageMagick and Cantaloupe. */
    private const CHECKED_IMAGES = ['jpg', 'jpeg', 'png', 'gif', 'tif', 'tiff'];

    /** @return array{status:string,message:string,file?:array<string,string>,derivatives?:list<array{name:string,ok:bool}>} */
    public function check(int $objectId): array
    {
        $master = DigitalObjectService::getForObject($objectId)['master'];
        if (! $master) {
            return $this->error(__('This record has no digital object.'));
        }

        $file = [
            __('File') => (string) $master->name,
            __('MIME type') => (string) ($master->mime_type ?: '-'),
            __('Media type') => DigitalObjectService::getMediaType($master),
        ];
        if (preg_match('#^(https?|ftp)://#i', (string) $master->path)) {
            return $this->error(__('The digital object is an external link, so there is no local file to process.'), $file);
        }

        $path = DigitalObjectService::resolveDiskPath($master);
        if (! $path) {
            return $this->error(__('The file is missing from storage.'), $file);
        }
        if (! is_readable($path)) {
            return $this->error(__('The file is in storage but cannot be read.'), $file);
        }
        $size = (int) filesize($path);
        $file[__('Size')] = DigitalObjectService::formatFileSize($size);
        if ($size === 0) {
            return $this->error(__('The file is empty.'), $file);
        }
        if (in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::CHECKED_IMAGES, true)) {
            $image = @getimagesize($path);
            if (! $image) {
                return $this->error(__('The file is not a valid image.'), $file);
            }
            $file[__('Dimensions')] = $image[0].' x '.$image[1];
        }
        $file[__('Processing')] = $this->processing($master);

        $derivatives = DB::table('digital_object')->where('parent_id', $master->id)->orderBy('id')->get()
            ->map(fn ($d) => [
                'name' => trim(DigitalObjectService::getUsageName((int) $d->usage_id).' - '.$d->name, ' -'),
                'ok' => DigitalObjectService::resolveDiskPath($d) !== null,
            ])->all();
        $missing = count(array_filter($derivatives, fn ($d) => ! $d['ok']));

        [$status, $message] = match (true) {
            $derivatives === [] => ['warning', __('The file is present and readable, but no derivatives have been made yet.')],
            $missing > 0 => ['warning', __('The file is present and readable, but :count derivative file(s) are missing.', ['count' => $missing])],
            default => ['success', __('The file and its derivatives are present and readable.')],
        };

        return compact('status', 'message', 'file', 'derivatives');
    }

    /** What the upload pipeline makes for this kind of file (DigitalObjectService::generateDerivativesForMaster). */
    private function processing(object $master): string
    {
        $mime = (string) $master->mime_type;
        $ext = strtolower(pathinfo((string) $master->name, PATHINFO_EXTENSION));

        return match (true) {
            DigitalObjectService::getMediaType($master) === 'image' => __('Reference image and thumbnail'),
            DigitalObjectService::getMediaType($master) === 'video' => __('Playable MP4 copy and poster image'),
            DigitalObjectService::getMediaType($master) === 'audio' => __('Playable MP3 copy and waveform'),
            $mime === 'application/pdf' => __('Page images from the PDF'),
            DigitalObjectService::isOfficeDocument((string) $master->name, $mime) => __('PDF display copy and page images'),
            in_array($ext, ['ai', 'eps', 'ps', 'indd'], true) => __('Page images from a preview of the document'),
            default => __('Generic icon only'),
        };
    }

    private function error(string $message, array $file = []): array
    {
        return ['status' => 'error', 'message' => $message, 'file' => $file, 'derivatives' => []];
    }
}

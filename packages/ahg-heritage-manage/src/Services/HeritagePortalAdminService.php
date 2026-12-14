<?php

/**
 * HeritagePortalAdminService - what the public heritage portal shows: featured
 * collections, feature toggles and hero slides.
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

namespace AhgHeritageManage\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Ported from the PSIS adminFeaturedCollections, adminFeatures and adminHeroSlides actions. */
class HeritagePortalAdminService
{
    /** Featured collections with the name and slug of what each points at. */
    public function featured(): array
    {
        $culture = app()->getLocale();

        return DB::table('heritage_featured_collection')->orderBy('display_order')->orderBy('id')->get()
            ->map(function ($item) use ($culture) {
                if ($item->source_type === 'iiif') {
                    $src = DB::table('iiif_collection')->where('id', $item->source_id)->first(['name', 'slug']);
                    $item->source_name = $src->name ?? __('[Deleted]');
                } else {
                    $src = DB::table('information_object as io')
                        ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
                        ->leftJoin('slug as s', 's.object_id', '=', 'io.id')->where('io.id', $item->source_id)
                        ->first([I18nFallback::col('ioi', 'title', 'title'), 's.slug']);
                    $item->source_name = $src ? ($src->title ?: __('[Untitled]')) : __('[Deleted]');
                }
                $item->source_slug = $src->slug ?? null;

                return $item;
            })->all();
    }

    /** Top-level descriptions and public IIIF collections that can be featured. */
    public function sources(): array
    {
        $culture = app()->getLocale();

        return [
            'archivalCollections' => DB::table('information_object as io')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
                ->where('io.parent_id', 1)
                ->select('io.id', I18nFallback::col('ioi', 'title', 'title'))
                ->orderBy('title')->get()->filter(fn ($r) => trim((string) $r->title) !== '')->values()->all(),
            'iiifCollections' => DB::table('iiif_collection')->where('is_public', 1)->orderBy('name')->get(['id', 'name', 'slug'])->all(),
        ];
    }

    /** add / toggle / remove. Returns a flash message, or throws on bad input. */
    public function featuredAction(string $action, array $in): string
    {
        $id = (int) ($in['featured_id'] ?? 0);
        if ($action === 'add') {
            $type = (string) ($in['source_type'] ?? '');
            $sourceId = (int) ($in['source_id'] ?? 0);
            $exists = $type === 'iiif'
                ? DB::table('iiif_collection')->where('id', $sourceId)->exists()
                : ($type === 'archival' && DB::table('information_object')->where('id', $sourceId)->where('id', '>', 1)->exists());
            if (! $exists) {
                throw new \InvalidArgumentException(__('Choose a collection to feature.'));
            }
            if (DB::table('heritage_featured_collection')->where('source_type', $type)->where('source_id', $sourceId)->exists()) {
                throw new \InvalidArgumentException(__('This collection is already featured.'));
            }
            DB::table('heritage_featured_collection')->insert([
                'source_type' => $type, 'source_id' => $sourceId,
                'title' => trim((string) ($in['title'] ?? '')) ?: null,
                'description' => trim((string) ($in['description'] ?? '')) ?: null,
                'display_order' => max(1, (int) ($in['display_order'] ?? 100)),
                'is_enabled' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return __('Collection added to featured list.');
        }
        if ($action === 'toggle' && $id) {
            DB::table('heritage_featured_collection')->where('id', $id)->update(['is_enabled' => DB::raw('1 - is_enabled'), 'updated_at' => now()]);

            return __('Featured collection updated.');
        }
        if ($action === 'remove' && $id) {
            DB::table('heritage_featured_collection')->where('id', $id)->delete();

            return __('Collection removed from featured list.');
        }
        throw new \InvalidArgumentException(__('Unknown action.'));
    }

    /** Site-wide feature toggles. */
    public function features(): array
    {
        return DB::table('heritage_feature_toggle')->whereNull('institution_id')->orderBy('feature_name')->get()->all();
    }

    public function toggleFeature(string $code): bool
    {
        return DB::table('heritage_feature_toggle')->where('feature_code', $code)->whereNull('institution_id')
            ->update(['is_enabled' => DB::raw('1 - is_enabled'), 'updated_at' => now()]) > 0;
    }

    public function slides(): array
    {
        return DB::table('heritage_hero_slide')->orderBy('display_order')->orderBy('id')->get()->all();
    }

    /** Slides to show today: enabled and inside their start/end dates. */
    public static function currentSlides()
    {
        $today = date('Y-m-d');

        return DB::table('heritage_hero_slide')->where('is_enabled', 1)
            ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $today))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $today))
            ->orderBy('display_order')->orderBy('id')->get();
    }

    public function slide(int $id): ?object
    {
        return DB::table('heritage_hero_slide')->find($id);
    }

    /** Create or update a slide from the validated form. */
    public function saveSlide(?int $id, array $v, ?UploadedFile $file): int
    {
        $data = [
            'title' => $v['title'] ?? null, 'subtitle' => $v['subtitle'] ?? null, 'description' => $v['description'] ?? null,
            'image_alt' => $v['image_alt'] ?? null, 'overlay_type' => $v['overlay_type'] ?? 'gradient',
            'overlay_color' => $v['overlay_color'] ?? '#000000', 'overlay_opacity' => (float) ($v['overlay_opacity'] ?? 0.5),
            'text_position' => $v['text_position'] ?? 'left', 'ken_burns' => ! empty($v['ken_burns']) ? 1 : 0,
            'cta_text' => $v['cta_text'] ?? null, 'cta_url' => $v['cta_url'] ?? null, 'cta_style' => $v['cta_style'] ?? 'primary',
            'source_collection' => $v['source_collection'] ?? null, 'photographer_credit' => $v['photographer_credit'] ?? null,
            'display_order' => (int) ($v['display_order'] ?? 100), 'display_duration' => ($v['display_duration'] ?? null) ? (int) $v['display_duration'] : null, // blank = the landing setting
            'is_enabled' => ! empty($v['is_enabled']) ? 1 : 0,
            'start_date' => ($v['start_date'] ?? null) ?: null, 'end_date' => ($v['end_date'] ?? null) ?: null,
            'updated_at' => now(),
        ];
        $image = $file ? $this->storeImage($file) : (($v['image_url'] ?? '') ?: null);
        if ($image) {
            $data['image_path'] = $image;
        }
        if ($id) {
            DB::table('heritage_hero_slide')->where('id', $id)->update($data);

            return $id;
        }
        if (empty($data['image_path'])) {
            throw new \InvalidArgumentException(__('Please upload an image or provide an image URL.'));
        }
        $data['created_at'] = now();

        return (int) DB::table('heritage_hero_slide')->insertGetId($data);
    }

    public function toggleSlide(int $id): void
    {
        DB::table('heritage_hero_slide')->where('id', $id)->update(['is_enabled' => DB::raw('1 - is_enabled'), 'updated_at' => now()]);
    }

    public function deleteSlide(int $id): void
    {
        DB::table('heritage_hero_slide')->where('id', $id)->delete();
    }

    /** Store an uploaded hero image under uploads/heritage/hero; the type comes from the file content. */
    private function storeImage(UploadedFile $file): string
    {
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$file->getMimeType()] ?? null;
        if (! $ext || $file->getSize() > 10 * 1024 * 1024) {
            throw new \InvalidArgumentException(__('Invalid file. Allowed: JPG, PNG, WebP, GIF up to 10MB.'));
        }
        $dir = rtrim((string) config('heratio.uploads_path'), '/').'/heritage/hero';
        $name = 'hero_'.time().'_'.bin2hex(random_bytes(8)).'.'.$ext;
        $file->move($dir, $name);

        return '/uploads/heritage/hero/'.$name;
    }
}

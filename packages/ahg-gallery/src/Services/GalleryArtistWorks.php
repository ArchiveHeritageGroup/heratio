<?php

namespace AhgGallery\Services;

use AhgCore\Constants\TermId;
use AhgCore\Services\MediaProtection;
use AhgCore\Support\I18nFallback;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The artworks shown on a gallery artist's page: gallery artworks whose creation
 * event names the artist's authority record (gallery_artist.actor_id). Artists
 * without an authority record fall back to matching
 * the artist named on the artwork. Visitors see published artworks
 * only. The page used to match on the name alone, so an artist linked to an
 * authority record showed no artworks.
 */
class GalleryArtistWorks
{
    public static function for(object $artist): Collection
    {
        return DB::table('information_object as io')
            ->join('display_object_config as doc', function ($j) {
                $j->on('io.id', '=', 'doc.object_id')->where('doc.object_type', '=', 'gallery');
            })
            ->leftJoin('museum_metadata as mm', 'mm.object_id', '=', 'io.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', app()->getLocale()))
            ->join('slug', 'io.id', '=', 'slug.object_id')
            ->when($artist->actor_id,
                fn ($q) => $q->whereIn('io.id', DB::table('event')->where('actor_id', $artist->actor_id)
                    ->where('type_id', TermId::EVENT_TYPE_CREATION)->select('object_id')),
                fn ($q) => $q->whereRaw(GalleryArtistIndex::ARTIST_NAME.' LIKE ?', ['%'.$artist->display_name.'%']))
            ->when(! MediaProtection::isStaff(), fn ($q) => $q->whereExists(function ($s) {
                $s->from('status as pub_st')->whereColumn('pub_st.object_id', 'io.id')
                    ->where('pub_st.type_id', 158)->where('pub_st.status_id', 160);
            }))
            ->select('io.id', I18nFallback::col('i18n', 'title', 'title'), 'slug.slug', 'mm.work_type', 'mm.creation_date_display', 'mm.materials')
            ->distinct()
            ->get();
    }
}

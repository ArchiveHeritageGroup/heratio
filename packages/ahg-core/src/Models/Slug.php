<?php

namespace AhgCore\Models;

use Illuminate\Database\Eloquent\Model;

class Slug extends Model
{
    protected $table = 'slug';

    public $timestamps = false;

    protected $fillable = ['object_id', 'slug', 'serial_number'];

    public function object()
    {
        return $this->belongsTo(BaseObject::class, 'object_id');
    }

    /**
     * Resolve a slug to its object id, or null when the slug is unknown.
     *
     * Shared replacement for the inline
     * DB::table('slug')->where('slug', $slug)->value('object_id') lookups
     * repeated across the packages; callers move over package by package.
     */
    public static function idFor(?string $slug): ?int
    {
        if ($slug === null) {
            return null;
        }

        $id = static::query()->where('slug', $slug)->value('object_id');

        return $id === null ? null : (int) $id;
    }
}

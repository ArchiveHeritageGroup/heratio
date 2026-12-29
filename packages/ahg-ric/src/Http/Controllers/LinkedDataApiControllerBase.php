<?php

/**
 * LinkedDataApiControllerBase - shared state and helpers for the LinkedDataApiController split
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 */

namespace AhgRic\Http\Controllers;

use AhgRic\Services\RicSerializationService;
use AhgRic\Services\ShaclValidationService;
use AhgRic\Services\RicEntityService;
use App\Http\Controllers\Controller;

/**
 * Shared base for the controllers split out of LinkedDataApiController: constructor,
 * properties and the helpers used by more than one of them.
 */
abstract class LinkedDataApiControllerBase extends Controller
{
    protected RicSerializationService $serializer;
    protected ShaclValidationService $validator;
    protected RicEntityService $entities;

    /**
     * Map plural URL segments → singular form used in audit logs and JSON
     * responses. Blind rtrim($type, 's') yielded 'activitie' for
     * 'activities'; this map handles the irregular plurals correctly.
     */
    protected const SINGULAR = [
        'places'          => 'place',
        'rules'           => 'rule',
        'activities'      => 'activity',
        'instantiations'  => 'instantiation',
        'agents'          => 'agent',
        'records'         => 'record',
        'repositories'    => 'repository',
        'functions'       => 'function',
        'relations'       => 'relation',
    ];

    /**
     * The identifier a list item gets: the same {RIC_BASE_URI}/{type}/{key}
     * the entity's own document and the graph use, which /ric/{type}/{key}
     * resolves (303 to the API). url('/informationobject/...') pointed at
     * pages that do not exist (OpenRiC probe, 29 December 2026).
     */
    protected static function ricIri(string $type, $key, $fallback = null): string
    {
        return rtrim((string) config('ric.base_uri'), '/') . '/' . $type . '/' . ($key ?: $fallback);
    }

    public function __construct()
    {
        $this->serializer = new RicSerializationService();
        $this->validator = new ShaclValidationService();
        $this->entities = new RicEntityService();
    }

    private static function singularEntityType(string $plural): string
    {
        return self::SINGULAR[$plural] ?? rtrim($plural, 's');
    }
}

<?php

/*
 * heratio#1800 - Request to Exhibit. Anyone, with or without an account, asks
 * for a published museum or gallery item for a place of theirs. The request
 * becomes an ordinary artwork_request marked origin = external, so it lands in
 * the existing review queue and reaches the existing approvers.
 *
 * What the public side may show is deliberately small: the item's title and
 * identifier, and on the receipt only the request's own status and dates -
 * never storage location, value, or anybody else's request.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

namespace AhgArtworkRequest\Services;

use AhgArtworkRequest\Services\ArtworkRequestService as Requests;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\DisclosureGate;
use Illuminate\Support\Facades\DB;

class ExhibitRequestService
{
    /** Answered on every request, whatever the site setting says. */
    public const ALWAYS_REQUIRED = ['security', 'insurance'];

    public static function enabled(): bool
    {
        return AhgSettingsService::getBool('artwork_exhibit_enabled', false);
    }

    /** Condition codes the requester must answer: the compulsory two plus the site's own. */
    public static function requiredConditions(): array
    {
        $extra = array_filter(array_map('trim', explode(',', (string) AhgSettingsService::get('artwork_exhibit_required_conditions', ''))));

        return array_values(array_unique(array_merge(self::ALWAYS_REQUIRED, $extra)));
    }

    /**
     * The item behind a slug when it may be requested: a published museum or
     * gallery record. Null otherwise - the caller answers 404 either way, so
     * a withheld record is not confirmed to exist.
     *
     * @return array{id:int,slug:string,title:string,identifier:string}|null
     */
    public static function requestable(string $slug): ?array
    {
        $id = (int) DB::table('slug')->join('information_object', 'information_object.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)->value('slug.object_id');
        if ($id < 1 || ! DisclosureGate::isPublished($id)) {
            return null;
        }
        $sector = DB::table('display_object_config')->where('object_id', $id)->value('object_type');
        if (! in_array($sector, ['museum', 'gallery'], true)) {
            return null;
        }

        return ['id' => $id, 'slug' => $slug, 'title' => (string) Requests::objectTitle($id), 'identifier' => (string) Requests::objectIdentifier($id)];
    }

    /** Create the external request; returns its receipt token. */
    public static function submit(array $item, array $data): string
    {
        $token = bin2hex(random_bytes(20));
        $conditions = [];
        foreach (array_keys(Requests::conditionOptions()) as $code) {
            $answer = trim((string) ($data['conditions'][$code] ?? ''));
            if ($answer !== '') {
                $conditions[$code] = mb_substr($answer, 0, 2000);
            }
        }

        Requests::create([
            'origin' => 'external',
            'requester_user_id' => \Illuminate\Support\Facades\Auth::id(),
            'requester_name' => $data['requester_name'],
            'requester_email' => $data['requester_email'],
            'organisation' => $data['organisation'] ?? null,
            'requester_phone' => $data['requester_phone'] ?? null,
            'purpose' => $data['purpose'],
            'justification' => $data['reason'],
            'requested_from' => $data['requested_from'],
            'requested_to' => $data['requested_to'],
            'placement_address' => $data['placement_address'],
            'placement_building' => $data['placement_building'] ?? null,
            'placement_floor' => $data['placement_floor'] ?? null,
            'placement_room' => $data['placement_room'] ?? null,
            'placement_responsible' => $data['placement_responsible'],
            'conditions_json' => json_encode($conditions, JSON_UNESCAPED_UNICODE),
            'consent_at' => now()->format('Y-m-d H:i:s'),
            'receipt_token' => $token,
        ], [$item['id']]);

        return $token;
    }

    /**
     * What the receipt shows: the request's own number, status, dates, and
     * the decision per item. Nothing else is selected, so nothing else can leak.
     */
    public static function receipt(string $token): ?array
    {
        $row = DB::table('artwork_request')->where('receipt_token', $token)->where('origin', 'external')
            ->first(['id', 'request_number', 'status', 'requested_from', 'requested_to', 'created_at', 'reviewed_at']);
        if (! $row) {
            return null;
        }
        $items = DB::table('artwork_request_object')->where('request_id', $row->id)->orderBy('id')
            ->get(['object_title', 'object_identifier', 'status'])->all();

        return ['request' => $row, 'items' => $items];
    }
}

<?php

/**
 * ResearchService - Service for Heratio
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



namespace AhgResearch\Services;

use AhgCore\Services\AhgSettingsService;
use AhgResearch\Mail\BookingCancelledMail;
use AhgResearch\Mail\BookingConfirmedMail;
use AhgResearch\Mail\BookingCreatedMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * ResearchService - Core Research Portal Service
 *
 * Handles researcher management, bookings, collections, annotations,
 * citations, saved searches, researcher types, and verification.
 *
 * Migrated from AtoM: ahgResearchPlugin/lib/Services/ResearchService.php
 */
class ResearchService
{
    // =========================================================================
    // RESEARCHER MANAGEMENT
    // =========================================================================

    public function getResearcherByUserId(int $userId): ?object
    {
        return DB::table('research_researcher')->where('user_id', $userId)->first();
    }

    public function getResearcher(int $id): ?object
    {
        return DB::table('research_researcher')->where('id', $id)->first();
    }

    public function getResearcherByEmail(string $email): ?object
    {
        return DB::table('research_researcher')->where('email', $email)->first();
    }

    public function registerResearcher(array $data): int
    {
        // #74 encryption_field_donor_information / personal_notes: encrypt
        // sensitive PII (phone, id_number, notes) on write so direct
        // inserts pass through the same gate the bulk-apply safety net
        // uses. Each call no-ops to plaintext when its category is off.
        $enc = new \AhgCore\Services\EncryptionService();
        $phone = $enc->encrypt(
            \AhgCore\Services\EncryptionService::CATEGORY_DONOR_INFORMATION,
            $data['phone'] ?? null,
            'research_researcher', 'phone', null
        );
        $idNumber = $enc->encrypt(
            \AhgCore\Services\EncryptionService::CATEGORY_DONOR_INFORMATION,
            $data['id_number'] ?? null,
            'research_researcher', 'id_number', null
        );

        $researcherId = DB::table('research_researcher')->insertGetId([
            'user_id' => $data['user_id'],
            'title' => $data['title'] ?? null,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $phone,
            'affiliation_type' => $data['affiliation_type'] ?? 'independent',
            'institution' => $data['institution'] ?? null,
            'department' => $data['department'] ?? null,
            'position' => $data['position'] ?? null,
            'student_id' => $data['student_id'] ?? null,
            'research_interests' => $data['research_interests'] ?? null,
            'current_project' => $data['current_project'] ?? null,
            'orcid_id' => $data['orcid_id'] ?? null,
            'id_type' => ($data['id_type'] ?? null) ?: null,
            'id_number' => $idNumber,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->classifyResearcher($researcherId, (string) $data['email'], $data['affiliation_type'] ?? null);

        // Create access request for researcher approval
        DB::table('access_request')->insert([
            'request_type' => 'researcher',
            'scope_type' => 'single',
            'user_id' => $data['user_id'],
            'requested_classification_id' => 2,
            'current_classification_id' => 1,
            'reason' => 'New researcher registration: ' . $data['first_name'] . ' ' . $data['last_name'],
            'justification' => $data['research_interests'] ?? $data['current_project'] ?? null,
            'urgency' => 'normal',
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->logAudit('create', 'Researcher', $researcherId, [], $data, $data['first_name'] . ' ' . $data['last_name']);
        return $researcherId;
    }

    /**
     * heratio#1769: classify a new registration. A type whose email domains
     * match the address wins (the domain is the evidence); otherwise the
     * affiliation the person chose suggests one. When the matched type is set
     * to auto approve and needs no ID check, a confirmation link goes to the
     * address and the registration is approved once it is followed
     * (confirmEmail) - so nobody is approved on an address they do not hold.
     */
    public function classifyResearcher(int $researcherId, string $email, ?string $affiliation): void
    {
        if (! \AhgCore\Services\UserType::available()) {
            return;
        }
        $type = \AhgCore\Services\UserType::forEmail($email);
        $byDomain = $type !== null;
        $type ??= match ((string) $affiliation) {
            'academic' => DB::table('research_researcher_type')->where('code', 'academic')->first(),
            'student' => DB::table('research_researcher_type')->where('code', 'undergraduate')->first(),
            'school' => DB::table('research_researcher_type')->where('code', 'school')->first(),
            default => null,
        };
        if (! $type) {
            return;
        }
        $update = ['researcher_type_id' => $type->id];
        $verify = $byDomain && ! empty($type->auto_approve) && empty($type->requires_id_verification)
            && \Illuminate\Support\Facades\Schema::hasColumn('research_researcher', 'email_verify_token');
        if ($verify) {
            $update['email_verify_token'] = bin2hex(random_bytes(24));
        }
        DB::table('research_researcher')->where('id', $researcherId)->update($update);

        if ($verify) {
            $link = route('research.confirmEmail', $update['email_verify_token']);
            try {
                \Illuminate\Support\Facades\Mail::raw(
                    __("Please confirm your email address to complete your registration as :type:\n\n:link\n\nIf you did not register, ignore this message.", ['type' => $type->name, 'link' => $link]),
                    fn ($m) => $m->to($email)->subject(__('Confirm your email address'))
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[research] confirmation mail failed', ['researcher' => $researcherId, 'error' => $e->getMessage()]);
            }
        }
    }

    /**
     * The confirmation link was followed: the address is the person's. A type
     * set to auto approve then approves the registration for its term.
     * Returns the researcher row, or null for an unknown token.
     */
    public function confirmEmail(string $token): ?object
    {
        if (! preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }
        $r = DB::table('research_researcher')->where('email_verify_token', $token)->first();
        if (! $r) {
            return null;
        }
        $type = $r->researcher_type_id ? DB::table('research_researcher_type')->where('id', $r->researcher_type_id)->first() : null;
        $update = ['email_verify_token' => null, 'email_verified_at' => now(), 'updated_at' => now()];
        $approve = $type && ! empty($type->auto_approve) && empty($type->requires_id_verification)
            && $r->status === 'pending' && \AhgCore\Services\UserType::forEmail((string) $r->email)?->id === $type->id;
        if ($approve) {
            $update += ['status' => 'approved', 'approved_at' => now(), 'expires_at' => now()->addMonths(max(1, (int) $type->expiry_months))->toDateString()];
            DB::table('access_request')->where('user_id', $r->user_id)->where('request_type', 'researcher')->where('status', 'pending')
                ->update(['status' => 'approved', 'reviewed_at' => now(), 'review_notes' => 'Approved automatically: '.$type->name.', email confirmed', 'updated_at' => now()]);
        }
        DB::table('research_researcher')->where('id', $r->id)->update($update);
        \AhgCore\Services\UserType::forget();
        $this->logAudit('update', 'Researcher', (int) $r->id, ['status' => $r->status], ['status' => $approve ? 'approved' : $r->status, 'email_verified' => true], trim($r->first_name.' '.$r->last_name));

        return DB::table('research_researcher')->where('id', $r->id)->first();
    }

    public function updateResearcher(int $id, array $data): bool
    {
        $oldValues = (array)(DB::table('research_researcher')->where('id', $id)->first() ?? new \stdClass);
        $data['updated_at'] = date('Y-m-d H:i:s');

        // #74 encryption_field_donor_information / personal_notes: same
        // gate as registerResearcher() above - encrypt the registered PII
        // columns when present in the update payload.
        $enc = new \AhgCore\Services\EncryptionService();
        if (array_key_exists('phone', $data)) {
            $data['phone'] = $enc->encrypt(
                \AhgCore\Services\EncryptionService::CATEGORY_DONOR_INFORMATION,
                $data['phone'], 'research_researcher', 'phone', $id
            );
        }
        if (array_key_exists('id_number', $data)) {
            $data['id_number'] = $enc->encrypt(
                \AhgCore\Services\EncryptionService::CATEGORY_DONOR_INFORMATION,
                $data['id_number'], 'research_researcher', 'id_number', $id
            );
        }
        if (array_key_exists('notes', $data)) {
            $data['notes'] = $enc->encrypt(
                \AhgCore\Services\EncryptionService::CATEGORY_PERSONAL_NOTES,
                $data['notes'], 'research_researcher', 'notes', $id
            );
        }

        $result = DB::table('research_researcher')->where('id', $id)->update($data) > 0;
        if ($result) {
            $newValues = (array)(DB::table('research_researcher')->where('id', $id)->first() ?? new \stdClass);
            $this->logAudit('update', 'Researcher', $id, $oldValues, $newValues, ($newValues['first_name'] ?? '') . ' ' . ($newValues['last_name'] ?? ''));
        }
        return $result;
    }

    public function approveResearcher(int $id, int $approvedBy, ?string $expiresAt = null): bool
    {
        $oldValues = (array)(DB::table('research_researcher')->where('id', $id)->first() ?? new \stdClass);
        $result = DB::table('research_researcher')->where('id', $id)->update([
            'status' => 'approved',
            'approved_by' => $approvedBy,
            'approved_at' => date('Y-m-d H:i:s'),
            'expires_at' => $expiresAt ?? date('Y-m-d', strtotime('+1 year')),
        ]) > 0;
        if ($result) {
            $newValues = (array)(DB::table('research_researcher')->where('id', $id)->first() ?? new \stdClass);
            $this->logAudit('approve', 'Researcher', $id, $oldValues, $newValues, ($newValues['first_name'] ?? '') . ' ' . ($newValues['last_name'] ?? ''));
            // Close the registration's access request too, as the automatic approval path does;
            // otherwise the admin banner kept counting it as pending after approval.
            if (! empty($newValues['user_id'])) {
                DB::table('access_request')->where('user_id', $newValues['user_id'])->where('request_type', 'researcher')->where('status', 'pending')
                    ->update(['status' => 'approved', 'reviewed_by' => $approvedBy, 'reviewed_at' => now(), 'updated_at' => now()]);
            }
        }
        return $result;
    }

    public function getResearchers(array $filters = []): array
    {
        $query = DB::table('research_researcher');
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('first_name', 'LIKE', '%' . $filters['search'] . '%')
                  ->orWhere('last_name', 'LIKE', '%' . $filters['search'] . '%')
                  ->orWhere('email', 'LIKE', '%' . $filters['search'] . '%');
            });
        }
        return $query->orderBy('last_name')->get()->toArray();
    }

    // =========================================================================
    // READING ROOMS & BOOKINGS
    // =========================================================================

    public function getReadingRooms(bool $activeOnly = true): array
    {
        $query = DB::table('research_reading_room');
        if ($activeOnly) $query->where('is_active', 1);
        return $query->orderBy('name')->get()->toArray();
    }

    public function getReadingRoom(int $id): ?object
    {
        return DB::table('research_reading_room')->where('id', $id)->first();
    }

    public function createBooking(array $data): int
    {
        $bookingId = DB::table('research_booking')->insertGetId([
            'researcher_id' => $data['researcher_id'],
            'reading_room_id' => $data['reading_room_id'],
            'booking_date' => $data['booking_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'purpose' => $data['purpose'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->logAudit('create', 'ResearchBooking', $bookingId, [], $data, 'Booking ' . $data['booking_date']);

        $this->sendBookingMail($bookingId, fn ($b) => new BookingCreatedMail($b));

        return $bookingId;
    }

    public function addMaterialRequest(int $bookingId, int $objectId, ?string $notes = null): int
    {
        return DB::table('research_material_request')->insertGetId([
            'booking_id' => $bookingId,
            'object_id' => $objectId,
            'notes' => $notes,
            'status' => 'requested',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getBooking(int $id): ?object
    {
        $booking = DB::table('research_booking as b')
            ->join('research_researcher as r', 'b.researcher_id', '=', 'r.id')
            ->join('research_reading_room as rm', 'b.reading_room_id', '=', 'rm.id')
            ->where('b.id', $id)
            // The researcher_* aliases are what the booking views read. The bare
            // first_name / last_name / email / institution are kept alongside
            // them because other callers of getBooking() use those names; the
            // aliases are additive, not a rename. researcher_name has no column
            // at all - it is composed here so every screen composes it the same
            // way (#1478).
            ->select('b.*', 'r.first_name', 'r.last_name', 'r.email', 'r.institution',
                DB::raw("TRIM(CONCAT(COALESCE(r.first_name, ''), ' ', COALESCE(r.last_name, ''))) as researcher_name"),
                'r.email as researcher_email',
                'r.institution as researcher_institution',
                'rm.name as room_name', 'rm.location as room_location')
            ->first();
        if ($booking) {
            $booking->materials = DB::table('research_material_request as m')
                ->leftJoin('information_object_i18n as i18n', function ($join) {
                    $join->on('m.object_id', '=', 'i18n.id')->where('i18n.culture', '=', 'en');
                })
                ->where('m.booking_id', $id)
                ->select('m.*', 'i18n.title as object_title')
                ->get()->toArray();
        }
        return $booking;
    }

    public function getResearcherBookings(int $researcherId, ?string $status = null): array
    {
        $query = DB::table('research_booking as b')
            ->join('research_reading_room as rm', 'b.reading_room_id', '=', 'rm.id')
            ->where('b.researcher_id', $researcherId);
        if ($status) $query->where('b.status', $status);
        return $query->select('b.*', 'rm.name as room_name')
            ->orderBy('b.booking_date', 'desc')->get()->toArray();
    }

    public function confirmBooking(int $id, int $confirmedBy): bool
    {
        $oldValues = (array)(DB::table('research_booking')->where('id', $id)->first() ?? new \stdClass);
        $result = DB::table('research_booking')->where('id', $id)->update([
            'status' => 'confirmed',
            'confirmed_by' => $confirmedBy,
            'confirmed_at' => date('Y-m-d H:i:s'),
        ]) > 0;
        if ($result) {
            $newValues = (array)(DB::table('research_booking')->where('id', $id)->first() ?? new \stdClass);
            $this->logAudit('confirm', 'ResearchBooking', $id, $oldValues, $newValues, null);

            $this->sendBookingMail($id, fn ($b) => new BookingConfirmedMail($b));
        }
        return $result;
    }

    public function cancelBooking(int $id, ?string $reason = null): bool
    {
        $oldValues = (array)(DB::table('research_booking')->where('id', $id)->first() ?? new \stdClass);
        $result = DB::table('research_booking')->where('id', $id)->update([
            'status' => 'cancelled',
            'cancelled_at' => date('Y-m-d H:i:s'),
            'cancellation_reason' => $reason,
        ]) > 0;
        if ($result) {
            $newValues = (array)(DB::table('research_booking')->where('id', $id)->first() ?? new \stdClass);
            $this->logAudit('cancel', 'ResearchBooking', $id, $oldValues, $newValues, null);

            $this->sendBookingMail($id, fn ($b) => new BookingCancelledMail($b, $reason));
        }
        return $result;
    }

    /**
     * Dispatch a booking-related email when research_email_notifications is enabled.
     *
     * Gated, idempotent against missing recipient address, and never throws -
     * mail-delivery failure must not roll back the booking action that triggered it.
     */
    protected function sendBookingMail(int $bookingId, callable $mailableFactory): void
    {
        if (!AhgSettingsService::getBool('research_email_notifications', true)) {
            return;
        }

        try {
            $booking = $this->getBooking($bookingId);
            if (!$booking || empty($booking->email)) {
                return;
            }

            Mail::to($booking->email)->queue($mailableFactory($booking));
        } catch (\Throwable $e) {
            Log::warning('[research] booking mail failed', [
                'booking_id' => $bookingId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function checkIn(int $bookingId): bool
    {
        return DB::table('research_booking')->where('id', $bookingId)
            ->update(['checked_in_at' => date('Y-m-d H:i:s')]) > 0;
    }

    public function checkOut(int $bookingId): bool
    {
        return DB::table('research_booking')->where('id', $bookingId)->update([
            'status' => 'completed',
            'checked_out_at' => date('Y-m-d H:i:s'),
        ]) > 0;
    }

    // =========================================================================
    // SAVED SEARCHES
    // =========================================================================

    public function saveSearch(int $researcherId, array $data): int
    {
        return DB::table('research_saved_search')->insertGetId([
            'researcher_id' => $researcherId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'search_query' => $data['search_query'],
            'search_filters' => isset($data['search_filters']) ? json_encode($data['search_filters']) : null,
            'alert_enabled' => $data['alert_enabled'] ?? 0,
            'is_public' => empty($data['is_public']) ? 0 : 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getSavedSearches(int $researcherId): array
    {
        return DB::table('research_saved_search')
            ->where('researcher_id', $researcherId)
            ->orderBy('created_at', 'desc')
            ->get()->toArray();
    }

    public function deleteSavedSearch(int $id, int $researcherId): bool
    {
        return DB::table('research_saved_search')
            ->where('id', $id)
            ->where('researcher_id', $researcherId)
            ->delete() > 0;
    }

    // =========================================================================
    // COLLECTIONS (Evidence Sets)
    // =========================================================================

    public function createCollection(int $researcherId, array $data): int
    {
        return DB::table('research_collection')->insertGetId([
            'researcher_id' => $researcherId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_public' => $data['is_public'] ?? 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getCollections(int $researcherId): array
    {
        // items_count is rendered on the collections list and was never
        // computed, so every collection showed 0 items (#1478).
        $query = DB::table('research_collection')->where('researcher_id', $researcherId);

        if (Schema::hasTable('research_collection_item')) {
            $query->select('research_collection.*')->selectSub(
                DB::table('research_collection_item')
                    ->whereColumn('research_collection_item.collection_id', 'research_collection.id')
                    ->selectRaw('COUNT(*)'),
                'items_count'
            );
        }

        return $query->orderBy('name')->get()->toArray();
    }

    public function getCollection(int $id): ?object
    {
        $collection = DB::table('research_collection')->where('id', $id)->first();
        if ($collection) {
            $collection->items = DB::table('research_collection_item as ci')
                ->leftJoin('information_object as io', 'ci.object_id', '=', 'io.id')
                ->leftJoin('information_object_i18n as i18n', function ($join) {
                    $join->on('ci.object_id', '=', 'i18n.id')->where('i18n.culture', '=', 'en');
                })
                ->leftJoin('slug as s', 'ci.object_id', '=', 's.object_id')
                ->leftJoin('term_i18n as lod', function ($join) {
                    $join->on('io.level_of_description_id', '=', 'lod.id')->where('lod.culture', '=', 'en');
                })
                ->where('ci.collection_id', $id)
                ->select('ci.*', 'i18n.title as object_title', 's.slug as object_slug', 'io.identifier', 'lod.name as level_of_description')
                ->orderBy('ci.created_at')
                ->get()->toArray();
        }
        return $collection;
    }

    public function addToCollection(int $collectionId, int $objectId, ?string $notes = null): int
    {
        return DB::table('research_collection_item')->insertGetId([
            'collection_id' => $collectionId,
            'object_id' => $objectId,
            'notes' => $notes ?? '',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function removeFromCollection(int $collectionId, int $objectId): bool
    {
        return DB::table('research_collection_item')
            ->where('collection_id', $collectionId)
            ->where('object_id', $objectId)
            ->delete() > 0;
    }

    public function getCollectionFindingAidData(int $collectionId, int $researcherId): ?array
    {
        $collection = DB::table('research_collection')
            ->where('id', $collectionId)
            ->where('researcher_id', $researcherId)
            ->first();
        if (!$collection) return null;

        $items = DB::table('research_collection_item as ci')
            ->leftJoin('information_object as io', 'ci.object_id', '=', 'io.id')
            ->leftJoin('information_object_i18n as i18n', function ($join) {
                $join->on('ci.object_id', '=', 'i18n.id')->where('i18n.culture', '=', 'en');
            })
            ->leftJoin('slug as s', 'ci.object_id', '=', 's.object_id')
            ->where('ci.collection_id', $collectionId)
            ->select('ci.*', 'i18n.title as object_title', 'io.identifier', 's.slug as object_slug',
                'i18n.scope_and_content', 'i18n.extent_and_medium')
            ->orderBy('ci.created_at')
            ->get()->toArray();

        return [
            'collection' => $collection,
            'items' => $items,
        ];
    }

    // =========================================================================
    // ANNOTATIONS
    // =========================================================================

    public function getAnnotations(int $researcherId): array
    {
        return DB::table('research_annotation as a')
            ->leftJoin('slug as s', 'a.object_id', '=', 's.object_id')
            ->leftJoin('information_object_i18n as i18n', function ($j) {
                $j->on('a.object_id', '=', 'i18n.id')->where('i18n.culture', '=', 'en');
            })
            ->leftJoin('research_collection as rc', 'a.collection_id', '=', 'rc.id')
            ->leftJoin('digital_object as master_do', function ($j) {
                $j->on('a.object_id', '=', 'master_do.object_id')
                  ->where('master_do.usage_id', '=', 140); // master
            })
            ->leftJoin('digital_object as thumb', function ($j) {
                $j->on('master_do.id', '=', 'thumb.parent_id')
                  ->where('thumb.usage_id', '=', 141); // reference image
            })
            ->where('a.researcher_id', $researcherId)
            ->select('a.*', 's.slug as object_slug', 'i18n.title as object_title',
                'rc.name as collection_name',
                DB::raw("CONCAT(TRIM(TRAILING '/' FROM thumb.path), '/', thumb.name) as thumbnail_path"))
            ->orderBy('a.created_at', 'desc')
            ->get()->toArray();
    }

    public function searchAnnotations(int $researcherId, string $query): array
    {
        return DB::table('research_annotation as a')
            ->leftJoin('slug as s', 'a.object_id', '=', 's.object_id')
            ->leftJoin('information_object_i18n as i18n', function ($j) {
                $j->on('a.object_id', '=', 'i18n.id')->where('i18n.culture', '=', 'en');
            })
            ->leftJoin('research_collection as rc', 'a.collection_id', '=', 'rc.id')
            ->leftJoin('digital_object as master_do', function ($j) {
                $j->on('a.object_id', '=', 'master_do.object_id')
                  ->where('master_do.usage_id', '=', 140); // master
            })
            ->leftJoin('digital_object as thumb', function ($j) {
                $j->on('master_do.id', '=', 'thumb.parent_id')
                  ->where('thumb.usage_id', '=', 141); // reference image
            })
            ->where('a.researcher_id', $researcherId)
            ->where(function ($q) use ($query) {
                $q->where('a.title', 'LIKE', '%' . $query . '%')
                  ->orWhere('a.content', 'LIKE', '%' . $query . '%')
                  ->orWhere('a.tags', 'LIKE', '%' . $query . '%');
            })
            ->select('a.*', 's.slug as object_slug', 'i18n.title as object_title',
                'rc.name as collection_name',
                DB::raw("CONCAT(TRIM(TRAILING '/' FROM thumb.path), '/', thumb.name) as thumbnail_path"))
            ->orderBy('a.created_at', 'desc')
            ->get()->toArray();
    }

    /**
     * Annotations the user drew on images in the record viewer (Mirador,
     * table ahg_iiif_annotation), for the read-only list in the notebook.
     * Only the user's own rows: the notebook is personal, and public rows by
     * others are already shown on the records themselves.
     *
     * $visibility takes the notebook's values; 'shared' matches the viewer's
     * 'project'. $query matches the comment text or the record title.
     *
     * @return array<int, object{id:int, uuid:string, text:string, tags:array, visibility:string, created_at:string, object_id:?int, object_title:?string, object_slug:?string}>
     */
    public function getImageAnnotations(int $userId, ?string $query = null, ?string $visibility = null): array
    {
        if (! Schema::hasTable('ahg_iiif_annotation')) {
            return [];
        }

        $rows = DB::table('ahg_iiif_annotation')
            ->where('created_by', $userId)
            ->when($visibility, fn ($q) => $q->where('visibility', $visibility === 'shared' ? 'project' : $visibility))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            // ponytail: newest 500 only; add paging if anyone draws more.
            ->limit(500)
            ->get(['id', 'uuid', 'target_iri', 'information_object_id', 'visibility', 'body_json', 'created_at']);

        $resolver = \AhgAnnotations\Services\AnnotationTargetResolver::class;
        $items = $rows->map(function ($row) use ($resolver) {
            [$text, $tags] = $this->imageAnnotationText((string) $row->body_json);
            $ioId = $row->information_object_id
                ?: (class_exists($resolver) ? $resolver::resolveIoId((string) $row->target_iri) : null);

            return (object) [
                'id' => (int) $row->id,
                'uuid' => $row->uuid,
                'text' => $text,
                'tags' => $tags,
                'visibility' => $row->visibility,
                'created_at' => $row->created_at,
                'object_id' => $ioId ? (int) $ioId : null,
                'object_title' => null,
                'object_slug' => null,
            ];
        });

        $ioIds = $items->pluck('object_id')->filter()->unique()->values()->all();
        if ($ioIds) {
            $culture = app()->getLocale();
            $titles = DB::table('information_object_i18n')
                ->whereIn('id', $ioIds)
                ->whereIn('culture', array_unique([$culture, 'en']))
                ->get(['id', 'culture', 'title'])
                ->groupBy('id')
                ->map(fn ($g) => optional($g->firstWhere('culture', $culture) ?: $g->first())->title);
            $slugs = DB::table('slug')->whereIn('object_id', $ioIds)->pluck('slug', 'object_id');
            foreach ($items as $item) {
                if ($item->object_id) {
                    $item->object_title = $titles[$item->object_id] ?? null;
                    $item->object_slug = $slugs[$item->object_id] ?? null;
                }
            }
        }

        if ($query !== null && trim($query) !== '') {
            $needle = trim($query);
            $items = $items->filter(fn ($i) => stripos($i->text, $needle) !== false
                || stripos((string) $i->object_title, $needle) !== false);
        }

        return $items->values()->all();
    }

    /**
     * Plain comment text and tags from a stored W3C annotation document.
     * The editor saves HTML in TextualBody.value; tags are bodies with
     * purpose 'tagging'.
     *
     * @return array{0:string, 1:array<int,string>}
     */
    private function imageAnnotationText(string $bodyJson): array
    {
        $doc = json_decode($bodyJson, true);
        $bodies = is_array($doc) ? ($doc['body'] ?? []) : [];
        if (! is_array($bodies) || isset($bodies['type']) || isset($bodies['value'])) {
            $bodies = is_array($bodies) ? [$bodies] : [];
        }

        $texts = [];
        $tags = [];
        foreach ($bodies as $b) {
            if (! is_array($b) || ! isset($b['value']) || ! is_string($b['value'])) {
                continue;
            }
            $plain = html_entity_decode(strip_tags(preg_replace('~<(br|/p|/div|/li)[^>]*>~i', ' ', $b['value'])), ENT_QUOTES | ENT_HTML5);
            $plain = trim(preg_replace('/\s+/u', ' ', $plain));
            if ($plain === '') {
                continue;
            }
            if (($b['purpose'] ?? '') === 'tagging') {
                $tags[] = $plain;
            } else {
                $texts[] = $plain;
            }
        }

        return [implode(' ', $texts), $tags];
    }

    public function deleteAnnotation(int $id, int $researcherId): bool
    {
        return DB::table('research_annotation')
            ->where('id', $id)
            ->where('researcher_id', $researcherId)
            ->delete() > 0;
    }

    // =========================================================================
    // CITATIONS
    // =========================================================================

    public function generateCitation(int $objectId, string $style): array
    {
        $obj = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($join) {
                $join->on('io.id', '=', 'i18n.id')->where('i18n.culture', '=', 'en');
            })
            ->leftJoin('repository as rep', 'io.repository_id', '=', 'rep.id')
            ->leftJoin('actor_i18n as repo_name', function ($join) {
                $join->on('rep.id', '=', 'repo_name.id')->where('repo_name.culture', '=', 'en');
            })
            ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
            ->where('io.id', $objectId)
            ->select('io.*', 'i18n.title', 'i18n.scope_and_content',
                'repo_name.authorized_form_of_name as repository_name', 's.slug')
            ->first();

        if (!$obj) return ['error' => 'Object not found'];

        $title = $obj->title ?? 'Untitled';
        $repo = $obj->repository_name ?? '';
        $identifier = $obj->identifier ?? '';
        $accessDate = date('j F Y');
        $url = config('app.url') . '/' . ($obj->slug ?? $objectId);

        return match ($style) {
            'chicago' => ['citation' => "$title. $identifier. $repo. Accessed $accessDate. $url.", 'style' => 'Chicago'],
            'mla' => ['citation' => "\"$title.\" $repo, $identifier. Web. $accessDate. <$url>.", 'style' => 'MLA'],
            'turabian' => ['citation' => "$title. $identifier. $repo. $url.", 'style' => 'Turabian'],
            'apa' => ['citation' => "$repo. ($accessDate). $title [$identifier]. Retrieved from $url", 'style' => 'APA'],
            'harvard' => ['citation' => "$repo ($accessDate) $title [$identifier]. Available at: $url (Accessed: $accessDate).", 'style' => 'Harvard'],
            'unisa' => ['citation' => "$repo. $title. $identifier. [Online]. Available: $url [$accessDate].", 'style' => 'UNISA'],
            default => ['citation' => "$title. $identifier. $repo. $url.", 'style' => $style],
        };
    }

    public function logCitation(?int $researcherId, int $objectId, string $style, string $citation): void
    {
        try {
            DB::table('research_citation_log')->insert([
                'researcher_id' => $researcherId,
                'object_id' => $objectId,
                'citation_style' => $style,
                'citation_text' => $citation,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Exception $e) {
            // Silent - citation logging is non-critical
        }
    }

    // =========================================================================
    // RESEARCHER TYPES
    // =========================================================================

    public function getResearcherTypes(): array
    {
        return DB::table('research_researcher_type')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()->toArray();
    }

    public function getResearcherType(int $id): ?object
    {
        return DB::table('research_researcher_type')->where('id', $id)->first();
    }

    public function createResearcherType(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        return DB::table('research_researcher_type')->insertGetId($data);
    }

    public function updateResearcherType(int $id, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return DB::table('research_researcher_type')->where('id', $id)->update($data) > 0;
    }

    // =========================================================================
    // API KEYS
    // =========================================================================

    public function getApiKeys(int $researcherId): array
    {
        $researcher = DB::table('research_researcher')->where('id', $researcherId)->first();
        if (!$researcher) return [];

        return DB::table('ahg_api_key')
            ->where('user_id', $researcher->user_id)
            ->orderBy('created_at', 'desc')
            ->get()->toArray();
    }

    public function generateApiKey(int $researcherId, string $name, array $permissions = [], ?string $expiresAt = null): array
    {
        // Get user_id from researcher
        $researcher = DB::table('research_researcher')->where('id', $researcherId)->first();
        if (!$researcher) {
            return ['key' => null, 'error' => 'Researcher not found'];
        }

        $rawKey = 'rk_' . bin2hex(random_bytes(32));
        $hashedKey = hash('sha256', $rawKey);
        $prefix = substr($rawKey, 0, 8);

        // Map research permissions to API scopes
        $scopes = [];
        if (in_array('read', $permissions)) $scopes = array_merge($scopes, ['read', 'search']);
        if (in_array('write', $permissions)) $scopes = array_merge($scopes, ['write', 'create', 'update']);
        if (in_array('search', $permissions)) $scopes[] = 'search';
        $scopes = array_unique($scopes);

        DB::table('ahg_api_key')->insert([
            'user_id' => $researcher->user_id,
            'name' => $name,
            'api_key' => $hashedKey,
            'api_key_prefix' => $prefix,
            'scopes' => json_encode($scopes),
            'rate_limit' => 1000,
            'expires_at' => $expiresAt,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['key' => $rawKey];
    }

    public function revokeApiKey(int $keyId, int $researcherId): bool
    {
        $researcher = DB::table('research_researcher')->where('id', $researcherId)->first();
        if (!$researcher) return false;

        return DB::table('ahg_api_key')
            ->where('id', $keyId)
            ->where('user_id', $researcher->user_id)
            ->update(['is_active' => 0, 'updated_at' => now()]) > 0;
    }

    // =========================================================================
    // DASHBOARD
    // =========================================================================

    public function getDashboardStats(): array
    {
        return [
            'total_researchers' => DB::table('research_researcher')->where('status', 'approved')->count(),
            'today_bookings' => DB::table('research_booking')
                ->where('booking_date', date('Y-m-d'))
                ->whereIn('status', ['pending', 'confirmed'])->count(),
            'week_bookings' => DB::table('research_booking')
                ->whereBetween('booking_date', [date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))])
                ->whereIn('status', ['pending', 'confirmed'])->count(),
            'pending_requests' => DB::table('research_researcher')->where('status', 'pending')->count(),
        ];
    }

    public function getEnhancedDashboardData(int $researcherId): array
    {
        $data = [];

        $data['unread_notifications'] = DB::table('research_notification')
            ->where('researcher_id', $researcherId)
            ->where('is_read', 0)
            ->count();

        $data['recent_activity'] = DB::table('research_activity_log')
            ->where('researcher_id', $researcherId)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()->toArray();

        $data['upcoming_bookings'] = DB::table('research_booking as b')
            ->join('research_reading_room as rm', 'b.reading_room_id', '=', 'rm.id')
            ->where('b.researcher_id', $researcherId)
            ->where('b.booking_date', '>=', date('Y-m-d'))
            ->whereIn('b.status', ['pending', 'confirmed'])
            ->select('b.*', 'rm.name as room_name')
            ->orderBy('b.booking_date')
            ->limit(5)
            ->get()->toArray();

        $data['recent_collections'] = DB::table('research_collection')
            ->where('researcher_id', $researcherId)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()->toArray();

        $data['recent_journal_entries'] = DB::table('research_journal_entry')
            ->where('researcher_id', $researcherId)
            ->orderBy('entry_date', 'desc')
            ->limit(5)
            ->get()->toArray();

        $data['recent_notes'] = DB::table('research_annotation')
            ->where('researcher_id', $researcherId)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()->toArray();

        $data['search_alerts'] = DB::table('research_saved_search')
            ->where('researcher_id', $researcherId)
            ->where('alert_enabled', 1)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()->toArray();

        $data['pending_invitations'] = DB::table('research_project_collaborator as pc')
            ->join('research_project as p', 'p.id', '=', 'pc.project_id')
            ->where('pc.researcher_id', $researcherId)
            ->where('pc.status', 'invited')
            ->select('pc.*', 'p.title as project_title')
            ->orderBy('pc.invited_at', 'desc')
            ->limit(5)
            ->get()->toArray();

        return $data;
    }

    // =========================================================================
    // HTML SANITIZATION
    // =========================================================================

    public function sanitizeHtml(string $html): string
    {
        // Delegate to the shared DOM-based allow-list sanitiser so research
        // narrative fields share the exact same policy as actor/archival ones
        // (#1309 follow-up; the old strip_tags + regex pass was bypassable via
        // HTML-entity-encoded javascript: URLs).
        return \AhgCore\Support\HtmlSanitizer::clean($html) ?? '';
    }

    // =========================================================================
    // AUDIT LOGGING
    // =========================================================================

    protected function logAudit(string $action, string $objectType, int $objectId, array $oldValues, array $newValues, ?string $description): void
    {
        try {
            DB::table('research_activity_log')->insert([
                'action' => $action,
                'object_type' => $objectType,
                'object_id' => $objectId,
                'researcher_id' => null,
                'old_values' => json_encode($oldValues),
                'new_values' => json_encode($newValues),
                'description' => $description,
                'ip_address' => request()->ip(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Exception $e) {
            // Silent - audit logging should not break the application
        }
    }
}

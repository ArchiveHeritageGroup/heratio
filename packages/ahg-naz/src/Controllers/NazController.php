<?php

/**
 * NazController - Controller for Heratio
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

namespace AhgNaz\Controllers;

use App\Http\Controllers\Controller;
use AhgCore\Services\EncryptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;
use AhgNaz\Services\NazRecordService;

class NazController extends Controller
{
    private EncryptionService $enc;

    public function __construct()
    {
        $this->enc = new EncryptionService();
    }

    // ─── helpers ──────────────────────────────────────────────────────

    /**
     * Write an entry to naz_audit_log.
     */
    private function audit(string $action, string $entityType, int $entityId, ?array $old = null, ?array $new = null, ?string $notes = null): void
    {
        DB::table('naz_audit_log')->insert([
            'action_type' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'user_id' => Auth::id(),
            'ip_address' => request()->ip(),
            'old_value' => $old ? json_encode($old) : null,
            'new_value' => $new ? json_encode($new) : null,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }

    /**
     * Get a single config value.
     */
    private function cfg(string $key, ?string $default = null): ?string
    {
        $row = DB::table('naz_config')->where('config_key', $key)->first();

        return $row ? $row->config_value : $default;
    }

    // ─── PII encryption helpers ──────────────────────────────────────
    //
    // #754: naz_researcher PII stored unencrypted at rest.
    // EncryptionService gates all writes (insert/update) and decrypts on
    // read so the UI stays human-readable.  Each encrypt() call no-ops
    // to plaintext when its category is off - the same gate ahg-research
    // uses, so both modules share the same policy.
    //
    // PII columns: phone, passport_number, national_id, address (contact),
    //              notes (personal).

    /**
     * Encrypt a PII field on write.  Idempotent - already-encrypted values
     * pass through unchanged.  No-ops when the category gate is off.
     */
    private function encryptPii(string $category, ?string $value, ?string $table = 'naz_researcher', ?string $column = null, $id = null): ?string
    {
        return $this->enc->encrypt($category, $value, $table, $column, $id);
    }

    /**
     * Decrypt a PII field on read.  Pass-through for plain (no sentinel)
     * legacy rows so the view layer gets human-readable strings regardless
     * of whether the operator has enabled encryption.
     */
    private function decryptPii(string $category, ?string $stored, $id = null): ?string
    {
        return $this->enc->decrypt($category, $stored, 'naz_researcher', null, $id);
    }

    /**
     * Decrypt all PII columns on a naz_researcher row for display.  Returns
     * a stdClass clone - the DB row is never modified.  Read-only.
     */
    private function decryptResearcherPii(object $row): object
    {
        $r = clone $row;
        $id = $r->id ?? null;
        if (isset($r->phone))           $r->phone           = $this->decryptPii(EncryptionService::CATEGORY_CONTACT_DETAILS, $r->phone, $id);
        if (isset($r->passport_number)) $r->passport_number = $this->decryptPii(EncryptionService::CATEGORY_CONTACT_DETAILS, $r->passport_number, $id);
        if (isset($r->national_id))     $r->national_id     = $this->decryptPii(EncryptionService::CATEGORY_CONTACT_DETAILS, $r->national_id, $id);
        if (isset($r->address))         $r->address         = $this->decryptPii(EncryptionService::CATEGORY_CONTACT_DETAILS, $r->address, $id);
        if (isset($r->notes))           $r->notes           = $this->decryptPii(EncryptionService::CATEGORY_PERSONAL_NOTES, $r->notes, $id);

        return $r;
    }

    /**
     * Encrypt PII fields present in a data array before a DB insert/update.
     * Only fields that are array keys are encrypted - nulls and absent
     * fields are left alone.  Mirrors the gate used by ahg-research so
     * both modules share the same policy.
     */
    private function encryptResearcherPii(array $data, int $id = null): array
    {
        // CATEGORY_CONTACT_DETAILS: phone, passport_number, national_id, address
        foreach (['phone', 'passport_number', 'national_id', 'address'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null) {
                $data[$field] = $this->enc->encrypt(
                    EncryptionService::CATEGORY_CONTACT_DETAILS,
                    (string) $data[$field],
                    'naz_researcher',
                    $field,
                    $id
                );
            }
        }

        // CATEGORY_PERSONAL_NOTES: notes
        if (array_key_exists('notes', $data) && $data['notes'] !== null) {
            $data['notes'] = $this->enc->encrypt(
                EncryptionService::CATEGORY_PERSONAL_NOTES,
                (string) $data['notes'],
                'naz_researcher',
                'notes',
                $id
            );
        }

        return $data;
    }

    // ─── Dashboard ───────────────────────────────────────────────────

    public function index()
    {
        $stats = [
            'closures' => [
                'active' => DB::table('naz_closure_period')->where('status', 'active')->count(),
                'expiring_soon' => DB::table('naz_closure_period')
                    ->where('status', 'active')
                    ->whereNotNull('end_date')
                    ->where('end_date', '<=', now()->addYear())
                    ->count(),
            ],
            'permits' => [
                'active' => DB::table('naz_research_permit')->whereIn('status', ['approved', 'active'])->count(),
                'pending' => DB::table('naz_research_permit')->where('status', 'pending')->count(),
            ],
            'researchers' => [
                'total' => DB::table('naz_researcher')->where('status', 'active')->count(),
                'local' => DB::table('naz_researcher')->where('status', 'active')->where('researcher_type', 'local')->count(),
                'foreign' => DB::table('naz_researcher')->where('status', 'active')->where('researcher_type', 'foreign')->count(),
            ],
            'transfers' => [
                'pending' => DB::table('naz_transfer')->whereIn('status', ['proposed', 'scheduled', 'in_transit'])->count(),
                'this_year' => DB::table('naz_transfer')->where('status', 'accessioned')->whereYear('actual_date', now()->year)->count(),
            ],
            'schedules' => DB::table('naz_records_schedule')->where('status', 'active')->count(),
            'protected' => DB::table('naz_protected_record')->where('status', 'active')->count(),
        ];

        $pendingPermits = DB::table('naz_research_permit as p')
            ->leftJoin('naz_researcher as r', 'p.researcher_id', '=', 'r.id')
            ->where('p.status', 'pending')
            ->orderByDesc('p.created_at')
            ->limit(5)
            ->select('p.*', 'r.first_name', 'r.last_name', 'r.researcher_type')
            ->get();

        $expiringClosures = DB::table('naz_closure_period as cp')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'cp.information_object_id', app()->getLocale()))
            ->where('cp.status', 'active')
            ->whereNotNull('cp.end_date')
            ->where('cp.end_date', '<=', now()->addYear())
            ->orderBy('cp.end_date')
            ->limit(5)
            ->select('cp.*', I18nFallback::col('ioi', 'title', 'record_title'))
            ->get();

        $compliance = [
            'status' => 'compliant',
            'issues' => [],
            'warnings' => [],
        ];

        $overdueClosures = DB::table('naz_closure_period')
            ->where('status', 'active')
            ->whereNotNull('end_date')
            ->where('end_date', '<', now())
            ->count();
        if ($overdueClosures > 0) {
            $compliance['issues'][] = "{$overdueClosures} active closure period(s) past end date - review for release.";
        }

        $overduePermits = DB::table('naz_research_permit')
            ->where('status', 'active')
            ->where('end_date', '<', now())
            ->count();
        if ($overduePermits > 0) {
            $compliance['warnings'][] = "{$overduePermits} active research permit(s) past expiry date.";
        }

        $overdueTransfers = DB::table('naz_transfer')
            ->whereIn('status', ['proposed', 'scheduled'])
            ->whereNotNull('proposed_date')
            ->where('proposed_date', '<', now())
            ->count();
        if ($overdueTransfers > 0) {
            $compliance['warnings'][] = "{$overdueTransfers} transfer(s) past proposed date.";
        }

        if (! empty($compliance['issues'])) {
            $compliance['status'] = 'non_compliant';
        } elseif (! empty($compliance['warnings'])) {
            $compliance['status'] = 'warning';
        }

        $configRows = DB::table('naz_config')->pluck('config_value', 'config_key')->toArray();
        $config = [
            'closure_period_years' => $configRows['closure_period_years'] ?? 25,
            'foreign_permit_fee_usd' => $configRows['foreign_permit_fee_usd'] ?? 200,
            'permit_validity_months' => $configRows['permit_validity_months'] ?? 12,
        ];

        return view('naz::index', compact('stats', 'pendingPermits', 'expiringClosures', 'compliance', 'config'));
    }

    // ─── Config (Settings) ──────────────────────────────────────────

    public function config()
    {
        $config = DB::table('naz_config')->pluck('config_value', 'config_key')->all();

        return view('naz::config', compact('config'));
    }

    public function configStore(Request $request)
    {
        // The form posts one field per setting, as the PSIS settings page did.
        $data = $request->validate(NazRecordService::CONFIG_RULES);

        foreach (NazRecordService::saveConfig($data) as $key => $c) {
            $this->audit('update', 'config', $c['id'], ['value' => $c['old']], ['value' => $c['new']], "Config key: {$key}");
        }

        return redirect()->route('ahgnaz.config')->with('success', __('Settings saved.'));
    }

    // ─── Closure Periods ────────────────────────────────────────────

    public function closures(Request $request)
    {
        $query = DB::table('naz_closure_period as cp')
            ->leftJoin('information_object as io', 'cp.information_object_id', '=', 'io.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', app()->getLocale()))
            ->select('cp.*', I18nFallback::col('ioi', 'title', 'io_title'));

        if ($status = $request->get('status')) {
            $query->where('cp.status', $status);
        }
        if ($type = $request->get('closure_type')) {
            $query->where('cp.closure_type', $type);
        }
        if ($search = $request->get('query')) {
            $query->where(function ($q) use ($search) {
                $q->where('ioi.title', 'like', "%{$search}%")
                    ->orWhere('cp.closure_reason', 'like', "%{$search}%")
                    ->orWhere('cp.authority_reference', 'like', "%{$search}%");
            });
        }

        $sort = $request->get('sort', 'start_date');
        $dir = $request->get('sortDir', 'desc');
        $allowed = ['start_date', 'end_date', 'closure_type', 'status', 'created_at'];
        if (in_array($sort, $allowed)) {
            $query->orderBy("cp.{$sort}", $dir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderByDesc('cp.start_date');
        }

        $page = max(1, (int) $request->get('page', 1));
        $limit = max(1, min(100, (int) $request->get('limit', 25)));
        $total = $query->count();
        $closures = $query->offset(($page - 1) * $limit)->limit($limit)->get();

        $currentStatus = $request->get('status');
        $currentType = $request->get('closure_type', $request->get('type'));

        return view('naz::closures', compact('closures', 'total', 'page', 'limit', 'currentStatus', 'currentType'));
    }

    public function closureCreate()
    {
        return view('naz::closure-create', ['closureTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('naz_closure_type', [])]);
    }

    public function closureStore(Request $request)
    {
        $data = $request->validate([
            'information_object_id' => 'required|integer|exists:information_object,id',
            'closure_type' => 'required|string|max:50',
            'closure_reason' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'years' => 'nullable|integer|min:0',
            'authority_reference' => 'nullable|string|max:100',
            'review_date' => 'nullable|date',
            'status' => 'nullable|string|max:42',
            'release_notes' => 'nullable|string',
        ]);

        $data['created_by'] = Auth::id();
        $data['created_at'] = now();
        $data['updated_at'] = now();

        $id = DB::table('naz_closure_period')->insertGetId($data);

        $this->audit('create', 'closure_period', $id, null, $data);

        return redirect()->route('ahgnaz.closures')->with('success', __('Closure period created.'));
    }

    public function closureEdit(int $id)
    {
        $closure = DB::table('naz_closure_period')->where('id', $id)->firstOrFail();

        $ioTitle = DB::table('information_object_i18n')
            ->where('id', $closure->information_object_id)
            ->where('culture', app()->getLocale())
            ->value('title');

        return view('naz::closure-edit', compact('closure', 'ioTitle') + [
            'closureTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('naz_closure_type', []),
            'closureStatusOptions' => \AhgCore\Support\DropdownOptions::resolve('naz_closure_status', []),
        ]);
    }

    public function closureUpdate(Request $request, int $id)
    {
        $old = DB::table('naz_closure_period')->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'closure_type' => 'required|string|max:50',
            'closure_reason' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'years' => 'nullable|integer|min:0',
            'authority_reference' => 'nullable|string|max:100',
            'review_date' => 'nullable|date',
            'status' => 'nullable|string|max:42',
            'release_notes' => 'nullable|string',
            'released_by' => 'nullable|integer',
            'released_at' => 'nullable|date',
        ]);

        $data['updated_at'] = now();

        DB::table('naz_closure_period')->where('id', $id)->update($data);

        $this->audit('update', 'closure_period', $id, (array) $old, $data);

        return redirect()->route('ahgnaz.closure-edit', $id)->with('success', __('Closure period updated.'));
    }

    /** Dropdown Manager labels for the register and view pages, keyed by stored code. */
    private function labels(): array
    {
        $out = [];
        foreach (['protection_type', 'schedule_status', 'disposal_action', 'record_classification', 'access_restriction', 'transfer_status', 'transfer_type'] as $t) {
            $out[$t] = \AhgCore\Support\DropdownOptions::resolve('naz_'.$t, []);
        }

        return $out;
    }

    // ─── Protected Records ──────────────────────────────────────────

    public function protectedRecords(Request $request)
    {
        $query = DB::table('naz_protected_record as pr')
            ->leftJoin('information_object as io', 'pr.information_object_id', '=', 'io.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', app()->getLocale()))
            ->select('pr.*', I18nFallback::col('ioi', 'title', 'io_title'));

        if ($status = $request->get('status')) {
            $query->where('pr.status', $status);
        }
        if ($type = $request->get('protection_type')) {
            $query->where('pr.protection_type', $type);
        }
        if ($search = $request->get('query')) {
            $query->where(function ($q) use ($search) {
                $q->where('ioi.title', 'like', "%{$search}%")
                    ->orWhere('pr.protection_reason', 'like', "%{$search}%")
                    ->orWhere('pr.authority_reference', 'like', "%{$search}%");
            });
        }

        $sort = $request->get('sort', 'protection_start');
        $dir = $request->get('sortDir', 'desc');
        $allowed = ['protection_start', 'protection_end', 'protection_type', 'status', 'created_at'];
        if (in_array($sort, $allowed)) {
            $query->orderBy("pr.{$sort}", $dir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderByDesc('pr.protection_start');
        }

        $page = max(1, (int) $request->get('page', 1));
        $limit = max(1, min(100, (int) $request->get('limit', 25)));
        $total = $query->count();
        $rows = $query->offset(($page - 1) * $limit)->limit($limit)->get();

        return view('naz::protected-records', compact('rows', 'total', 'page', 'limit') + ['labels' => $this->labels()]);
    }

    // ─── Retention Schedules ────────────────────────────────────────

    public function schedules(Request $request)
    {
        $query = DB::table('naz_records_schedule');

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($action = $request->get('disposal_action')) {
            $query->where('disposal_action', $action);
        }
        if ($search = $request->get('query')) {
            $query->where(function ($q) use ($search) {
                $q->where('schedule_number', 'like', "%{$search}%")
                    ->orWhere('agency_name', 'like', "%{$search}%")
                    ->orWhere('record_series', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $sort = $request->get('sort', 'schedule_number');
        $dir = $request->get('sortDir', 'asc');
        $allowed = ['schedule_number', 'agency_name', 'record_series', 'disposal_action', 'status', 'effective_date', 'created_at'];
        if (in_array($sort, $allowed)) {
            $query->orderBy($sort, $dir === 'desc' ? 'desc' : 'asc');
        } else {
            $query->orderBy('schedule_number');
        }

        $page = max(1, (int) $request->get('page', 1));
        $limit = max(1, min(100, (int) $request->get('limit', 25)));
        $total = $query->count();
        $rows = $query->offset(($page - 1) * $limit)->limit($limit)->get();

        return view('naz::schedules', compact('rows', 'total', 'page', 'limit') + ['labels' => $this->labels()]);
    }

    public function scheduleCreate()
    {
        return view('naz::schedule-create', [
            'disposalActionOptions' => \AhgCore\Support\DropdownOptions::resolve('naz_disposal_action', []),
            'classificationOptions' => \AhgCore\Support\DropdownOptions::resolve('naz_record_classification', []),
            'accessRestrictionOptions' => \AhgCore\Support\DropdownOptions::resolve('naz_access_restriction', []),
        ]);
    }

    public function scheduleStore(Request $request)
    {
        $data = $request->validate([
            'schedule_number' => 'nullable|string|max:50|unique:naz_records_schedule,schedule_number',
            'agency_name' => 'required|string|max:255',
            'agency_code' => 'nullable|string|max:50',
            'record_series' => 'required|string|max:255',
            'description' => 'nullable|string',
            'retention_period_active' => 'required|integer|min:0',
            'retention_period_semi' => 'nullable|integer|min:0',
            'disposal_action' => 'required|string|max:43',
            'legal_authority' => 'nullable|string',
            'classification' => 'nullable|string|max:46',
            'access_restriction' => 'nullable|string|max:45',
            'approved_by' => 'nullable|string|max:255',
            'approval_date' => 'nullable|date',
            'effective_date' => 'nullable|date',
            'review_date' => 'nullable|date',
            'status' => 'nullable|string|max:52',
            'notes' => 'nullable|string',
        ]);

        $data = NazRecordService::withNumber($data, 'naz_records_schedule', 'schedule_number', 'RS');
        $data['created_by'] = Auth::id();
        $data['created_at'] = now();
        $data['updated_at'] = now();

        $id = DB::table('naz_records_schedule')->insertGetId($data);

        $this->audit('create', 'records_schedule', $id, null, $data);

        return redirect()->route('ahgnaz.schedule-view', $id)->with('success', __('Retention schedule created.'));
    }

    public function scheduleView(int $id)
    {
        $schedule = DB::table('naz_records_schedule')->where('id', $id)->firstOrFail();

        $transfers = DB::table('naz_transfer')
            ->where('schedule_id', $id)
            ->orderByDesc('proposed_date')
            ->get();

        return view('naz::schedule-view', compact('schedule', 'transfers') + ['labels' => $this->labels()]);
    }

    public function scheduleUpdate(Request $request, int $id)
    {
        $old = DB::table('naz_records_schedule')->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'agency_name' => 'required|string|max:255',
            'agency_code' => 'nullable|string|max:50',
            'record_series' => 'required|string|max:255',
            'description' => 'nullable|string',
            'retention_period_active' => 'required|integer|min:0',
            'retention_period_semi' => 'nullable|integer|min:0',
            'disposal_action' => 'required|string|max:43',
            'legal_authority' => 'nullable|string',
            'classification' => 'nullable|string|max:46',
            'access_restriction' => 'nullable|string|max:45',
            'approved_by' => 'nullable|string|max:255',
            'approval_date' => 'nullable|date',
            'effective_date' => 'nullable|date',
            'review_date' => 'nullable|date',
            'status' => 'nullable|string|max:52',
            'notes' => 'nullable|string',
        ]);

        $data['updated_at'] = now();

        DB::table('naz_records_schedule')->where('id', $id)->update($data);

        $this->audit('update', 'records_schedule', $id, (array) $old, $data);

        return redirect()->route('ahgnaz.schedule-view', $id)->with('success', __('Retention schedule updated.'));
    }

    /** Approves a retention schedule, as PSIS does from the schedule page. */
    public function scheduleApprove(Request $request, int $id, \AhgNaz\Services\NazStatusService $status)
    {
        $old = DB::table('naz_records_schedule')->where('id', $id)->firstOrFail();
        $request->validate(['approved_by' => 'required|string|max:255', 'effective_date' => 'nullable|date']);
        $done = $status->approveSchedule($old, (string) $request->input('approved_by'), $request->input('effective_date'), (int) Auth::id());

        return redirect()->route('ahgnaz.schedule-view', $id)
            ->with($done ? 'success' : 'error', $done ? __('Retention schedule approved.') : __('This schedule is already approved.'));
    }

    // ─── Research Permits ───────────────────────────────────────────

    public function permits(Request $request)
    {
        $query = DB::table('naz_research_permit as p')
            ->leftJoin('naz_researcher as r', 'p.researcher_id', '=', 'r.id')
            ->select('p.*', 'r.first_name as researcher_first', 'r.last_name as researcher_last', 'r.email as researcher_email');

        if ($status = $request->get('status')) {
            $query->where('p.status', $status);
        }
        if ($type = $request->get('permit_type')) {
            $query->where('p.permit_type', $type);
        }
        if ($search = $request->get('query')) {
            $query->where(function ($q) use ($search) {
                $q->where('p.permit_number', 'like', "%{$search}%")
                    ->orWhere('p.research_topic', 'like', "%{$search}%")
                    ->orWhere('r.first_name', 'like', "%{$search}%")
                    ->orWhere('r.last_name', 'like', "%{$search}%");
            });
        }

        $sort = $request->get('sort', 'start_date');
        $dir = $request->get('sortDir', 'desc');
        $allowed = ['permit_number', 'start_date', 'end_date', 'permit_type', 'status', 'created_at'];
        if (in_array($sort, $allowed)) {
            $query->orderBy("p.{$sort}", $dir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderByDesc('p.start_date');
        }

        $page = max(1, (int) $request->get('page', 1));
        $limit = max(1, min(100, (int) $request->get('limit', 25)));
        $total = $query->count();
        $permits = $query->offset(($page - 1) * $limit)->limit($limit)->get();

        $currentStatus = $request->get('status');
        $currentType = $request->get('permit_type');

        return view('naz::permits', compact('permits', 'total', 'page', 'limit', 'currentStatus', 'currentType'));
    }

    public function permitCreate()
    {
        $researchers = DB::table('naz_researcher')
            ->where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'email', 'researcher_type']);

        return view('naz::permit-create', compact('researchers') + ['permitTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('naz_permit_type', [])]);
    }

    public function permitStore(Request $request)
    {
        $data = $request->validate([
            'permit_number' => 'nullable|string|max:50|unique:naz_research_permit,permit_number',
            'researcher_id' => 'required|integer|exists:naz_researcher,id',
            'permit_type' => 'required|string|max:36',
            'research_topic' => 'required|string|max:500',
            'research_purpose' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'fee_amount' => 'nullable|numeric|min:0',
            'fee_currency' => 'nullable|string|max:3',
            'fee_paid' => 'nullable|boolean',
            'fee_receipt' => 'nullable|string|max:100',
            'payment_date' => 'nullable|date',
            'status' => 'nullable|string|max:58',
            'collections_access' => 'nullable|string',
            'restrictions' => 'nullable|string',
        ]);

        if (isset($data['collections_access']) && is_string($data['collections_access'])) {
            $decoded = json_decode($data['collections_access'], true);
            $data['collections_access'] = $decoded !== null ? json_encode($decoded) : json_encode([]);
        }

        $data = NazRecordService::withNumber($data, 'naz_research_permit', 'permit_number', 'NAZ-RP');
        $data['fee_paid'] = $request->boolean('fee_paid') ? 1 : 0;
        $data['created_by'] = Auth::id();
        $data['created_at'] = now();
        $data['updated_at'] = now();

        $id = DB::table('naz_research_permit')->insertGetId($data);

        $this->audit('create', 'research_permit', $id, null, $data);

        return redirect()->route('ahgnaz.permit-view', $id)->with('success', __('Research permit created.'));
    }

    public function permitView(int $id)
    {
        $permit = DB::table('naz_research_permit')->where('id', $id)->firstOrFail();

        $researcher = DB::table('naz_researcher')->where('id', $permit->researcher_id)->first();

        $visits = DB::table('naz_research_visit')
            ->where('permit_id', $id)
            ->orderByDesc('visit_date')
            ->get();

        return view('naz::permit-view', compact('permit', 'researcher', 'visits'));
    }

    public function permitUpdate(Request $request, int $id)
    {
        $old = DB::table('naz_research_permit')->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'permit_type' => 'required|string|max:36',
            'research_topic' => 'required|string|max:500',
            'research_purpose' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'fee_amount' => 'nullable|numeric|min:0',
            'fee_currency' => 'nullable|string|max:3',
            'fee_paid' => 'nullable|boolean',
            'fee_receipt' => 'nullable|string|max:100',
            'payment_date' => 'nullable|date',
            'approved_by' => 'nullable|integer',
            'approved_date' => 'nullable|date',
            'status' => 'nullable|string|max:58',
            'rejection_reason' => 'nullable|string',
            'collections_access' => 'nullable|string',
            'restrictions' => 'nullable|string',
        ]);

        if (isset($data['collections_access']) && is_string($data['collections_access'])) {
            $decoded = json_decode($data['collections_access'], true);
            $data['collections_access'] = $decoded !== null ? json_encode($decoded) : json_encode([]);
        }

        $data['fee_paid'] = $request->boolean('fee_paid') ? 1 : 0;
        $data['updated_at'] = now();

        DB::table('naz_research_permit')->where('id', $id)->update($data);

        $this->audit('update', 'research_permit', $id, (array) $old, $data);

        return redirect()->route('ahgnaz.permit-view', $id)->with('success', __('Research permit updated.'));
    }

    // ─── Researchers ────────────────────────────────────────────────

    public function researchers(Request $request)
    {
        $query = DB::table('naz_researcher');

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($type = $request->get('researcher_type')) {
            $query->where('researcher_type', $type);
        }
        if ($search = $request->get('query')) {
            $query->where(function ($q) use ($search) {
                // Search uses decrypted values; encrypted values are
                // unsearchable until a full decryption sweep is run.
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('institution', 'like', "%{$search}%");
            });
        }

        $sort = $request->get('sort', 'last_name');
        $dir = $request->get('sortDir', 'asc');
        $allowed = ['last_name', 'first_name', 'email', 'institution', 'researcher_type', 'status', 'registration_date', 'created_at'];
        if (in_array($sort, $allowed)) {
            $query->orderBy($sort, $dir === 'desc' ? 'desc' : 'asc');
        } else {
            $query->orderBy('last_name');
        }

        $page = max(1, (int) $request->get('page', 1));
        $limit = max(1, min(100, (int) $request->get('limit', 25)));
        $total = $query->count();
        $rows = $query->offset(($page - 1) * $limit)->limit($limit)->get();

        return view('naz::researchers', compact('rows', 'total', 'page', 'limit'));
    }

    public function researcherCreate()
    {
        return view('naz::researcher-create', ['researcher' => null]);
    }

    /**
     * Edit an existing researcher - #1478.
     *
     * researcherUpdate() has always existed, complete with validation, PII
     * encryption and an audit entry, and there was no GET form and no route
     * that could reach it. The researcher view's Edit button pointed at
     * `ahgnaz.researcher-edit`, which was never defined, so that page threw a
     * RouteNotFoundException for every researcher rather than rendering.
     *
     * PII is decrypted for the form exactly as researcherView does it,
     * otherwise the operator would be shown ciphertext and would save it back.
     */
    public function researcherEdit(int $id)
    {
        $row = DB::table('naz_researcher')->where('id', $id)->firstOrFail();

        return view('naz::researcher-create', [
            'researcher' => $this->decryptResearcherPii($row),
        ]);
    }

    public function researcherStore(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'nullable|integer',
            'researcher_type' => 'required|string|max:37',
            'title' => 'nullable|string|max:20',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'nationality' => 'nullable|string|max:100',
            'passport_number' => 'nullable|string|max:50',
            'national_id' => 'nullable|string|max:50',
            'institution' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'research_interests' => 'nullable|string',
            'registration_date' => 'required|date',
            'status' => 'nullable|string|max:47',
            'notes' => 'nullable|string',
        ]);

        // #754: encrypt sensitive PII before writing to DB.
        // CATEGORY_CONTACT_DETAILS: phone, passport_number, national_id, address.
        // CATEGORY_PERSONAL_NOTES: notes.
        // Each call no-ops to plaintext when its category is off, so the
        // same gate the bulk-apply safety-net uses protects direct inserts.
        $data = $this->encryptResearcherPii($data);

        $data['created_by'] = Auth::id();
        $data['created_at'] = now();
        $data['updated_at'] = now();

        $id = DB::table('naz_researcher')->insertGetId($data);

        $this->audit('create', 'researcher', $id, null, $data);

        return redirect()->route('ahgnaz.researcher-view', $id)->with('success', __('Researcher registered.'));
    }

    public function researcherView(int $id)
    {
        $row = DB::table('naz_researcher')->where('id', $id)->firstOrFail();
        // #754: decrypt PII for human-readable display.  isCiphertext guard
        // ensures plain (no-sentinel) legacy rows pass through unchanged.
        $researcher = $this->decryptResearcherPii($row);

        $permits = DB::table('naz_research_permit')
            ->where('researcher_id', $id)
            ->orderByDesc('start_date')
            ->get();

        // #1478 The visits table on this page read material_consulted, purpose
        // and status; naz_research_visit has none of the three, so three of its
        // four columns were blank or "-" on every visit ever shown.
        //
        //  - what was consulted is materials_provided, falling back to what was
        //    requested when nothing was recorded as handed over;
        //  - the purpose belongs to the PERMIT the visit was made under;
        //  - a visit has no status column, but it has check-in and check-out
        //    times, which say exactly where the visit got to. It is derived
        //    rather than invented, and never borrows the permit's status -
        //    that describes the permit, not the visit.
        $visits = DB::table('naz_research_visit as v')
            ->leftJoin('naz_research_permit as p', 'v.permit_id', '=', 'p.id')
            ->where('v.researcher_id', $id)
            ->orderByDesc('v.visit_date')
            ->limit(50)
            ->select(
                'v.*',
                DB::raw("COALESCE(NULLIF(v.materials_provided, ''), v.materials_requested) as material_consulted"),
                'p.research_purpose as purpose',
                DB::raw("CASE
                    WHEN v.check_out_time IS NOT NULL THEN 'completed'
                    WHEN v.check_in_time IS NOT NULL THEN 'in_progress'
                    ELSE 'scheduled' END as status")
            )
            ->get();

        return view('naz::researcher-view', compact('researcher', 'permits', 'visits'));
    }

    public function researcherUpdate(Request $request, int $id)
    {
        $old = DB::table('naz_researcher')->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'user_id' => 'nullable|integer',
            'researcher_type' => 'required|string|max:37',
            'title' => 'nullable|string|max:20',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'nationality' => 'nullable|string|max:100',
            'passport_number' => 'nullable|string|max:50',
            'national_id' => 'nullable|string|max:50',
            'institution' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'research_interests' => 'nullable|string',
            'registration_date' => 'required|date',
            'status' => 'nullable|string|max:47',
            'notes' => 'nullable|string',
        ]);

        // #754: encrypt sensitive PII on update - same gate as researcherStore().
        $data = $this->encryptResearcherPii($data, $id);

        $data['updated_at'] = now();

        DB::table('naz_researcher')->where('id', $id)->update($data);

        $this->audit('update', 'researcher', $id, (array) $old, $data);

        return redirect()->route('ahgnaz.researcher-view', $id)->with('success', __('Researcher updated.'));
    }

    // ─── Transfers ──────────────────────────────────────────────────

    public function transfers(Request $request)
    {
        $query = DB::table('naz_transfer as t')
            ->leftJoin('naz_records_schedule as s', 't.schedule_id', '=', 's.id')
            ->select('t.*', 's.schedule_number', 's.agency_name as schedule_agency');

        if ($status = $request->get('status')) {
            $query->where('t.status', $status);
        }
        if ($type = $request->get('transfer_type')) {
            $query->where('t.transfer_type', $type);
        }
        if ($search = $request->get('query')) {
            $query->where(function ($q) use ($search) {
                $q->where('t.transfer_number', 'like', "%{$search}%")
                    ->orWhere('t.transferring_agency', 'like', "%{$search}%")
                    ->orWhere('t.description', 'like', "%{$search}%")
                    ->orWhere('t.accession_number', 'like', "%{$search}%");
            });
        }

        $sort = $request->get('sort', 'proposed_date');
        $dir = $request->get('sortDir', 'desc');
        $allowed = ['transfer_number', 'transferring_agency', 'transfer_type', 'proposed_date', 'actual_date', 'status', 'created_at'];
        if (in_array($sort, $allowed)) {
            $query->orderBy("t.{$sort}", $dir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderByDesc('t.proposed_date');
        }

        $page = max(1, (int) $request->get('page', 1));
        $limit = max(1, min(100, (int) $request->get('limit', 25)));
        $total = $query->count();
        $transfers = $query->offset(($page - 1) * $limit)->limit($limit)->get();

        $currentStatus = $request->get('status');
        $currentType = $request->get('transfer_type');

        return view('naz::transfers', compact('transfers', 'total', 'page', 'limit', 'currentStatus', 'currentType'));
    }

    public function transferCreate()
    {
        $schedules = DB::table('naz_records_schedule')
            ->whereIn('status', ['active', 'approved'])
            ->orderBy('schedule_number')
            ->get(['id', 'schedule_number', 'agency_name', 'record_series']);

        return view('naz::transfer-create', compact('schedules') + ['transferTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('naz_transfer_type', [])]);
    }

    public function transferStore(Request $request)
    {
        $data = $request->validate([
            'transfer_number' => 'nullable|string|max:50|unique:naz_transfer,transfer_number',
            'transferring_agency' => 'required|string|max:255',
            'agency_contact' => 'nullable|string|max:255',
            'agency_email' => 'nullable|email|max:255',
            'agency_phone' => 'nullable|string|max:50',
            'schedule_id' => 'nullable|integer|exists:naz_records_schedule,id',
            'transfer_type' => 'nullable|string|max:45',
            'description' => 'nullable|string',
            'date_range_start' => 'nullable|date',
            'date_range_end' => 'nullable|date|after_or_equal:date_range_start',
            'quantity_linear_metres' => 'nullable|numeric|min:0',
            'quantity_boxes' => 'nullable|integer|min:0',
            'quantity_items' => 'nullable|integer|min:0',
            'contains_restricted' => 'nullable|boolean',
            'restriction_details' => 'nullable|string',
            'accession_number' => 'nullable|string|max:100',
            'proposed_date' => 'nullable|date',
            'actual_date' => 'nullable|date',
            'received_by' => 'nullable|integer',
            'status' => 'nullable|string|max:79',
            'location_assigned' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $data = NazRecordService::withNumber($data, 'naz_transfer', 'transfer_number', 'TR');
        $data['contains_restricted'] = $request->boolean('contains_restricted') ? 1 : 0;
        $data['created_by'] = Auth::id();
        $data['created_at'] = now();
        $data['updated_at'] = now();

        $id = DB::table('naz_transfer')->insertGetId($data);

        $items = $request->input('items', []);
        foreach ($items as $item) {
            if (empty($item['series_title'])) {
                continue;
            }
            DB::table('naz_transfer_item')->insert([
                'transfer_id' => $id,
                'series_title' => $item['series_title'],
                'description' => $item['description'] ?? null,
                'date_range' => $item['date_range'] ?? null,
                'quantity' => $item['quantity'] ?? 1,
                'format' => $item['format'] ?? null,
                'condition_notes' => $item['condition_notes'] ?? null,
                'access_restriction' => $item['access_restriction'] ?? 'open',
                'restriction_end_date' => $item['restriction_end_date'] ?? null,
                'information_object_id' => $item['information_object_id'] ?? null,
                'created_at' => now(),
            ]);
        }

        $this->audit('create', 'transfer', $id, null, $data);

        return redirect()->route('ahgnaz.transfer-view', $id)->with('success', __('Transfer created.'));
    }

    public function transferView(int $id)
    {
        $transfer = DB::table('naz_transfer')->where('id', $id)->firstOrFail();

        $schedule = $transfer->schedule_id
            ? DB::table('naz_records_schedule')->where('id', $transfer->schedule_id)->first()
            : null;

        $items = DB::table('naz_transfer_item')
            ->where('transfer_id', $id)
            ->orderBy('id')
            ->get();

        return view('naz::transfer-view', compact('transfer', 'schedule', 'items') + ['labels' => $this->labels(), 'statusOptions' => app(\AhgNaz\Services\NazStatusService::class)->transferStatusOptions()]);
    }

    /** Changes a transfer's status, as PSIS does from the transfer page. */
    public function transferStatus(Request $request, int $id, \AhgNaz\Services\NazStatusService $status)
    {
        $old = DB::table('naz_transfer')->where('id', $id)->firstOrFail();
        $input = $request->validate([
            'status' => ['required', \Illuminate\Validation\Rule::in(array_map('strval', array_keys($status->transferStatusOptions())))],
            'accession_number' => 'nullable|required_if:status,accessioned|string|max:100',
            'location_assigned' => 'nullable|string|max:255',
            'rejection_reason' => 'nullable|string|max:5000',
        ]);
        $status->changeTransferStatus($old, $input['status'], $input, (int) Auth::id());

        return redirect()->route('ahgnaz.transfer-view', $id)->with('success', __('Transfer status updated.'));
    }

    public function transferUpdate(Request $request, int $id)
    {
        $old = DB::table('naz_transfer')->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'transferring_agency' => 'required|string|max:255',
            'agency_contact' => 'nullable|string|max:255',
            'agency_email' => 'nullable|email|max:255',
            'agency_phone' => 'nullable|string|max:50',
            'schedule_id' => 'nullable|integer|exists:naz_records_schedule,id',
            'transfer_type' => 'nullable|string|max:45',
            'description' => 'nullable|string',
            'date_range_start' => 'nullable|date',
            'date_range_end' => 'nullable|date|after_or_equal:date_range_start',
            'quantity_linear_metres' => 'nullable|numeric|min:0',
            'quantity_boxes' => 'nullable|integer|min:0',
            'quantity_items' => 'nullable|integer|min:0',
            'contains_restricted' => 'nullable|boolean',
            'restriction_details' => 'nullable|string',
            'accession_number' => 'nullable|string|max:100',
            'proposed_date' => 'nullable|date',
            'actual_date' => 'nullable|date',
            'received_by' => 'nullable|integer',
            'status' => 'nullable|string|max:79',
            'rejection_reason' => 'nullable|string',
            'location_assigned' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $data['contains_restricted'] = $request->boolean('contains_restricted') ? 1 : 0;
        $data['updated_at'] = now();

        DB::table('naz_transfer')->where('id', $id)->update($data);

        $this->audit('update', 'transfer', $id, (array) $old, $data);

        return redirect()->route('ahgnaz.transfer-view', $id)->with('success', __('Transfer updated.'));
    }

    // ─── Reports ───────────────────────────────────────────────────

    public function reports(Request $request)
    {
        $reportType = $request->get('type', 'summary');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $reportData = [];

        switch ($reportType) {
            case 'closures':
                $q = DB::table('naz_closure_period')
                    ->select('status', DB::raw('COUNT(*) as total'))
                    ->groupBy('status');
                if ($dateFrom) {
                    $q->where('start_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->where('start_date', '<=', $dateTo);
                }
                $reportData['closures_by_status'] = $q->get();

                $reportData['closures_expiring'] = DB::table('naz_closure_period')
                    ->where('status', 'active')
                    ->whereNotNull('end_date')
                    ->where('end_date', '<=', now()->addMonths(6))
                    ->orderBy('end_date')
                    ->get();
                break;

            case 'protected':
                $q = DB::table('naz_protected_record')
                    ->select('protection_type', 'status', DB::raw('COUNT(*) as total'))
                    ->groupBy('protection_type', 'status');
                $reportData['protected_by_type'] = $q->get();

                $reportData['protected_reviews_due'] = DB::table('naz_protected_record')
                    ->where('status', 'active')
                    ->whereNotNull('review_date')
                    ->where('review_date', '<=', now()->addMonths(3))
                    ->orderBy('review_date')
                    ->get();
                break;

            case 'schedules':
                $reportData['schedules_by_status'] = DB::table('naz_records_schedule')
                    ->select('status', DB::raw('COUNT(*) as total'))
                    ->groupBy('status')
                    ->get();

                $reportData['schedules_by_action'] = DB::table('naz_records_schedule')
                    ->select('disposal_action', DB::raw('COUNT(*) as total'))
                    ->groupBy('disposal_action')
                    ->get();

                $reportData['schedules_reviews_due'] = DB::table('naz_records_schedule')
                    ->where('status', 'active')
                    ->whereNotNull('review_date')
                    ->where('review_date', '<=', now()->addMonths(3))
                    ->orderBy('review_date')
                    ->get();
                break;

            case 'permits':
                $reportData['permits_by_status'] = DB::table('naz_research_permit')
                    ->select('status', DB::raw('COUNT(*) as total'))
                    ->groupBy('status')
                    ->get();

                $reportData['permits_by_type'] = DB::table('naz_research_permit')
                    ->select('permit_type', DB::raw('COUNT(*) as total'))
                    ->groupBy('permit_type')
                    ->get();

                $q = DB::table('naz_research_visit')
                    ->select(DB::raw('DATE_FORMAT(visit_date, "%Y-%m") as month'), DB::raw('COUNT(*) as total'));
                if ($dateFrom) {
                    $q->where('visit_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->where('visit_date', '<=', $dateTo);
                }
                $reportData['visits_by_month'] = $q->groupBy('month')->orderBy('month')->get();
                break;

            case 'transfers':
                $reportData['transfers_by_status'] = DB::table('naz_transfer')
                    ->select('status', DB::raw('COUNT(*) as total'))
                    ->groupBy('status')
                    ->get();

                $reportData['transfers_by_type'] = DB::table('naz_transfer')
                    ->select('transfer_type', DB::raw('COUNT(*) as total'))
                    ->groupBy('transfer_type')
                    ->get();

                $reportData['transfers_volume'] = DB::table('naz_transfer')
                    ->select(
                        DB::raw('SUM(quantity_linear_metres) as total_metres'),
                        DB::raw('SUM(quantity_boxes) as total_boxes'),
                        DB::raw('SUM(quantity_items) as total_items'),
                        DB::raw('COUNT(*) as total_transfers')
                    )
                    ->first();
                break;

            case 'audit':
                $q = DB::table('naz_audit_log')
                    ->select('action_type', 'entity_type', DB::raw('COUNT(*) as total'))
                    ->groupBy('action_type', 'entity_type');
                if ($dateFrom) {
                    $q->where('created_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->where('created_at', '<=', $dateTo.' 23:59:59');
                }
                $reportData['audit_summary'] = $q->get();

                $q2 = DB::table('naz_audit_log')
                    ->select(DB::raw('DATE(created_at) as log_date'), DB::raw('COUNT(*) as total'))
                    ->groupBy('log_date')
                    ->orderByDesc('log_date')
                    ->limit(30);
                if ($dateFrom) {
                    $q2->where('created_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q2->where('created_at', '<=', $dateTo.' 23:59:59');
                }
                $reportData['audit_by_day'] = $q2->get();
                break;

            default: // summary
                $reportData['totals'] = [
                    'closures_active' => DB::table('naz_closure_period')->where('status', 'active')->count(),
                    'protected_active' => DB::table('naz_protected_record')->where('status', 'active')->count(),
                    'schedules_active' => DB::table('naz_records_schedule')->where('status', 'active')->count(),
                    'permits_active' => DB::table('naz_research_permit')->where('status', 'approved')->count(),
                    'researchers_active' => DB::table('naz_researcher')->where('status', 'active')->count(),
                    'transfers_total' => DB::table('naz_transfer')->count(),
                    'visits_total' => DB::table('naz_research_visit')->count(),
                    'audit_entries' => DB::table('naz_audit_log')->count(),
                ];
                break;
        }

        return view('naz::reports', compact('reportType', 'dateFrom', 'dateTo', 'reportData'));
    }

    // ─── Audit Log ──────────────────────────────────────────────────

    public function auditLog(Request $request)
    {
        $query = DB::table('naz_audit_log');

        if ($actionType = $request->get('action_type')) {
            $query->where('action_type', $actionType);
        }
        if ($entityType = $request->get('entity_type')) {
            $query->where('entity_type', $entityType);
        }
        if ($userId = $request->get('user_id')) {
            $query->where('user_id', $userId);
        }
        if ($dateFrom = $request->get('date_from')) {
            $query->where('created_at', '>=', $dateFrom);
        }
        if ($dateTo = $request->get('date_to')) {
            $query->where('created_at', '<=', $dateTo.' 23:59:59');
        }

        $query->orderByDesc('created_at');

        $page = max(1, (int) $request->get('page', 1));
        $limit = max(1, min(100, (int) $request->get('limit', 50)));
        $total = $query->count();
        $rows = $query->offset(($page - 1) * $limit)->limit($limit)->get();

        return view('naz::audit-log', compact('rows', 'total', 'page', 'limit'));
    }
}
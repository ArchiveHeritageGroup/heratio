<?php

/**
 * UserController - Controller for Heratio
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

namespace AhgUserManage\Controllers;

use AhgCore\Pagination\SimplePager;
use AhgCore\Services\SettingHelper;
use AhgUserManage\Services\UserBrowseService;
use AhgUserManage\Services\UserService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

class UserController extends Controller
{
    protected UserService $service;

    public function __construct()
    {
        $this->service = new UserService(app()->getLocale());
    }

    public function browse(Request $request)
    {
        $culture = app()->getLocale();
        $browseService = new UserBrowseService($culture);

        // The page's buttons send filter=onlyActive|onlyInactive; status=
        // (active|inactive|all) is still accepted.
        $status = match ($request->get('filter')) {
            'onlyInactive' => 'inactive',
            'onlyActive' => 'active',
            default => in_array($request->get('status'), ['active', 'inactive', 'all'], true) ? $request->get('status') : 'active',
        };

        $result = $browseService->browse([
            'page' => $request->get('page', 1),
            'limit' => $request->get('limit', SettingHelper::hitsPerPage()),
            'sort' => $request->get('sort', 'alphabetic'),
            'subquery' => $request->get('subquery', ''),
            'status' => $status,
        ]);

        $pager = new SimplePager($result);

        return view('ahg-user-manage::browse', [
            'pager' => $pager,
            'currentUserId' => auth()->id(),
            'sortOptions' => [
                'alphabetic' => 'Name',
                'lastUpdated' => 'Date modified',
                'email' => 'Email',
            ],
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $user = $this->service->getBySlug($slug);
        if (! $user) {
            abort(404);
        }

        $culture = app()->getLocale();
        $apiKeys = DB::table('property')
            ->tap(fn ($q) => I18nFallback::join($q, 'property_i18n', 'property.id', $culture, required: true))
            ->where('property.object_id', $user->id)
            ->whereIn('property.name', ['RestApiKey', 'OaiApiKey'])
            ->pluck(I18nFallback::col('property_i18n', 'value', 'value'), 'property.name');

        $viewData = [
            'user' => $user,
            'groups' => collect($user->groups),
        ];
        // Old-style keys stored on the user (from AtoM) are not accepted by the
        // API; real keys live in ahg_api_key, managed here by administrators.
        $viewData['legacyKeys'] = $apiKeys->isNotEmpty();
        if (\AhgCore\Services\AclService::isAdministrator(auth()->user())) {
            $viewData['keyManager'] = app(\AhgApi\Controllers\KeyPageController::class)->managerData((int) $user->id) + [
                'storeUrl' => route('user.api-keys.store', $user->slug),
                'revokeRoute' => fn ($id) => route('user.api-keys.revoke', [$user->slug, $id]),
            ];
        } else {
            $viewData['keyCount'] = DB::table('ahg_api_key')->where('user_id', $user->id)->where('is_active', 1)->count();
        }

        // Security clearance - only when the package + table are present.
        $viewData['clearance'] = null;
        if (class_exists(\AhgSecurityClearance\Services\SecurityClearanceService::class)
            && \Illuminate\Support\Facades\Schema::hasTable('user_security_clearance')) {
            try {
                $svc = app(\AhgSecurityClearance\Services\SecurityClearanceService::class);
                $viewData['clearance'] = $svc->getUserClearanceRecord($user->id);
            } catch (\Throwable $e) {
                $viewData['clearance'] = null;
            }
        }

        return view('ahg-user-manage::show', $viewData);
    }

    public function create()
    {
        return view('ahg-user-manage::edit', [
            'user' => null,
            'assignableGroups' => $this->service->getAssignableGroups(),
            'availableLanguages' => $this->service->getAvailableLanguages(),
        ]);
    }

    public function edit(string $slug)
    {
        $user = $this->service->getBySlug($slug);
        if (! $user) {
            abort(404);
        }

        return view('ahg-user-manage::edit', [
            'user' => $user,
            'assignableGroups' => $this->service->getAssignableGroups(),
            'availableLanguages' => $this->service->getAvailableLanguages(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255|unique:user,username',
            'email' => 'required|email|max:255|unique:user,email',
            'password' => 'required|string|min:6',
            'confirm_password' => 'nullable|same:password',
            'authorized_form_of_name' => 'nullable|string|max:1024',
            'contact_telephone' => 'nullable|string|max:255',
            'contact_fax' => 'nullable|string|max:255',
            'contact_street_address' => 'nullable|string|max:1024',
            'contact_city' => 'nullable|string|max:1024',
            'contact_region' => 'nullable|string|max:1024',
            'contact_postal_code' => 'nullable|string|max:255',
            'contact_country_code' => 'nullable|string|max:255',
            'contact_website' => 'nullable|url|max:1024',
            'contact_note' => 'nullable|string',
            'translate' => 'nullable|array',
            // #675 Phase 3 - blank = "no preference" (fall back to URL/cookie/browser).
            'preferred_locale' => 'nullable|string|max:8|regex:/^[A-Za-z]{2}(_[A-Za-z]{2})?$/',
        ]);

        $data = $request->only([
            'username', 'email', 'password', 'authorized_form_of_name',
            'contact_telephone', 'contact_fax', 'contact_street_address',
            'contact_city', 'contact_region', 'contact_postal_code',
            'contact_country_code', 'contact_website', 'contact_note',
            'preferred_locale',
        ]);
        // Active is a Yes/No select, so it is always sent: read its value.
        $data['active'] = (int) $request->input('active', 1) === 1 ? 1 : 0;
        $data['groups'] = $request->input('groups', []);
        $data['translate'] = $request->input('translate', []);
        // The name is optional on the form; a user needs one to be found and
        // shown, so the username stands in.
        if (trim((string) ($data['authorized_form_of_name'] ?? '')) === '') {
            $data['authorized_form_of_name'] = $data['username'];
        }

        $id = $this->service->create($data);

        return redirect()
            ->route('user.show', $this->service->getSlug($id))
            ->with('success', __('User created successfully.'));
    }

    public function update(Request $request, string $slug)
    {
        $user = $this->service->getBySlug($slug);
        if (! $user) {
            abort(404);
        }

        $request->validate([
            'username' => 'required|string|max:255|unique:user,username,'.$user->id,
            'email' => 'required|email|max:255|unique:user,email,'.$user->id,
            'password' => 'nullable|string|min:6',
            'confirm_password' => 'nullable|same:password',
            'authorized_form_of_name' => 'nullable|string|max:1024',
            'contact_telephone' => 'nullable|string|max:255',
            'contact_fax' => 'nullable|string|max:255',
            'contact_street_address' => 'nullable|string|max:1024',
            'contact_city' => 'nullable|string|max:1024',
            'contact_region' => 'nullable|string|max:1024',
            'contact_postal_code' => 'nullable|string|max:255',
            'contact_country_code' => 'nullable|string|max:255',
            'contact_website' => 'nullable|url|max:1024',
            'contact_note' => 'nullable|string',
            'translate' => 'nullable|array',
            // #675 Phase 3 - blank = "no preference" (fall back to URL/cookie/browser).
            'preferred_locale' => 'nullable|string|max:8|regex:/^[A-Za-z]{2}(_[A-Za-z]{2})?$/',
        ]);

        $data = $request->only([
            'username', 'email', 'password', 'authorized_form_of_name',
            'contact_telephone', 'contact_fax', 'contact_street_address',
            'contact_city', 'contact_region', 'contact_postal_code',
            'contact_country_code', 'contact_website', 'contact_note',
            'preferred_locale',
        ]);
        // Normalise blank-string -> null so we don't write '' to a CHAR column.
        if (array_key_exists('preferred_locale', $data) && $data['preferred_locale'] === '') {
            $data['preferred_locale'] = null;
        }
        $data['active'] = (int) $request->input('active', 1) === 1 ? 1 : 0;
        $data['groups'] = $request->input('groups', []);
        $data['translate'] = $request->input('translate', []);

        $this->service->update($user->id, $data);

        // Handle API key actions (REST + OAI-PMH)
        $this->handleApiKeyAction($user->id, 'RestApiKey', $request->input('restApiKey'));
        $this->handleApiKeyAction($user->id, 'OaiApiKey', $request->input('oaiApiKey'));

        return redirect()
            ->route('user.show', $slug)
            ->with('success', __('User updated successfully.'));
    }

    /**
     * Remove an old-style API key stored in the property table (from AtoM).
     */
    private function handleApiKeyAction(int $userId, string $propertyName, ?string $action): void
    {
        // Old-style keys can only be removed now; new keys are issued on the
        // user page into ahg_api_key, which the API actually reads (#1558).
        if ($action !== 'delete') {
            return;
        }

        $existing = DB::table('property')
            ->where('object_id', $userId)
            ->where('name', $propertyName)
            ->first();

        if ($existing) {
            DB::table('property_i18n')->where('id', $existing->id)->delete();
            DB::table('property')->where('id', $existing->id)->delete();
            DB::table('object')->where('id', $existing->id)->delete();
        }
    }

    public function confirmDelete(string $slug)
    {
        $user = $this->service->getBySlug($slug);
        if (! $user) {
            abort(404);
        }

        return view('ahg-user-manage::delete', ['user' => $user]);
    }

    public function destroy(string $slug)
    {
        $user = $this->service->getBySlug($slug);
        if (! $user) {
            abort(404);
        }

        $this->service->delete($user->id);

        return redirect()
            ->route('user.browse')
            ->with('success', __('User deleted successfully.'));
    }

    /** Registration statuses (Dropdown Manager taxonomy user_registration_status). */
    private function registrationStatuses(): array
    {
        return \AhgCore\Support\DropdownOptions::resolve('user_registration_status', [
            'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected',
        ]);
    }

    /**
     * Staff queue of self-registrations. Each request row points at the
     * inactive account the register form created (user_registration_request.user_id).
     */
    public function registrationPending(Request $request)
    {
        $statuses = $this->registrationStatuses();
        $statusFilter = $request->get('status', 'pending');
        if ($statusFilter !== 'all' && ! isset($statuses[$statusFilter])) {
            $statusFilter = 'pending';
        }

        $rows = collect();
        $groups = collect();
        if (\Schema::hasTable('user_registration_request')) {
            $culture = app()->getLocale();
            $query = \DB::table('user_registration_request as r')
                ->leftJoin('user as u', 'u.id', '=', 'r.user_id')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'r.user_id', $culture))
                ->select([
                    'r.id', 'r.user_id', 'r.status', 'r.admin_notes', 'r.created_at', 'r.reviewed_at',
                    'u.username', 'u.email', 'u.active',
                    I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'),
                ]);
            if ($statusFilter !== 'all') {
                $query->where('r.status', $statusFilter);
            }
            $rows = $query->orderByDesc('r.created_at')->get();
        }

        try {
            $culture = app()->getLocale();
            $groups = \DB::table('acl_group')
                ->tap(fn ($q) => I18nFallback::join($q, 'acl_group_i18n', 'acl_group.id', $culture))
                ->where('acl_group.id', '>', 99)
                ->select(['acl_group.id', I18nFallback::col('acl_group_i18n', 'name', 'name')])
                ->orderBy(I18nFallback::col('acl_group_i18n', 'name'))
                ->get();
        } catch (\Exception $e) {
            \Log::warning('registrationPending: could not load groups: ' . $e->getMessage());
        }

        return view('ahg-user-manage::registration-pending', [
            'rows' => $rows,
            'statusFilter' => $statusFilter,
            'statuses' => $statuses,
            'groups' => $groups,
        ]);
    }

    /** Approve a registration: activate the account and optionally add it to a group. */
    public function registrationApprove(Request $request)
    {
        $data = $request->validate([
            'request_id' => 'required|integer|min:1',
            'group_id' => 'nullable|integer|exists:acl_group,id',
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $regRequest = \DB::table('user_registration_request')->where('id', $data['request_id'])->first();
        if (! $regRequest || ! \DB::table('user')->where('id', $regRequest->user_id)->exists()) {
            return $this->registrationResult($request, false, __('Registration request not found.'));
        }
        if ($regRequest->status !== 'pending') {
            return $this->registrationResult($request, false, __('This request has already been reviewed.'));
        }

        \DB::transaction(function () use ($regRequest, $data) {
            \DB::table('user')->where('id', $regRequest->user_id)->update(['active' => 1]);
            if (! empty($data['group_id'])
                && ! \DB::table('acl_user_group')->where('user_id', $regRequest->user_id)->where('group_id', $data['group_id'])->exists()) {
                \DB::table('acl_user_group')->insert(['user_id' => $regRequest->user_id, 'group_id' => $data['group_id']]);
            }
            \DB::table('user_registration_request')->where('id', $regRequest->id)->update([
                'status' => 'approved',
                'admin_notes' => $data['admin_notes'] ?? null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
        });
        \AhgCore\Services\AclService::forgetUserCaches((int) $regRequest->user_id); // audit H-06

        return $this->registrationResult($request, true, __('Registration approved. The account can now log in.'));
    }

    /** Reject a registration. The account stays inactive and can be removed from the user list. */
    public function registrationReject(Request $request)
    {
        $data = $request->validate([
            'request_id' => 'required|integer|min:1',
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $regRequest = \DB::table('user_registration_request')->where('id', $data['request_id'])->first();
        if (! $regRequest) {
            return $this->registrationResult($request, false, __('Registration request not found.'));
        }
        if ($regRequest->status !== 'pending') {
            return $this->registrationResult($request, false, __('This request has already been reviewed.'));
        }

        \DB::transaction(function () use ($regRequest, $data) {
            \DB::table('user')->where('id', $regRequest->user_id)->update(['active' => 0]);
            \DB::table('user_registration_request')->where('id', $regRequest->id)->update([
                'status' => 'rejected',
                'admin_notes' => $data['admin_notes'] ?? null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
        });
        \AhgCore\Services\AclService::forgetUserCaches((int) $regRequest->user_id); // audit H-06

        return $this->registrationResult($request, true, __('Registration rejected. The account stays inactive.'));
    }

    /** JSON for script callers, a redirect back to the queue for the form. */
    private function registrationResult(Request $request, bool $ok, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json($ok ? ['success' => true, 'message' => $message] : ['success' => false, 'error' => $message]);
        }

        return redirect()->route('user.registration.pending')->with($ok ? 'success' : 'error', $message);
    }

    public function register(Request $request)
    {
        return view('ahg-user-manage::registration-register');
    }

    public function verify(string $token)
    {
        return view('ahg-user-manage::registration-verify');
    }

    public function userView(string $slug)
    {
        return $this->show(request(), $slug);
    }

    /**
     * User profile page (self-service).
     */
    public function profile()
    {
        $user = $this->service->getById(auth()->id());
        if (! $user) {
            abort(404);
        }

        // Reuse the standard show() pipeline so API keys + clearance are populated
        return $this->show(request(), $user->slug);
    }

    /**
     * Self-service edit - redirect to the authenticated user's edit page.
     */
    public function profileEdit()
    {
        $user = $this->service->getById(auth()->id());
        if (! $user || empty($user->slug)) {
            abort(404);
        }

        return redirect()->route('user.edit', $user->slug);
    }

    /**
     * Password edit form.
     */
    public function passwordEdit()
    {
        $resource = $this->service->getById(auth()->id());
        if (! $resource) {
            abort(404);
        }

        return view('ahg-user-manage::password-edit', compact('resource'));
    }

    /**
     * Password reset (self-service).
     */
    public function passwordReset(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'current_password' => 'required|string',
                'password' => 'required|string|min:6',
                'password_confirmation' => 'required|same:password',
            ]);

            $user = \Illuminate\Support\Facades\DB::table('user')->where('id', auth()->id())->first();
            if (! $user || ! password_verify($request->input('current_password'), $user->password_hash)) {
                return redirect()->back()->with('error', __('Current password is incorrect.'));
            }

            \Illuminate\Support\Facades\DB::table('user')
                ->where('id', auth()->id())
                ->update(['password_hash' => bcrypt($request->input('password'))]);

            return redirect()->route('user.profile')->with('success', __('Password updated successfully.'));
        }

        $resource = $this->service->getById(auth()->id());
        if (! $resource) {
            abort(404);
        }

        return view('ahg-user-manage::password-edit', compact('resource'));
    }

    /**
     * User clipboard page.
     */
    public function clipboard()
    {
        $userId = auth()->id();
        // AtoM schema: clipboard_save (header) + clipboard_save_item (items)
        $items = \Illuminate\Support\Facades\DB::table('clipboard_save as s')
            ->join('clipboard_save_item as i', 'i.save_id', '=', 's.id')
            ->where('s.user_id', $userId)
            ->orderByDesc('s.created_at')
            ->select('i.id', 'i.slug', 'i.item_class_name', 's.created_at', 's.id as save_id')
            ->get();

        return view('ahg-user-manage::clipboard', compact('items'));
    }

    /**
     * Save ACL permission changes from a form POST.
     */
    private function saveAclPermissions(Request $request, object $user): void
    {
        // Update existing permissions
        if ($request->has('permissions')) {
            foreach ($request->input('permissions') as $id => $value) {
                if ($value === 'inherit') {
                    \Illuminate\Support\Facades\DB::table('acl_permission')->where('id', $id)->where('user_id', $user->id)->delete();
                } else {
                    \Illuminate\Support\Facades\DB::table('acl_permission')
                        ->where('id', $id)->where('user_id', $user->id)
                        ->update(['grant_deny' => ($value === 'grant') ? 1 : 0]);
                }
            }
        }

        // Add new permission
        if ($request->filled('new_action') || $request->filled('new_actor_id') || $request->filled('new_object_id')) {
            $objectId = $request->input('new_actor_id') ?: $request->input('new_object_id');
            $action = $request->input('new_action', '');
            $grantDeny = ($request->input('new_grant_deny', 'grant') === 'grant') ? 1 : 0;

            if ($objectId || $action) {
                \Illuminate\Support\Facades\DB::table('acl_permission')->insert([
                    'user_id' => $user->id,
                    'object_id' => $objectId ?: null,
                    'action' => $action ?: null,
                    'grant_deny' => $grantDeny,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        \AhgCore\Services\AclService::forgetUserCaches((int) $user->id); // audit H-06
    }

    // ── Researcher ACL ──

    public function editResearcherAcl(Request $request, string $slug)
    {
        $user = $this->service->getBySlug($slug);
        if (! $user) {
            abort(404);
        }

        $culture = app()->getLocale();

        $permissions = \Illuminate\Support\Facades\DB::table('acl_permission')
            ->where('user_id', $user->id)
            ->where(function ($q) {
                $q->where('action', 'LIKE', 'research%')
                    ->orWhere('action', 'LIKE', 'researcher%');
            })
            ->get();

        foreach ($permissions as $perm) {
            $perm->object_name = null;
        }

        if ($request->isMethod('post')) {
            $this->saveAclPermissions($request, $user);

            return redirect()->route('user.show', ['slug' => $slug])
                ->with('success', __('Researcher permissions saved.'));
        }

        return view('ahg-user-manage::edit-researcher-acl', compact('user', 'permissions'));
    }

    // -------------------------------------------------------------------
    // Per-user plugin visibility (issue #40)
    // -------------------------------------------------------------------

    /**
     * Show the current user's plugin-preference page - list of all globally
     * enabled plugins with a checkbox per plugin to hide it from this user's
     * nav. No admin privilege required (a user manages their OWN nav).
     */
    public function pluginPreferences()
    {
        $user = auth()->user();
        if (! $user) {
            return redirect()->route('login');
        }
        // Admin or Editor only - non-privileged users can't manage their own nav.
        if (! \AhgCore\Services\AclService::isAdministrator() && ! \AhgCore\Services\AclService::isEditor()) {
            abort(403, 'Insufficient permissions');
        }

        $allEnabled = \Illuminate\Support\Facades\DB::table('atom_plugin')
            ->where('is_enabled', 1)
            ->orderBy('category')->orderBy('name')
            ->get(['name', 'category', 'description']);

        $hidden = \Illuminate\Support\Facades\DB::table('user_plugin_preference')
            ->where('user_id', $user->id)
            ->where('is_hidden', 1)
            ->pluck('plugin_name')
            ->toArray();

        return view('ahg-user-manage::plugin-preferences', [
            'plugins' => $allEnabled,
            'hidden' => $hidden,
        ]);
    }

    // -------------------------------------------------------------------
    // Admin: edit per-user plugin GRANTS (capability layer - issue #40 c5)
    // -------------------------------------------------------------------

    /** GET  /user/{slug}/plugins - admin grants/denies plugins per user. */
    public function pluginGrants(string $slug)
    {
        // Resolve via the same service used by user.show / user.edit so URL
        // slugs from the slug table (e.g. b3pp-2ggp-tmez) work, not just
        // username/email lookups.
        $target = $this->service->getBySlug($slug);
        if (! $target) {
            abort(404);
        }

        $allEnabled = \Illuminate\Support\Facades\DB::table('atom_plugin')
            ->orderBy('category')->orderBy('name')
            ->get(['name', 'category', 'description', 'is_enabled']);

        $grants = \Illuminate\Support\Facades\DB::table('user_plugin_grant')
            ->where('user_id', $target->id)
            ->pluck('mode', 'plugin_name')
            ->toArray();

        return view('ahg-user-manage::plugin-grants', [
            'target' => $target,
            'slug' => $slug,    // pass the URL slug back so the form posts cleanly
            'plugins' => $allEnabled,
            'grants' => $grants,
        ]);
    }

    /** POST /user/{slug}/plugins - apply admin grants. */
    public function savePluginGrants(Request $request, string $slug)
    {
        $target = $this->service->getBySlug($slug);
        if (! $target) {
            abort(404);
        }

        $validated = $request->validate([
            'grants' => 'array',
            'grants.*' => 'in:inherit,allow,deny',
        ]);
        $grants = $validated['grants'] ?? [];

        $globallyKnown = \Illuminate\Support\Facades\DB::table('atom_plugin')
            ->pluck('name')->toArray();

        $now = now();
        $adminId = auth()->id();

        // Replace ALL grants for this target user. Cleaner than per-row diff.
        \Illuminate\Support\Facades\DB::table('user_plugin_grant')
            ->where('user_id', $target->id)
            ->delete();

        $rows = [];
        foreach ($grants as $name => $mode) {
            if (! in_array($name, $globallyKnown, true)) {
                continue;
            }
            if ($mode === 'inherit') {
                continue;
            }     // row absence = inherit
            $rows[] = [
                'user_id' => $target->id,
                'plugin_name' => $name,
                'mode' => $mode,
                'granted_by' => $adminId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if ($rows) {
            \Illuminate\Support\Facades\DB::table('user_plugin_grant')->insert($rows);
        }

        return redirect()->route('user.plugin-grants', $slug)
            ->with('status', __('Plugin grants updated for :user.', ['user' => $target->username ?? $target->email ?? $slug]));
    }

    /**
     * Save the current user's plugin preferences.
     *   POST { hidden: ["ahgFooPlugin", "ahgBarPlugin", ...] }
     */
    public function savePluginPreferences(Request $request)
    {
        $user = auth()->user();
        if (! $user) {
            return redirect()->route('login');
        }
        if (! \AhgCore\Services\AclService::isAdministrator() && ! \AhgCore\Services\AclService::isEditor()) {
            abort(403, 'Insufficient permissions');
        }

        $validated = $request->validate([
            'hidden' => 'array',
            'hidden.*' => 'string|max:255',
        ]);
        $hidden = $validated['hidden'] ?? [];

        $globallyEnabled = \Illuminate\Support\Facades\DB::table('atom_plugin')
            ->where('is_enabled', 1)
            ->pluck('name')->toArray();

        // Drop ALL existing prefs for this user, then re-insert the hidden ones.
        // Cleaner than per-row diff and the table is tiny.
        \Illuminate\Support\Facades\DB::table('user_plugin_preference')
            ->where('user_id', $user->id)
            ->delete();

        $now = now();
        $rows = [];
        foreach ($hidden as $name) {
            if (! in_array($name, $globallyEnabled, true)) {
                continue;   // sanitise - only allow real plugin names
            }
            $rows[] = [
                'user_id' => $user->id,
                'plugin_name' => $name,
                'is_hidden' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if ($rows) {
            \Illuminate\Support\Facades\DB::table('user_plugin_preference')->insert($rows);
        }

        return redirect()->route('user.plugin-preferences')
            ->with('status', __('Your plugin preferences have been saved.'));
    }
}

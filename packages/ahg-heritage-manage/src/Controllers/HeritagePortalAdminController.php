<?php

/**
 * HeritagePortalAdminController - the heritage admin screens that manage the
 * public portal and access to it: access requests, embargoes, featured
 * collections, feature toggles, hero slides, POPIA flags, user trust levels,
 * analytics alerts and the custodian batch, history and item screens.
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

namespace AhgHeritageManage\Controllers;

use AhgCore\Support\DropdownOptions;
use AhgHeritageManage\Services\HeritageAccessAdminService;
use AhgHeritageManage\Services\HeritageCustodianService;
use AhgHeritageManage\Services\HeritagePortalAdminService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * These screens were stubs that passed the views an empty collection, and
 * their forms posted to GET-only routes (405). Each now reads its table
 * through a service and has a POST route of its own. Ported from the PSIS
 * heritage module (executeAdmin* / executeCustodian* / executeAnalyticsAlerts).
 */
class HeritagePortalAdminController extends Controller
{
    public function __construct(
        private HeritageAccessAdminService $access,
        private HeritagePortalAdminService $portal,
        private HeritageCustodianService $custodian,
    ) {
    }

    private function page(Request $r): int
    {
        return max(1, (int) $r->query('page', 1));
    }

    public function accessRequests(Request $request)
    {
        return view('ahg-heritage-manage::admin-access-requests', [
            'requestData' => $this->access->pendingRequests($this->page($request)),
            'stats' => $this->access->requestStats(),
        ]);
    }

    public function decideAccessRequest(Request $request)
    {
        $v = $request->validate([
            'request_id' => 'required|integer',
            'decision' => 'required|in:approve,deny',
            'notes' => 'required_if:decision,deny|nullable|string|max:5000',
            'valid_until' => 'nullable|date',
        ]);
        $ok = $this->access->decide((int) $v['request_id'], $v['decision'], (int) auth()->id(), $v['notes'] ?? null, $v['valid_until'] ?? null);

        return redirect()->route('heritage.admin-access-requests')
            ->with($ok ? 'success' : 'error', $ok ? ($v['decision'] === 'approve' ? __('Request approved') : __('Request denied')) : __('That request is no longer pending.'));
    }

    public function embargoes()
    {
        return view('ahg-heritage-manage::admin-embargoes', $this->access->embargoes());
    }

    public function liftEmbargo(Request $request)
    {
        $v = $request->validate(['form_action' => 'required|in:remove', 'embargo_id' => 'required|integer']);
        $ok = $this->access->liftEmbargo((int) $v['embargo_id'], (int) auth()->id());

        return redirect()->route('heritage.admin-embargoes')->with($ok ? 'success' : 'error', $ok ? __('Embargo removed') : __('Embargo not found.'));
    }

    public function featuredCollections()
    {
        return view('ahg-heritage-manage::admin-featured-collections', ['featured' => $this->portal->featured()]
            + $this->portal->sources()
            + ['sourceTypes' => DropdownOptions::resolve('heritage_featured_source_type', ['archival' => 'Archival Collection (Fonds)', 'iiif' => 'IIIF Collection (Manifest)'])]);
    }

    public function featuredCollectionAction(Request $request)
    {
        $request->validate([
            'featured_action' => 'required|in:add,toggle,remove',
            'source_type' => 'required_if:featured_action,add|nullable|in:archival,iiif',
            'source_id' => 'required_if:featured_action,add|nullable|integer',
            'featured_id' => 'nullable|integer',
            'display_order' => 'nullable|integer|min:1',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
        ]);

        return $this->flashBack('heritage.admin-featured-collections',
            fn () => $this->portal->featuredAction($request->input('featured_action'), $request->all()));
    }

    public function features()
    {
        return view('ahg-heritage-manage::admin-features', ['features' => $this->portal->features()]);
    }

    public function toggleFeature(Request $request)
    {
        $v = $request->validate(['feature_code' => 'required|string|max:100', 'toggle_action' => 'required|in:toggle']);
        $ok = $this->portal->toggleFeature($v['feature_code']);

        return redirect()->route('heritage.admin-features')->with($ok ? 'success' : 'error', $ok ? __('Feature toggle updated') : __('Unknown feature.'));
    }

    public function heroSlides(Request $request)
    {
        $edit = $request->query('edit') ? $this->portal->slide((int) $request->query('edit')) : null;

        return view('ahg-heritage-manage::admin-hero-slides', [
            'slides' => $this->portal->slides(),
            'editSlide' => $edit,
            'overlayTypes' => DropdownOptions::resolve('heritage_hero_overlay_type', ['gradient' => 'Gradient', 'solid' => 'Solid', 'none' => 'None']),
            'textPositions' => DropdownOptions::resolve('heritage_hero_text_position', ['left' => 'Left', 'center' => 'Center', 'right' => 'Right', 'bottom-left' => 'Bottom left', 'bottom-right' => 'Bottom right']),
            'ctaStyles' => DropdownOptions::resolve('heritage_hero_cta_style', ['primary' => 'Primary', 'secondary' => 'Secondary', 'light' => 'Light', 'outline' => 'Outline']),
        ]);
    }

    public function heroSlideAction(Request $request)
    {
        $action = (string) $request->input('slide_action');
        $id = (int) $request->input('slide_id');
        if (in_array($action, ['toggle', 'delete'], true) && $id) {
            $action === 'toggle' ? $this->portal->toggleSlide($id) : $this->portal->deleteSlide($id);

            return redirect()->route('heritage.admin-hero-slides')->with('success', $action === 'toggle' ? __('Slide updated') : __('Hero slide deleted'));
        }
        $v = $request->validate($this->slideRules());

        return $this->flashBack('heritage.admin-hero-slides', function () use ($v, $action, $id, $request) {
            $this->portal->saveSlide($action === 'update' ? $id : null, $v, $request->file('hero_image'));

            return $action === 'update' ? __('Hero slide updated successfully') : __('Hero slide created successfully');
        });
    }

    private function slideRules(): array
    {
        $in = fn (string $tax, array $fb) => ['nullable', Rule::in(array_keys(DropdownOptions::resolve($tax, $fb)))];

        return [
            'slide_action' => 'required|in:create,update',
            'slide_id' => 'required_if:slide_action,update|nullable|integer',
            'hero_image' => 'nullable|file|max:10240',
            'image_url' => 'nullable|url|max:500',
            'title' => 'nullable|string|max:255', 'subtitle' => 'nullable|string|max:500', 'description' => 'nullable|string',
            'image_alt' => 'nullable|string|max:255',
            'overlay_type' => $in('heritage_hero_overlay_type', ['gradient' => 1, 'solid' => 1, 'none' => 1]),
            'overlay_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'overlay_opacity' => 'nullable|numeric|min:0|max:1',
            'text_position' => $in('heritage_hero_text_position', ['left' => 1, 'center' => 1, 'right' => 1, 'bottom-left' => 1, 'bottom-right' => 1]),
            'display_duration' => 'nullable|integer|min:3|max:30', 'display_order' => 'nullable|integer',
            'cta_text' => 'nullable|string|max:100', 'cta_url' => ['nullable', 'string', 'max:500', 'regex:~^(/|#|https?://)~i'],
            'cta_style' => $in('heritage_hero_cta_style', ['primary' => 1, 'secondary' => 1, 'light' => 1, 'outline' => 1]),
            'source_collection' => 'nullable|string|max:255', 'photographer_credit' => 'nullable|string|max:255',
            'ken_burns' => 'nullable|boolean', 'is_enabled' => 'nullable|boolean',
            'start_date' => 'nullable|date', 'end_date' => 'nullable|date|after_or_equal:start_date',
        ];
    }

    public function popia(Request $request)
    {
        return view('ahg-heritage-manage::admin-popia', [
            'flagData' => $this->access->popiaFlags($request->only(['severity', 'flag_type']), $this->page($request)),
            'stats' => $this->access->popiaStats(),
            'severities' => DropdownOptions::resolve('heritage_popia_severity', ['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low']),
            'flagTypes' => DropdownOptions::resolve('heritage_popia_flag_type', ['personal_info' => 'Personal Information', 'sensitive' => 'Sensitive Data', 'children' => "Children's Data", 'health' => 'Health Information']),
        ]);
    }

    public function resolvePopia(Request $request)
    {
        $v = $request->validate(['form_action' => 'required|in:resolve', 'flag_id' => 'required|integer', 'resolution_notes' => 'nullable|string|max:5000']);
        $ok = $this->access->resolveFlag((int) $v['flag_id'], (int) auth()->id(), $v['resolution_notes'] ?? null);

        return redirect()->route('heritage.admin-popia')->with($ok ? 'success' : 'error', $ok ? __('Flag resolved') : __('That flag is already resolved.'));
    }

    public function users(Request $request)
    {
        return view('ahg-heritage-manage::admin-users', [
            'userData' => $this->access->users($request->query('search'), $request->query('trust_level'), $this->page($request)),
            'trustLevels' => $this->access->trustLevels(),
        ]);
    }

    public function assignTrust(Request $request)
    {
        $v = $request->validate([
            'user_id' => 'required|integer|exists:user,id',
            'trust_level_id' => 'required|integer|exists:heritage_trust_level,id',
            'expires_at' => 'nullable|date',
            'notes' => 'nullable|string|max:5000',
        ]);
        $this->access->assignTrust((int) $v['user_id'], (int) $v['trust_level_id'], (int) auth()->id(), $v['expires_at'] ?? null, $v['notes'] ?? null);

        return redirect()->route('heritage.admin-users', $request->only(['search', 'trust_level']))->with('success', __('Trust level assigned'));
    }

    public function alerts(Request $request)
    {
        return view('ahg-heritage-manage::analytics-alerts', ['alertData' => $this->custodian->alerts($request->only(['severity', 'type']))]);
    }

    public function dismissAlert(Request $request)
    {
        $v = $request->validate(['alert_id' => 'nullable|integer']);
        $n = $this->custodian->dismissAlerts(isset($v['alert_id']) ? (int) $v['alert_id'] : null, (int) auth()->id());

        return redirect()->route('heritage.analytics-alerts')->with('success', trans_choice('{0} No alerts dismissed|{1} :count alert dismissed|[2,*] :count alerts dismissed', $n, ['count' => $n]));
    }

    public function custodianBatch(Request $request)
    {
        return view('ahg-heritage-manage::custodian-batch', ['jobData' => $this->custodian->jobs($request->query('status'), $this->page($request))]);
    }

    public function custodianHistory(Request $request)
    {
        return view('ahg-heritage-manage::custodian-history', ['historyData' => $this->custodian->history($request->only(['action_type', 'search', 'date_from', 'date_to']))]);
    }

    public function custodianItem(int $id)
    {
        $item = $this->custodian->item($id);
        abort_unless($item, 404);

        return view('ahg-heritage-manage::custodian-item', ['itemData' => ['item' => $item, 'history' => $this->custodian->history([], $id, 20)['logs']]]);
    }

    public function custodianItemBySlug(string $slug)
    {
        return $this->custodianItem($this->custodian->idForSlug($slug));
    }

    /** Run an action that returns a flash message; a rejected input comes back as an error. */
    private function flashBack(string $route, callable $fn)
    {
        try {
            return redirect()->route($route)->with('success', $fn());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route($route)->withInput()->with('error', $e->getMessage());
        }
    }
}

<?php

/**
 * ResearchCollaborationController - Controller for Heratio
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



namespace AhgResearch\Controllers;

use App\Http\Controllers\Controller;
use AhgResearch\Controllers\Concerns\ResearchControllerHelpers;
use AhgResearch\Services\ResearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use AhgResearch\Controllers\Concerns\LoadsProjectContext;

/**
 * ResearchCollaborationController - Project collaboration endpoints.
 *
 * Extracted from ResearchController as part of the monolith decomposition
 * (issue #1269). Two concerns live here:
 *
 *   1. Collaborator management (auth-gated, GET renders / POST mutates):
 *      inviteCollaborator, shareProject, projectCollaborators.
 *   2. Real-time collaboration polling fallback (AJAX/JSON; abort(401) when
 *      unauthenticated, NOT a /login redirect): collabPanel (HTML view),
 *      collabJoin, collabPoll, collabComment, collabCommentResolve.
 *
 * The realtime endpoints delegate to CollaborationRealtimeService (resolved via
 * the container, as in the original). The collaborator-management endpoints
 * read/write research_project_collaborator directly.
 *
 * Helper note: loadProjectContext() is copied verbatim from ResearchController
 * because three methods here depend on it. It is NOT exclusive to collaboration
 * (~18 ResearchController methods use it) - the integrator should hoist it into
 * the ResearchControllerHelpers trait and drop this private copy. Methods bodies
 * are otherwise lifted verbatim.
 */
class ResearchCollaborationController extends Controller
{
    use LoadsProjectContext;

    use ResearchControllerHelpers;

    protected ResearchService $service;

    public function __construct(ResearchService $service)
    {
        $this->service = $service;
    }

    // =========================================================================
    // Collaborator management
    // =========================================================================

    public function inviteCollaborator(Request $request, int $id)
    {
        if (!Auth::check()) return redirect()->route('login');
        [$project, $researcher] = $this->loadProjectContext($id);

        if ($request->isMethod('post')) {
            $email = $request->input('email');
            $role = $request->input('role', 'contributor');

            $invitee = DB::table('research_researcher')->where('email', $email)->first();
            if (!$invitee) {
                return redirect()->route('research.inviteCollaborator', $id)->with('error', __('No researcher found with that email.'));
            }

            $exists = DB::table('research_project_collaborator')
                ->where('project_id', $id)
                ->where('researcher_id', $invitee->id)
                ->first();
            if ($exists) {
                return redirect()->route('research.inviteCollaborator', $id)->with('error', __('Already a collaborator.'));
            }

            DB::table('research_project_collaborator')->insert([
                'project_id'    => $id,
                'researcher_id' => $invitee->id,
                'role'          => $role,
                'status'        => 'invited',
                'invited_at'    => now(),
            ]);

            return redirect()->route('research.viewProject', $id)->with('success', __('Invitation sent to :email', ['email' => $email]));
        }

        $collaborators = DB::table('research_project_collaborator as pc')
            ->join('research_researcher as r', 'pc.researcher_id', '=', 'r.id')
            ->where('pc.project_id', $id)
            ->select('pc.*', 'r.first_name', 'r.last_name', 'r.email')
            ->get()->toArray();

        return view('research::research.invite-collaborator', array_merge(
            $this->getSidebarData('projects'),
            compact('project', 'researcher', 'collaborators')
        ));
    }

    public function shareProject(Request $request, int $id)
    {
        if (!Auth::check()) return redirect()->route('login');
        [$project, $researcher] = $this->loadProjectContext($id);

        // Only the owner (or an administrator) turns the public link on or off.
        $canManage = (int) $project->owner_id === (int) $researcher->id
            || \AhgCore\Services\AclService::isAdministrator(Auth::user());

        if ($request->isMethod('post')) {
            $request->validate(['form_action' => 'required|string|in:generate_token,revoke_token']);
            abort_unless($canManage, 403, 'Only the project owner can change the share link.');

            // A new token either way: turning sharing on never revives an old
            // link, and revoking leaves nothing that still resolves.
            $enable = $request->input('form_action') === 'generate_token';
            DB::table('research_project')->where('id', $id)->update([
                'share_token'      => bin2hex(random_bytes(32)),
                'share_enabled_at' => $enable ? now() : null,
                'updated_at'       => now(),
            ]);

            return redirect()->route('research.shareProject', $id)
                ->with('success', $enable ? __('Share link generated.') : __('Share link revoked. The old link no longer works.'));
        }

        $shareEnabled = ! empty($project->share_enabled_at) && ! empty($project->share_token);

        return view('research::research.share-project', array_merge(
            $this->getSidebarData('projects'),
            compact('project', 'researcher', 'canManage', 'shareEnabled')
        ));
    }

    /**
     * Public, read-only view of a project the owner chose to share. Answers
     * only while sharing is on (share_enabled_at set). Linked archival records
     * pass through DisclosureGate, so unpublished, embargoed, restricted or
     * other-tenant records are left out; researcher notes are never shown.
     */
    public function sharedProject(string $token)
    {
        $project = DB::table('research_project')
            ->where('share_token', $token)
            ->whereNotNull('share_enabled_at')
            ->first();
        abort_unless($project, 404);

        $resources = DB::table('research_project_resource')
            ->where('project_id', $project->id)
            ->orderBy('sort_order')->orderBy('id')
            ->get(['id', 'resource_type', 'object_id', 'external_url', 'title', 'description']);

        $ioIds = $resources->pluck('object_id')->filter()->map(fn ($v) => (int) $v)->unique()->values()->all();
        $allowed = $ioIds ? app(\AhgCore\Services\DisclosureGate::class)->filterIds($ioIds) : [];
        $slugs = $allowed
            ? DB::table('slug')->whereIn('object_id', $allowed)->pluck('slug', 'object_id')->all()
            : [];

        // A resource that points at a record the visitor may not see is dropped
        // entirely, title included, so its existence is not disclosed either.
        $items = $resources->filter(fn ($r) => empty($r->object_id) || in_array((int) $r->object_id, $allowed, true))
            ->map(function ($r) use ($slugs) {
                $r->slug = $r->object_id ? ($slugs[$r->object_id] ?? null) : null;
                $r->external_url = ($r->external_url && preg_match('#^https?://#i', $r->external_url)) ? $r->external_url : null;

                return $r;
            })->values();

        return response()
            ->view('research::research.shared-project', compact('project', 'items'))
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function projectCollaborators(Request $request, int $id)
    {
        if (!Auth::check()) return redirect()->route('login');
        [$project, $researcher] = $this->loadProjectContext($id);

        $collaborators = DB::table('research_project_collaborator as pc')
            ->join('research_researcher as r', 'pc.researcher_id', '=', 'r.id')
            ->where('pc.project_id', $id)
            ->select('pc.*', 'r.first_name', 'r.last_name', 'r.email')
            ->get()->toArray();

        return view('research::research.project-collaborators', array_merge(
            $this->getSidebarData('projects'),
            compact('project', 'researcher', 'collaborators')
        ));
    }

    // =========================================================================
    // Real-time collaboration (polling fallback)
    // =========================================================================

    public function collabJoin(Request $request, int $projectId)
    {
        if (!Auth::check()) abort(401);
        // SECURITY: members (owner, accepted collaborators) and admins only.
        [, $researcher] = $this->loadProjectContext($projectId);

        $svc = app(\AhgResearch\Services\CollaborationRealtimeService::class);
        $data = $svc->joinProject($projectId, (int) $researcher->id, $request->input('cursor_target'));

        return response()->json(array_merge($data, $svc->poll($projectId)));
    }

    public function collabPoll(Request $request, int $projectId)
    {
        if (!Auth::check()) abort(401);
        // SECURITY: members (owner, accepted collaborators) and admins only.
        [, $researcher] = $this->loadProjectContext($projectId);

        $svc = app(\AhgResearch\Services\CollaborationRealtimeService::class);
        $svc->heartbeat($projectId, (int) $researcher->id, $request->input('cursor_target'));

        $since = $request->input('since');
        return response()->json($svc->poll($projectId, $since !== null ? (int) $since : null));
    }

    public function collabComment(Request $request, int $projectId)
    {
        if (!Auth::check()) abort(401);
        // SECURITY: members (owner, accepted collaborators) and admins only.
        [, $researcher] = $this->loadProjectContext($projectId);

        $validated = $request->validate([
            'body'              => 'required|string|max:5000',
            'collection_id'     => 'nullable|integer',
            'item_id'           => 'nullable|integer',
            'parent_comment_id' => 'nullable|integer',
        ]);

        $svc = app(\AhgResearch\Services\CollaborationRealtimeService::class);
        $id = $svc->postComment($projectId, (int) $researcher->id, $validated);

        return response()->json(['id' => $id, 'status' => 'open']);
    }

    public function collabCommentResolve(Request $request, int $projectId, int $commentId)
    {
        if (!Auth::check()) abort(401);
        // SECURITY: members (owner, accepted collaborators) and admins only.
        [, $researcher] = $this->loadProjectContext($projectId);

        $svc = app(\AhgResearch\Services\CollaborationRealtimeService::class);
        abort_unless(DB::table('research_evidence_comment')->where('id', $commentId)->where('project_id', $projectId)->exists(), 404);
        $svc->resolveComment($commentId, (int) $researcher->id);

        return response()->json(['status' => 'resolved']);
    }

    public function collabPanel(Request $request, int $projectId)
    {
        if (!Auth::check()) return redirect()->route('login');
        $researcher = $this->service->getResearcherByUserId(Auth::id());
        if (!$researcher) return redirect()->route('researcher.register');

        [$project] = $this->loadProjectContext($projectId);

        $svc = app(\AhgResearch\Services\CollaborationRealtimeService::class);
        $comments = $svc->comments($projectId);
        $presence = $svc->presence($projectId);

        return view('research::research.collab-panel', array_merge(
            $this->getSidebarData('projects'),
            compact('project', 'comments', 'presence', 'researcher')
        ));
    }

    // =========================================================================
    // Private helpers (copied verbatim from ResearchController; see class
    // docblock - integrator should hoist loadProjectContext into the trait).
    // =========================================================================

}

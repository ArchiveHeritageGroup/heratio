<?php

namespace AhgResearch\Controllers;

use App\Http\Controllers\Controller;
use AhgResearch\Concerns\LogsResearchActivity;
use AhgResearch\Controllers\Concerns\ResearchControllerHelpers;
use AhgResearch\Services\ResearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ResearchWorkspaceController extends Controller
{
    use LogsResearchActivity;
    use ResearchControllerHelpers;

    protected ResearchService $service;

    public function __construct()
    {
        $this->service = new ResearchService();
    }

    public function workspace(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        $researcher = $this->service->getResearcherByUserId(Auth::id());
        if (!$researcher) return redirect()->route('researcher.register');

        $collections = $this->service->getCollections($researcher->id);
        $savedSearches = $this->service->getSavedSearches($researcher->id);
        $annotations = $this->service->getAnnotations($researcher->id);

        $upcomingBookings = DB::table('research_booking as b')
            ->join('research_reading_room as rm', 'b.reading_room_id', '=', 'rm.id')
            ->where('b.researcher_id', $researcher->id)
            ->where('b.booking_date', '>=', date('Y-m-d'))
            ->whereIn('b.status', ['pending', 'confirmed'])
            ->select('b.*', 'rm.name as room_name')
            ->orderBy('b.booking_date')->orderBy('b.start_time')
            ->limit(5)->get()->toArray();

        $pastBookings = DB::table('research_booking as b')
            ->join('research_reading_room as rm', 'b.reading_room_id', '=', 'rm.id')
            ->where('b.researcher_id', $researcher->id)
            ->where(function ($q) {
                $q->where('b.booking_date', '<', date('Y-m-d'))
                  ->orWhere('b.status', 'completed');
            })
            ->select('b.*', 'rm.name as room_name')
            ->orderBy('b.booking_date', 'desc')->limit(5)->get()->toArray();

        $stats = [
            'total_bookings' => DB::table('research_booking')->where('researcher_id', $researcher->id)->count(),
            'total_collections' => count($collections),
            'total_saved_searches' => count($savedSearches),
            'total_annotations' => count($annotations),
            'total_items' => DB::table('research_collection_item as ci')
                ->join('research_collection as c', 'ci.collection_id', '=', 'c.id')
                ->where('c.researcher_id', $researcher->id)->count(),
        ];

        if ($request->isMethod('post')) {
            $action = $request->input('booking_action');
            if ($action === 'create_collection') {
                $name = trim($request->input('collection_name'));
                if ($name) {
                    $this->service->createCollection($researcher->id, [
                        'name' => $name,
                        'description' => trim($request->input('collection_description')),
                        'is_public' => $request->input('is_public') ? 1 : 0,
                    ]);
                    $this->logResearchActivity('create', 'workspace', null, $name, ['method' => 'ResearchWorkspaceController@workspace', 'item' => 'collection']);
                    return redirect()->route('research.workspace')->with('success', __('Collection created successfully.'));
                }
            }
        }

        $canUseFeatures = $researcher->status === 'approved'
            && (!($researcher->expires_at ?? null) || strtotime($researcher->expires_at) >= time());

        $weeklyActivity = [];
        try {
            $weeklyActivity = DB::table('research_access_decision')
                ->where('researcher_id', $researcher->id)
                ->where('evaluated_at', '>=', date('Y-m-d', strtotime('-7 days')))
                ->selectRaw('DATE(evaluated_at) as date, COUNT(*) as count')
                ->groupByRaw('DATE(evaluated_at)')
                ->orderBy('date')
                ->get()->toArray();
        } catch (\Exception $e) {}

        return view('research::research.workspace', array_merge(
            $this->getSidebarData('workspace'),
            compact('researcher', 'collections', 'savedSearches', 'annotations', 'upcomingBookings', 'pastBookings', 'stats', 'canUseFeatures', 'weeklyActivity')
        ));
    }

    public function workspaces(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        $filter = $request->input('filter', 'all');
        $query = $request->input('q');

        $statusFilter = ($filter !== 'all') ? $filter : null;
        $researchers = $this->service->getResearchers(['status' => $statusFilter, 'search' => $query]);

        $counts = [
            'all' => DB::table('research_researcher')->count(),
            'pending' => DB::table('research_researcher')->where('status', 'pending')->count(),
            'approved' => DB::table('research_researcher')->where('status', 'approved')->count(),
            'suspended' => DB::table('research_researcher')->where('status', 'suspended')->count(),
            'expired' => DB::table('research_researcher')->where('status', 'expired')->count(),
            'rejected' => DB::table('research_researcher')->where('status', 'rejected')->count(),
        ];

        return view('research::research.workspaces', array_merge(
            $this->getSidebarData('workspace'),
            compact('researchers', 'filter', 'counts', 'query')
        ));
    }

    public function viewWorkspace(Request $request, int $id)
    {
        if (!Auth::check()) return redirect()->route('login');
        // The workspace lives in CollaborationService (ResearchService has no
        // getWorkspace(), so this page always failed with a 500).
        $collab = app(\AhgResearch\Services\CollaborationService::class);
        $workspace = $collab->getWorkspace($id);
        if (!$workspace) abort(404, 'Not found');
        // heratio#1777: a workspace is shown to its owner, accepted members, or
        // anyone when public - and to admins.
        if (! \AhgCore\Services\AclService::canAdmin((int) Auth::id())) {
            $researcher = $this->service->getResearcherByUserId(Auth::id());
            $ok = $researcher && ((int) ($workspace->owner_id ?? 0) === (int) $researcher->id
                || $collab->canAccess($id, (int) $researcher->id));
            abort_unless($ok || ($workspace->visibility ?? '') === 'public', 404);
        }

        // The view needs the workspace's people, resources and discussions
        // (they were never passed, so the page could not render).
        $me = $this->service->getResearcherByUserId(Auth::id());
        $name = fn ($r) => trim(($r->first_name ?? '').' '.($r->last_name ?? '')) ?: ($r->email ?? '');
        $members = array_map(function ($m) use ($name) {
            $m->name = $m->name ?? $name($m);

            return $m;
        }, $collab->getMembers($id));
        $owner = $workspace->owner_id ? (object) ['id' => $workspace->owner_id, 'name' => trim(($workspace->owner_first_name ?? '').' '.($workspace->owner_last_name ?? ''))] : null;
        $myRole = $me && (int) $workspace->owner_id === (int) $me->id ? 'owner'
            : (collect($members)->first(fn ($m) => $me && (int) $m->researcher_id === (int) $me->id && ($m->status ?? '') === 'accepted')->role ?? 'viewer');
        $resources = $collab->getResources($id);
        $discussions = array_map(function ($d) {
            $d->author_name = $d->author_name ?? trim(($d->first_name ?? '').' '.($d->last_name ?? ''));

            return $d;
        }, $collab->getDiscussions($id));
        $sharedCollections = [];
        $copilotAnswers = [];

        return view('research::research.view-workspace', array_merge(
            $this->getSidebarData('workspace'),
            compact('workspace', 'members', 'owner', 'myRole', 'resources', 'discussions', 'sharedCollections', 'copilotAnswers'),
            ['visibilityOptions' => \AhgCore\Support\DropdownOptions::resolve('workspace_privacy', [])]
        ));
    }

    public function saveExperienceLevel(Request $request)
    {
        if (!Auth::check()) return response()->json(['error' => 'unauthenticated'], 401);
        $level = $request->input('level');
        if (!in_array($level, ['beginning', 'intermediate', 'advanced'], true)) {
            return response()->json(['error' => 'invalid_level'], 400);
        }

        $researcher = $this->service->getResearcherByUserId(Auth::id());
        if (!$researcher) return response()->json(['error' => 'no_researcher'], 404);

        $this->service->updateResearcher($researcher->id, ['experience_level' => $level]);

        $this->logResearchActivity('update', 'workspace', (int) $researcher->id, null, ['method' => 'ResearchWorkspaceController@saveExperienceLevel', 'experience_level' => $level]);

        return response()->json(['ok' => true, 'level' => $level]);
    }
}

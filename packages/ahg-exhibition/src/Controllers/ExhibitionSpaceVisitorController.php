<?php

/**
 * ExhibitionSpaceVisitorController - exhibition space visitor experience: recommendations, object and room questions, conversation, text-to-speech, annotations, guided tours and audio, presence, visit events, accessible tour, companion, walkthroughs and book pages
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Controllers;

use AhgExhibition\Services\ExhibitionSpaceService;
use Illuminate\Http\Request;

/**
 * exhibition space visitor experience: recommendations, object and room questions, conversation, text-to-speech, annotations, guided tours and audio, presence, visit events, accessible tour, companion, walkthroughs and book pages
 *
 * Split out of ExhibitionSpaceController (shared code in ExhibitionSpaceControllerBase).
 */
class ExhibitionSpaceVisitorController extends ExhibitionSpaceControllerBase
{
    /** In-twin recommendations (heratio#1149): related objects for an information object. */
    public function recommendAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $io = (int) $request->query('io', 0);
        if ($io <= 0) {
            return response()->json(['ok' => true, 'items' => $this->service->roomRecommendations($space)]);   // #1149 picker: all room suggestions
        }
        $items = $this->service->recommendations($space, $io);
        foreach ($items as &$it) {
            if (empty($it['thumb_url'])) {
                $it['thumb_url'] = $this->service->thumbnailUrl((int) $it['io_id']);
            }
        }

        return response()->json(['ok' => true, 'items' => $items]);
    }

    /** Public: AI-describe an object (walkthrough "T = talk" docent). ?fresh=1 forces a
     *  brand-new AI description even when one is cached (heratio#1167); staff only, so a
     *  visitor cannot make every request a new AI call. */
    public function describeObjectAjax(Request $request, int $ioId)
    {
        if ($request->boolean('fresh') && \AhgCore\Services\AclService::hasPermission(auth()->id(), 'update')) {
            \Illuminate\Support\Facades\Cache::forget('exh_ai_desc_v2_'.$ioId);
        }
        $desc = $this->service->aiDescribeObject($ioId);

        return response()->json(['ok' => $desc !== null, 'description' => $desc]);
    }

    /** heratio#1185 - AI docent: answer a visitor's question about an object, grounded in its catalogue record. */
    public function askObjectAjax(Request $request, int $ioId)
    {
        $data = $request->validate(['q' => 'required|string|max:300', 'lang' => 'nullable|string|max:12']);
        $answer = $this->service->aiAnswerAboutObject($ioId, $data['q'], $data['lang'] ?? null);

        return response()->json(['ok' => $answer !== null, 'answer' => $answer]);
    }

    /**
     * heratio#1185 - AI docent, ROOM scope: answer a visitor's free-form question about the
     * whole exhibition, grounded ONLY in the objects placed in this building. Public, read-only.
     */
    public function askRoomAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['q' => 'required|string|max:300', 'lang' => 'nullable|string|max:12']);
        $answer = $this->service->aiAnswerAboutRoom($space, $data['q'], $data['lang'] ?? null);

        return response()->json(['ok' => $answer !== null, 'answer' => $answer]);
    }

    /**
     * heratio#1185 - conversational room docent (multi-turn, room-aware). Carries the recent
     * transcript + the visitor's location, returns a grounded answer plus a suggested next
     * object to walk to. POST (history can exceed a query string). Public + read-only.
     */
    public function converseRoomAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'q' => 'required|string|max:300',
            'near_io' => 'sometimes|nullable|integer',
            'room_id' => 'sometimes|nullable|integer',
            'lang' => 'sometimes|nullable|string|max:12',
        ]);
        // SECURITY: the conversation so far is kept on the server, per visitor
        // session and space. A history sent by the browser is ignored: it let
        // anyone write fake docent turns into the prompt to steer the answer.
        $key = 'exhibition_docent_history.'.(int) $space->id;
        $res = $this->service->aiConverseRoom(
            $space,
            $data['q'],
            (array) $request->session()->get($key, []),
            $data['near_io'] ?? null,
            $data['room_id'] ?? null,
            $data['lang'] ?? null
        );
        if ($res['answer'] !== null) {
            $turns = (array) $request->session()->get($key, []);
            $turns[] = ['q' => mb_substr($data['q'], 0, 300), 'a' => mb_substr((string) $res['answer'], 0, 600)];
            $request->session()->put($key, array_slice($turns, -6));
        }

        return response()->json(['ok' => $res['answer'] !== null, 'answer' => $res['answer'], 'suggest' => $res['suggest']]);
    }

    /** heratio#1185 - suggested follow-up question chips for the room docent (grounded in real objects). */
    public function roomQuestionsAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }

        return response()->json(['ok' => true, 'questions' => $this->service->roomSuggestedQuestions($space)]);
    }

    /**
     * #1168 - neural TTS for the walkthrough narration. Synthesises $text via the
     * AI gateway (Piper) and returns WAV; 502 if unavailable so the client falls
     * back to browser speech. Public (the walkthrough is public).
     */
    public function ttsAjax(Request $request)
    {
        $text = trim((string) $request->input('text', ''));
        if ($text === '') {
            return response()->noContent();
        }
        if (! class_exists(\AhgAiServices\Services\TtsService::class)) {
            return response('', 502);
        }
        $audio = app(\AhgAiServices\Services\TtsService::class)->synthesize($text, $request->input('voice'));
        if ($audio === null) {
            return response('', 502);
        }

        return response($audio, 200)
            ->header('Content-Type', 'audio/wav')
            ->header('Cache-Control', 'public, max-age=86400');
    }

    /** heratio#1165 - add a wall graffiti annotation (public, walkthrough). */
    public function annotationAddAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $saved = $this->service->addAnnotation($space, $request->all());

        return response()->json(['ok' => $saved !== null, 'annotation' => $saved]);
    }

    /** heratio#1165 - delete a graffiti annotation (click-to-delete). */
    public function annotationDeleteAjax(string $slug, int $id)
    {
        $space = $this->service->getBySlug($slug);
        if ($space) {
            $this->service->deleteAnnotation($space, $id);
        }

        return response()->json(['ok' => true]);
    }

    /** Save the authored audio guided tour (curator). */
    public function saveGuidedTourAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $this->service->saveGuidedTour($space, $request->input('tours', []));

        return response()->json(['ok' => true]);
    }

    /** AJAX: upload a pre-recorded narration clip for a tour stop; returns its web path. */
    public function uploadTourAudio(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        // Validate by extension (audio MIME varies by browser/OS); keep it small-ish.
        $request->validate([
            'audio' => 'required|file|extensions:mp3,wav,m4a,ogg,aac|max:25600',
        ]);
        $file = $request->file('audio');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp3');
        $dir = rtrim((string) config('heratio.uploads_path'), '/').'/exhibition-tour-audio';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $base = \Illuminate\Support\Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'narration';
        $filename = $base.'-'.substr(md5((string) microtime(true)), 0, 8).'.'.$ext;
        $file->move($dir, $filename);

        return response()->json(['ok' => true, 'path' => '/uploads/exhibition-tour-audio/'.$filename]);
    }

    /** heratio#1150 - multi-user presence heartbeat: upsert my pose, return live peers + tour state. */
    public function presenceBeatAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        // Only authenticated staff may act as a docent / drive the guided tour.
        $isDocent = auth()->check();
        $state = $this->service->presenceBeat($space, $request->all(), $isDocent);

        return response()->json(['ok' => true, 'can_docent' => $isDocent] + $state);
    }

    /** heratio#1150 - drop my presence row when I leave the walkthrough (sendBeacon). */
    public function presenceLeaveAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if ($space) {
            $this->service->presenceLeave($space, (string) $request->input('token', ''));
        }

        return response()->json(['ok' => true]);
    }

    /** heratio#1173 - log a visitor event (object view etc) from the walkthrough. */
    public function visitEventAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if ($space) {
            $this->service->recordVisitEvent(
                $space,
                (string) $request->input('token', ''),
                (string) $request->input('type', 'object'),
                $request->input('room_id') !== null ? (int) $request->input('room_id') : null,
                $request->input('object_id') !== null ? (int) $request->input('object_id') : null,
            );
        }

        return response()->json(['ok' => true]);
    }

    /** Admin: precompute AI recommendations across the building via the AI gateway. */
    public function generateRecommendationsAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }

        return response()->json($this->service->generateAiRecommendations($space));
    }

    // ===================================================================
    // Digital twin - 2.5D pannable walkthrough (heratio#1138, Phase 2)
    // ===================================================================

    /** heratio#1194 - accessible (text + narration, keyboard) alternative to the 3D walkthrough. */
    public function accessibleTour(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        return view('ahg-exhibition::exhibition-space.accessible-tour', [
            'space' => $space,
            'stops' => $this->service->accessibleTour($space),
        ]);
    }

    /**
     * heratio#1191 - on-site AR companion (first slice). A mobile-first, one-handed
     * "companion" page a visitor opens on their phone in the physical gallery (QR /
     * short URL). It shows the room's twin-sourced object info as large tap-friendly
     * cards (reusing accessibleTour()) and embeds the grounded room AI docent (reusing
     * the existing ask-room endpoint). Public, read-only.
     *
     * NOT in this slice: geo / marker AR anchoring (camera passthrough + placing the
     * cards in 3D space relative to the twin's object placements). That is the next
     * slice - see docs/reference/onsite-companion.md.
     */
    public function companion(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        return view('ahg-exhibition::exhibition-space.companion', [
            'space' => $space,
            'stops' => $this->service->accessibleTour($space),
            'questions' => $this->service->roomSuggestedQuestions($space),
        ]);
    }

    public function walkthrough(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        $building = $this->service->getWalkthroughBuilding($space);
        // The walkthrough renders if ANY room in the building (or a corridor) has
        // content - not just the room whose slug was opened.
        $hasContent = count($building['corridor'] ?? []) > 0;
        foreach ($building['rooms'] as $r) {
            $hasContent = $hasContent || count($r['stops'] ?? []) > 0;
        }

        // #1192 event mode: arriving via a ticketed opening (?event=<token>) surfaces the event
        // banner + auto-identifies the verified attendee (pinned in session by the join action).
        $eventCtx = null;
        $eventToken = (string) $request->query('event', '');
        if ($eventToken !== '') {
            $ev = app(\AhgExhibition\Services\ExhibitionEventService::class)->getByToken($eventToken);
            if ($ev) {
                $att = session('exhibition_event_attendee');
                $eventCtx = [
                    'title' => $ev->title ?? 'Live opening',
                    'host' => $ev->host_name ?? null,
                    'attendee_name' => (is_array($att) && ($att['event_token'] ?? null) === $eventToken) ? ($att['name'] ?? null) : null,
                ];
            }
        }

        // #1153/#1193 promoted: the live walkthrough is now the ESM/three-r169 view with in-room
        // Gaussian splats, the conversational docent and live-opening mode (the old r137 view is retired).
        return view('ahg-exhibition::exhibition-space.walkthrough', [
            'space' => $space,
            'stops' => $this->service->getWalkthroughStops((int) $space->id),
            'walls' => $this->service->getWalls((int) $space->id),
            'building' => $building,
            'hasContent' => $hasContent,
            'canDocent' => auth()->check(),   // #1150 - logged-in staff can run a guided tour
            'annotations' => $this->service->listAnnotations($space),   // #1165 - wall graffiti
            'guidedTour' => $this->service->getGuidedTour($space),      // authored audio tour
            'eventCtx' => $eventCtx,
        ]);
    }

    /**
     * Book reader: the page images of one placed object (a scrapbook or album on a desk), as
     * JSON for the walkthrough. Only answers for a placement in this space's building that the visitor
     * may see, and only lists pages the visitor may see (ExhibitionSpaceService::getBookPages).
     */
    public function bookPages(string $slug, int $placement)
    {
        $space = $this->service->getBySlug($slug);
        $book = $space ? $this->service->getBookPages($space, $placement) : null;
        if (! $book) {
            abort(404);
        }

        return response()->json($book);
    }

    /**
     * heratio#1153 - WebGPU renderer SPIKE (proof page, not the live walkthrough).
     * A minimal first-person room renderer built on modern three.js ES modules +
     * WebGPURenderer (which auto-falls-back to WebGL2 where WebGPU is unavailable),
     * to validate the renderer stack + importmap-under-CSP + jsm loaders/controls +
     * scan-shell loading before any migration of the live r137 walkthrough. The live
     * walkthrough() above is deliberately untouched.
     */
    public function walkthroughWebgpu(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        return view('ahg-exhibition::exhibition-space.walkthrough-webgpu', [
            'space' => $space,
            'building' => $this->service->getWalkthroughBuilding($space),
        ]);
    }

    /**
     * heratio#1153/#1193 - BETA walkthrough: identical data to walkthrough(), rendered by the
     * ESM/three-r169 view (walkthrough-next) that keeps WebGLRenderer but adds in-room Gaussian
     * splats via GaussianSplats3D DropInViewer. The live walkthrough() stays on r137 until this
     * is signed off. Same payload so the A/B comparison is apples-to-apples.
     */
    public function walkthroughNext(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        $building = $this->service->getWalkthroughBuilding($space);
        $hasContent = count($building['corridor'] ?? []) > 0;
        foreach ($building['rooms'] as $r) {
            $hasContent = $hasContent || count($r['stops'] ?? []) > 0;
        }

        // #1192 event mode: arriving via a ticketed opening (?event=<token>) surfaces the event
        // banner and auto-identifies the verified attendee (pinned in session by the join action)
        // in the presence beat, so co-present ticket holders see each other by name.
        $eventCtx = null;
        $eventToken = (string) $request->query('event', '');
        if ($eventToken !== '') {
            $ev = app(\AhgExhibition\Services\ExhibitionEventService::class)->getByToken($eventToken);
            if ($ev) {
                $att = session('exhibition_event_attendee');
                $eventCtx = [
                    'title' => $ev->title ?? 'Live opening',
                    'host' => $ev->host_name ?? null,
                    'attendee_name' => (is_array($att) && ($att['event_token'] ?? null) === $eventToken) ? ($att['name'] ?? null) : null,
                ];
            }
        }

        // walkthrough-next is now an alias of the promoted walkthrough view (same ESM/r169 content).
        return view('ahg-exhibition::exhibition-space.walkthrough', [
            'space' => $space,
            'stops' => $this->service->getWalkthroughStops((int) $space->id),
            'walls' => $this->service->getWalls((int) $space->id),
            'building' => $building,
            'hasContent' => $hasContent,
            'canDocent' => auth()->check(),
            'annotations' => $this->service->listAnnotations($space),
            'guidedTour' => $this->service->getGuidedTour($space),
            'eventCtx' => $eventCtx,
        ]);
    }

    /** AJAX (builder): save the ordered guided-route for the walkthrough. */
    public function saveWalkthroughPath(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false, 'error' => 'Space not found.'], 404);
        }
        $data = $request->validate([
            'order' => 'present|array',
            'order.*' => 'integer|min:1',
        ]);
        $this->service->saveWalkthroughPath((int) $space->id, $data['order']);

        return response()->json(['ok' => true]);
    }
}

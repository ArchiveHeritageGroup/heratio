<?php

use AhgCore\Controllers\ClipboardController;
use AhgCore\Controllers\IiifController;
use AhgCore\Controllers\TtsController;
use AhgCore\Controllers\VoiceController;
use Illuminate\Support\Facades\Route;

// Client-side error logging - captures JS errors to Laravel log
Route::post('/api/log-error', function (\Illuminate\Http\Request $request) {
    \Log::warning('[JS Error] '.($request->input('message', 'Unknown JS error')), [
        'url' => $request->input('url', ''),
        'page' => $request->input('page', ''),
        'line' => $request->input('line', ''),
        'col' => $request->input('col', ''),
        'stack' => $request->input('stack', ''),
        'ua' => $request->userAgent(),
    ]);

    return response()->json(['logged' => true]);
})->name('api.log-error');

// TTS (Text-to-Speech) API endpoints - AJAX, used by TTS widget
Route::get('/tts/settings', [TtsController::class, 'settings'])->name('tts.settings');
Route::get('/tts/pdfText', [TtsController::class, 'pdfText'])->name('tts.pdfText');
// Legacy AtoM URL aliases (JS widgets may use /index.php/tts/...)
Route::get('/index.php/tts/settings', [TtsController::class, 'settings'])->name('tts.settings.legacy');
Route::get('/index.php/tts/pdfText', [TtsController::class, 'pdfText'])->name('tts.pdfText.legacy');

// Voice settings endpoint - voiceCommands.js fetches this at init.
// Path matches the legacy AtoM URL hard-coded into the bundled JS.
Route::get('/index.php/ahgVoice/getSettings', [VoiceController::class, 'getSettings'])->name('voice.settings');
Route::get('/ahgVoice/getSettings', [VoiceController::class, 'getSettings'])->name('voice.settings.modern');

// heratio#1767 - server speech-to-text fallback for voice search (browsers without
// the speech API). Public like voice search itself; sign-in, size, type and rate
// limits are enforced in the controller from the voice_stt_* settings.
Route::get('/voice/stt/config', [\AhgCore\Controllers\VoiceSttController::class, 'config'])->name('voice.stt.config');
Route::post('/voice/stt', [\AhgCore\Controllers\VoiceSttController::class, 'transcribe'])->name('voice.stt.transcribe')->middleware('throttle:10,1');

// IIIF viewer settings endpoint (closes audit issue #81). The master
// layout injects window.AHG_IIIF synchronously so the viewer init can
// read it without a fetch; this endpoint exists for any future
// fetch-based consumer (SPA shells, harvesters, etc.).
//
// Path is /api/iiif-settings rather than /iiif/settings because nginx
// routes the entire /iiif/ prefix to the Cantaloupe image server (see
// /etc/nginx ^~ /iiif/ block) - colliding here would 404 from Java.
Route::get('/api/iiif-settings', [IiifController::class, 'getSettings'])->name('iiif.viewer.settings');

// heratio#1202 - storytelling engine (admin): theme -> AI narrative from catalogue objects
Route::middleware('auth')->group(function () {
    Route::get('/admin/stories', [\AhgCore\Controllers\StorytellingController::class, 'index'])->name('stories.index');
    Route::post('/admin/stories/generate', [\AhgCore\Controllers\StorytellingController::class, 'generateAjax'])->name('stories.generate')->middleware('acl:create');
    Route::post('/admin/stories/save', [\AhgCore\Controllers\StorytellingController::class, 'saveAjax'])->name('stories.save')->middleware('acl:create');
    Route::get('/admin/stories/search', [\AhgCore\Controllers\StorytellingController::class, 'searchAjax'])->name('stories.search');
    Route::post('/admin/stories/on-this-day', [\AhgCore\Controllers\StorytellingController::class, 'onThisDayAjax'])->name('stories.on-this-day')->middleware('acl:create');
});
// Public, shareable story page (two-segment path - safe from the single-segment /{slug} catch-all).
Route::get('/stories/{slug}', [\AhgCore\Controllers\StorytellingController::class, 'show'])
    ->where('slug', '[a-z0-9][a-z0-9-]*')->name('stories.show');

// heratio#1331 - admin "Apply sector profile" UI (existing installs); same engine
// as bin/install --sector. Admin-gated (auth group + canAdmin in the controller).
Route::middleware('auth')->group(function () {
    Route::get('/admin/sector-profile', [\AhgCore\Controllers\SectorProfileController::class, 'index'])->name('admin.sector-profile');
    Route::post('/admin/sector-profile', [\AhgCore\Controllers\SectorProfileController::class, 'apply'])->name('admin.sector-profile.apply')->middleware('admin');
    // heratio#1734: deleted digital objects in the trash.
    Route::get('/admin/trash', [\AhgCore\Controllers\TrashController::class, 'index'])->name('admin.trash')->middleware('admin');
    Route::post('/admin/trash/{id}/restore', [\AhgCore\Controllers\TrashController::class, 'restore'])->name('admin.trash.restore')->whereNumber('id')->middleware('admin');
    Route::post('/admin/trash/{id}/purge', [\AhgCore\Controllers\TrashController::class, 'purge'])->name('admin.trash.purge')->whereNumber('id')->middleware('admin');
    // heratio#1757 / #1758: check a master out for editing and back in.
    Route::get('/admin/media-checkout', [\AhgCore\Controllers\MediaCheckoutController::class, 'index'])->name('admin.media-checkout')->middleware('admin');
    // heratio#1416: interface translation coverage per locale (read-only).
    Route::get('/admin/ui-translation-coverage', [\AhgCore\Controllers\UiTranslationCoverageController::class, 'index'])->name('admin.ui-translation-coverage')->middleware('admin');
    Route::post('/digitalobject/{id}/checkout', [\AhgCore\Controllers\MediaCheckoutController::class, 'checkout'])->name('io.digitalobject.checkout')->whereNumber('id')->middleware(['acl:update', 'record.unlocked:object']);
    Route::get('/digitalobject/{id}/checkout/download', [\AhgCore\Controllers\MediaCheckoutController::class, 'download'])->name('io.digitalobject.checkout.download')->whereNumber('id')->middleware('acl:update');
    Route::post('/digitalobject/{id}/checkin', [\AhgCore\Controllers\MediaCheckoutController::class, 'checkin'])->name('io.digitalobject.checkin')->whereNumber('id')->middleware(['acl:update', 'record.unlocked:object']);
    Route::post('/digitalobject/{id}/checkout/cancel', [\AhgCore\Controllers\MediaCheckoutController::class, 'cancel'])->name('io.digitalobject.checkout.cancel')->whereNumber('id')->middleware('acl:update');
});

// heratio#1205 - capture / at-risk register (admin): the records most in need of digitisation or
// most at risk of loss, ranked by transparent catalogue signals (no master surrogate, poor/fragile
// condition, endangerment flags). The detection-and-triage foundation of the capture network.
// Multi-segment path keeps it clear of the single-segment /{slug} archival-record catch-all.
Route::middleware('auth')->group(function () {
    Route::get('/admin/capture-priority', [\AhgCore\Controllers\CapturePriorityController::class, 'index'])->name('capture-priority.index');

    // heratio#1205 - capture queue workflow (admin): the actionable layer on top of the at-risk
    // register. Operators pull a record into a working queue, track its status (queued -> in
    // progress -> captured / deferred), assign it, note it, and pull it back out. Status values come
    // from the Dropdown Manager group `capture_queue_status` (CaptureQueueService). All writes are
    // confined to ahg_capture_queue; no AtoM base tables are touched. Multi-segment paths keep this
    // clear of the single-segment /{slug} archival-record catch-all.
    Route::get('/admin/capture-priority/queue', [\AhgCore\Controllers\CaptureQueueController::class, 'index'])->name('capture-priority.queue');
    // Read-only CSV export of the current queue (respects the active ?status= filter); streamed.
    Route::get('/admin/capture-priority/queue/export', [\AhgCore\Controllers\CaptureQueueController::class, 'export'])->name('capture-priority.queue.export');
    Route::post('/admin/capture-priority/queue/add', [\AhgCore\Controllers\CaptureQueueController::class, 'store'])->name('capture-priority.queue.add')->middleware('acl:create');
    Route::post('/admin/capture-priority/queue/status', [\AhgCore\Controllers\CaptureQueueController::class, 'setStatus'])->name('capture-priority.queue.status')->middleware('acl:update');
    Route::post('/admin/capture-priority/queue/assign', [\AhgCore\Controllers\CaptureQueueController::class, 'assign'])->name('capture-priority.queue.assign')->middleware('acl:update');
    Route::post('/admin/capture-priority/queue/remove', [\AhgCore\Controllers\CaptureQueueController::class, 'remove'])->name('capture-priority.queue.remove')->middleware('acl:delete');
});
// Metadata completeness / data-quality dashboard (admin): a read-only audit that surfaces PUBLISHED
// archival descriptions missing key descriptive fields (title, scope/abstract, level of description,
// creation date, creator, subjects, digital object / master surrogate) so cataloguers can close the
// gaps. DISTINCT from the capture-priority register above (that is about at-risk physical capture;
// this is about the QUALITY of the metadata already recorded). Read-only, no writes, no AI calls.
// Multi-segment path keeps it clear of the single-segment /{slug} archival-record catch-all.
Route::middleware('auth')->group(function () {
    Route::get('/admin/data-quality', [\AhgCore\Controllers\DataQualityController::class, 'index'])->name('data-quality.index');
});

// heratio#1244 (first slice) - preservation maturity self-assessment (admin): a read-only dashboard
// that scores the running instance, evidence-based, against the five functional areas of the NDSA
// Levels of Digital Preservation (storage, integrity, information security, metadata, file formats).
// Each area gets an achieved level (Not yet, Level 1..4), a short evidence string, and the next gap
// to close. Honest, conservative scoring from concrete records; absence lowers the level, never a 500.
// Read-only - no writes, no ALTER, no AI calls. The two-segment /admin/preservation-maturity path
// keeps it clear of the single-segment /{slug} archival-record catch-all.
Route::middleware('auth')->group(function () {
    Route::get('/admin/preservation-maturity', [\AhgCore\Controllers\PreservationMaturityController::class, 'index'])->name('preservation-maturity.index');
});

// heratio#1244 (maturity self-assessment slice) - human-entered preservation maturity
// SELF-ASSESSMENT (admin): the organisational counterpart to the read-only computed
// /admin/preservation-maturity dashboard above. Where that surface scores the running
// instance from concrete records, this one records what the institution says about
// ITSELF when it rates its practice section by section against a recognised
// international maturity model - the NDSA Levels of Digital Preservation or the DPC
// Rapid Assessment Model (DPC RAM). It stores assessment runs + a rating per section,
// renders a maturity profile (CSS-only radar + bars) and a history of past runs to
// show progress over time, and exports a run as .json. All writes are confined to the
// NEW side tables preservation_self_assessment + preservation_self_assessment_rating
// via PreservationSelfAssessmentService; no AtoM base table is written, no ALTER, no
// AI call. Enumerated values (model, level labels) come from the Dropdown Manager
// (assessment_model + maturity_level). Every path is MULTI-SEGMENT so it can never
// collide with the single-segment /{slug} archival-record catch-all; a fresh /
// mid-migration install (tables absent) degrades to a calm empty state, never a 500.
Route::middleware('auth')->group(function () {
    Route::get('/admin/preservation-self-assessment', [\AhgCore\Controllers\PreservationSelfAssessmentController::class, 'index'])->name('preservation-self-assessment.index');
    Route::post('/admin/preservation-self-assessment/start', [\AhgCore\Controllers\PreservationSelfAssessmentController::class, 'start'])->name('preservation-self-assessment.start')->middleware('acl:create');
    Route::get('/admin/preservation-self-assessment/{id}', [\AhgCore\Controllers\PreservationSelfAssessmentController::class, 'edit'])->whereNumber('id')->name('preservation-self-assessment.edit');
    Route::post('/admin/preservation-self-assessment/{id}', [\AhgCore\Controllers\PreservationSelfAssessmentController::class, 'update'])->whereNumber('id')->name('preservation-self-assessment.update')->middleware('acl:update');
    Route::get('/admin/preservation-self-assessment/{id}/profile', [\AhgCore\Controllers\PreservationSelfAssessmentController::class, 'profile'])->whereNumber('id')->name('preservation-self-assessment.profile');
    Route::get('/admin/preservation-self-assessment/{id}/export', [\AhgCore\Controllers\PreservationSelfAssessmentController::class, 'export'])->whereNumber('id')->name('preservation-self-assessment.export');
    Route::post('/admin/preservation-self-assessment/{id}/delete', [\AhgCore\Controllers\PreservationSelfAssessmentController::class, 'destroy'])->whereNumber('id')->name('preservation-self-assessment.destroy')->middleware('acl:delete');
});

// heratio#1244 (WARC web-archiving slice) - the web-archive ADMIN SURFACE now lives in ONE place:
// the ahg-scan package (AhgScan\Controllers\WebArchiveController, routes/web-archive.php, route
// names web-archive.*). That single surface offers BOTH capture modes (archive a submitted URL,
// AND snapshot a published record's own page) and is backed by the reusable ENGINES that stay
// here in ahg-core: WarcCaptureService (SSRF-guarded capture for both modes + same-host
// subresources) and WarcReplayService (the length-delimited WARC 1.1 parser + replay model). The
// duplicate ahg-core WebArchiveController + its routes were removed in the #1244 merge so there is
// exactly ONE controller registering the web-archive.* names (no route collision). The single
// warc_capture table + the warc_capture_status dropdown are still installed from this package's
// service provider; the .warc bytes live on disk under config('heratio.storage_path').'/web-archive'.

// heratio#1244 (fixity slice) - fixity / integrity verification report (admin): a read-only
// dashboard that shows how many digital objects carry a verifiable checksum baseline, how many
// have never been verified, and the result roll-up of the most recent verification sweep
// (match / mismatch / missing_file / ...). The actual verification is done out-of-band by the
// bounded "php artisan ahg:fixity-sweep" command (default 100, hard-capped) + its daily schedule;
// the page never runs a sweep itself. This is the actionable "Integrity" functional area of the
// NDSA Levels of Digital Preservation. Read-only over digital_object - the only writes anywhere
// are append-only rows in the NEW core_fixity_check_log table; no ALTER, no AI calls. The
// two-segment /admin/fixity path keeps it clear of the single-segment /{slug} archival-record
// catch-all (that route only ever matches ONE path segment). A zero-object / missing-table state
// renders a calm empty card, never a 500.
Route::middleware('auth')->group(function () {
    Route::get('/admin/fixity', [\AhgCore\Controllers\FixityController::class, 'index'])->name('fixity.index');
});

// heratio#1211 (accessibility slice) - digital accessibility coverage report (admin): a read-only
// HEURISTIC coverage report (NOT a WCAG conformance audit) over the accessibility-relevant metadata
// Heratio stores - image text descriptions, captions / subtitles and transcripts for audio-visual
// surrogates, 3D-model alternative text, and how much of the catalogue is readable in more than one
// language. Each area gets a coverage level + an honest gap recommendation, with WCAG 2.1 AA success
// criteria cited as an international reference. Where the schema has no place to record a signal
// (e.g. no dedicated image alt-text column) the area is reported as Not measured, never invented.
// Cheap aggregate COUNTs only, every query Schema::hasTable / hasColumn-guarded - read-only over the
// catalogue, no writes, no ALTER, no AI calls. The two-segment /admin/accessibility path keeps it
// clear of the single-segment /{slug} archival-record catch-all (that route only ever matches ONE
// path segment). A zero-content / missing-table state renders a calm empty card, never a 500.
Route::middleware('auth')->group(function () {
    Route::get('/admin/accessibility', [\AhgCore\Controllers\AccessibilityReportController::class, 'index'])->name('accessibility.index');
});

// heratio#1211 (alt-text curation slice) - the actionable companion to the read-only accessibility
// report above. The report surfaced that published image surrogates carry essentially no genuine
// alternative text (the catalogue has no dedicated alt-text column). This admin surface lets
// cataloguers and contributors CURATE real, human-authored alt text into the NEW image_alt_text
// side table: a bounded, paginated worklist of PUBLISHED image digital objects MISSING alt text in
// the working language, an inline add/edit form (POST), and a live coverage figure. Lang-aware
// (international; Afrikaans is a first-class working language). The ONLY write is the upsert in
// store(), confined to image_alt_text; no AtoM base table is written, no ALTER, no AI call (alt text
// is human-authored here). The two-segment /admin/alt-text paths keep this clear of the
// single-segment /{slug} archival-record catch-all (that route only ever matches ONE path segment).
// A zero-content / missing-table state renders a calm empty state, never a 500.
Route::middleware('auth')->group(function () {
    Route::get('/admin/alt-text', [\AhgCore\Controllers\AltTextController::class, 'index'])->name('alt-text.index');
    Route::post('/admin/alt-text/save', [\AhgCore\Controllers\AltTextController::class, 'store'])->name('alt-text.save')->middleware('acl:update');
    // OPTIONAL AI assist: a DRAFT alt-text suggestion for one image, via the sanctioned
    // AHG AI gateway vision model (never a node port). Returns JSON; the draft is shown
    // labelled "AI-suggested - review and edit before saving" and is NEVER auto-saved -
    // the curator saves through alt-text.save above. Degrades cleanly (JSON ok:false,
    // HTTP 200) when the gateway is unavailable. Multi-segment path keeps it clear of
    // the single-segment /{slug} archival-record catch-all.
    Route::post('/admin/alt-text/suggest', [\AhgCore\Controllers\AltTextController::class, 'suggest'])->name('alt-text.suggest')->middleware('acl:update');
});

// Public "race against loss" awareness board: a dignified, anonymous, read-only top-N of the records
// most at risk of being lost, drawn from the same CapturePriorityService. /race-against-loss is a
// SINGLE-segment public path (like /explore and /reconstructions). ahg-core boots early, so this is
// registered before the single-segment /{slug} archival-record catch-all in
// ahg-information-object-manage and wins the match (first-registered route wins).
Route::get('/race-against-loss', [\AhgCore\Controllers\CapturePriorityController::class, 'publicBoard'])->name('capture-priority.public');

// heratio#1208 - public "Ask the collection": plain-language question -> answer grounded in the
// institution's own corpus via the KM (knowledge-management RAG) service, with cited sources, and
// honest when the corpus does not cover the question. The collection-wide, anonymous cousin of the
// room-scoped exhibition docent. Multi-segment paths keep this clear of the single-segment /{slug}
// archival-record catch-all (which only ever matches ONE path segment). Public - no auth, one cheap
// KM call per ask.
Route::get('/ask-the-collection', [\AhgCore\Controllers\AskCollectionController::class, 'index'])->name('ask.collection');
Route::match(['get', 'post'], '/ask-the-collection/ask', [\AhgCore\Controllers\AskCollectionController::class, 'ask'])->name('ask.collection.ask');

// heratio#1211 - universal multilingual access (north-star first slice): a SEPARATE public surface
// that lets any visitor read a catalogue record's key metadata translated into their language, on
// demand, grounded in the real record text (never invented), via the SANCTIONED gateway translate
// path (AhgAiServices\Services\LlmService::translate -> https://ai.theahg.co.za/ai/v1). The original
// is always shown + authoritative; the translation is labelled "machine translation" and is never
// written back to the catalogue. Publication status is enforced (drafts 404 for the public).
//
// Both routes are MULTI-SEGMENT so they can never collide with the single-segment /{slug}
// archival-record catch-all in ahg-information-object-manage (that route only ever matches ONE path
// segment via its '[a-z0-9][a-z0-9-]*$' constraint). The POST ajax route is registered BEFORE the
// GET show route so '/record/translate' is never captured as an {idOrSlug} value.
Route::post('/record/translate', [\AhgCore\Controllers\MultilingualController::class, 'translateAjax'])->name('record.translate.ajax')->middleware('throttle:10,1'); // each call costs a machine translation
Route::get('/record/{idOrSlug}/translate', [\AhgCore\Controllers\MultilingualController::class, 'show'])
    ->where('idOrSlug', '[A-Za-z0-9][A-Za-z0-9_-]*')->name('record.translate');

// heratio#1211 - reading-language PREFERENCE (deepening universal multilingual access): a visitor
// sets a preferred reading language ONCE and it is remembered (1-year cookie + session) and applied
// to the translate page so they need not re-choose each visit. CSRF-protected POST. Validated against
// the SAME supported set the picker is built from; an unsupported value is ignored/cleared. No DB
// writes. Progressive enhancement: a normal form post (no JS) redirects back with the new ?lang=
// applied; a nonce'd fetch gets JSON. Single safe public path; never collides with the /{slug}
// archival-record catch-all (that route only matches a single segment AND excludes known prefixes).
Route::post('/reading-language', [\AhgCore\Controllers\ReadingLanguageController::class, 'set'])->name('reading-language.set');

// heratio#1211 - universal multilingual access (north-star NEXT slice): a public,
// read-only LANGUAGE-COVERAGE dashboard + an on-demand metadata-translation endpoint.
//
//  - GET /language-coverage shows, per language, how much of the PUBLISHED catalogue
//    (descriptions, authority records, vocabulary terms) can be read in it, as counts
//    + simple CSS bars, framed as a "help us reach more readers" invitation. All
//    figures are cheap aggregate COUNTs from the read-only LanguageCoverageService;
//    a zero total renders a calm empty-state, never a 500.
//  - POST /language-coverage/translate machine-translates ONE published record's key
//    metadata into a target language for DISPLAY ONLY, via the SANCTIONED gateway
//    client (MultilingualRecordService -> AhgAiServices\Services\LlmService::translate
//    -> https://ai.theahg.co.za/ai/v1), labelled "machine translation via the AHG
//    gateway - not an official translation". The original stays authoritative and is
//    never overwritten; drafts 404 for the public.
//
// /language-coverage is a SINGLE-segment public path, like /explore and
// /collection-overview. ahg-core boots early, so it is registered before the
// single-segment /{slug} archival-record catch-all in ahg-information-object-manage
// and wins the match (first-registered route wins). The POST translate route is
// MULTI-SEGMENT, so it can never be captured as a /{slug} value either way.
Route::get('/language-coverage', [\AhgCore\Controllers\LanguageCoverageController::class, 'index'])->name('language-coverage.index');
Route::post('/language-coverage/translate', [\AhgCore\Controllers\LanguageCoverageController::class, 'translate'])->name('language-coverage.translate')->middleware('throttle:10,1');

// heratio#1211 - universal multilingual access (north-star NEXT slice): a standalone,
// shareable public "READ THIS RECORD IN YOUR LANGUAGE" page. It shows a PUBLISHED
// record's title + descriptive metadata and a language picker, and PREFERS a real,
// human-authored translation over machine translation:
//
//   - When the catalogue already holds an information_object_i18n row for the chosen
//     culture, that text is shown labelled "official translation" (authoritative, no
//     gateway call).
//   - Otherwise the metadata is translated ON DEMAND via the SANCTIONED AHG AI gateway
//     client (MultilingualRecordService::translate -> AhgAiServices\Services\LlmService
//     ::translate -> https://ai.theahg.co.za/ai/v1, never a node port) and labelled
//     "machine translation via the AHG gateway - not an official translation".
//
// The original is always shown + authoritative; nothing is written back to the
// catalogue; drafts 404 for the public; gateway failure degrades to the original with
// a calm notice (never a 500).
//
// GET  /read/{idOrSlug}            is TWO-segment, so it can never collide with the
//                                  single-segment /{slug} archival-record catch-all in
//                                  ahg-information-object-manage (that route only ever
//                                  matches ONE path segment).
// POST /read/{idOrSlug}/translate  is MULTI-segment (catch-all-safe either way) and is
//                                  registered BEFORE the GET show route so a literal
//                                  '/read/translate'-style path can never be captured as
//                                  an {idOrSlug} value.
Route::post('/read/{idOrSlug}/translate', [\AhgCore\Controllers\ReadInLanguageController::class, 'translate'])
    ->where('idOrSlug', '[A-Za-z0-9][A-Za-z0-9_-]*')->name('read-in-language.translate')->middleware('throttle:10,1');
Route::get('/read/{idOrSlug}', [\AhgCore\Controllers\ReadInLanguageController::class, 'show'])
    ->where('idOrSlug', '[A-Za-z0-9][A-Za-z0-9_-]*')->name('read-in-language.show');

// heratio#1183 - point clouds: admin manager + public Potree viewer
Route::middleware('auth')->group(function () {
    Route::get('/admin/pointclouds', [\AhgCore\Controllers\PointCloudController::class, 'index'])->name('pointclouds.index');
    Route::post('/admin/pointclouds', [\AhgCore\Controllers\PointCloudController::class, 'store'])->name('pointclouds.store')->middleware('acl:create');
});
Route::get('/pointcloud/{slug}', [\AhgCore\Controllers\PointCloudController::class, 'show'])
    ->where('slug', '[a-z0-9][a-z0-9-]*')->name('pointclouds.show');
Route::get('/pointcloud/{slug}/status', [\AhgCore\Controllers\PointCloudController::class, 'status'])
    ->where('slug', '[a-z0-9][a-z0-9-]*')->name('pointclouds.status');

// heratio#1193 - Gaussian splats are uploaded as normal digital objects (the "Link digital
// object" path) and auto-rendered on the record by InjectSplatViewer. No separate manager.
// /splat/{slug} = legacy standalone viewer (existing ahg_gaussian_splat rows, e.g. the demo).
Route::get('/splat/{slug}', [\AhgCore\Controllers\GaussianSplatController::class, 'show'])
    ->where('slug', '[a-z0-9][a-z0-9-]*')->name('splats.show');
// Render a splat uploaded as a digital object on a record. Two-segment, catch-all-safe.
Route::get('/splat/do/{id}', [\AhgCore\Controllers\GaussianSplatController::class, 'showDigitalObject'])
    ->whereNumber('id')->name('splats.do');
// Raw splat bytes, resolved to the real on-disk location (object-id media is stored a shard
// deeper than its public /uploads URL). Range-capable so large scenes stream progressively.
Route::get('/splat/do/{id}/raw', [\AhgCore\Controllers\GaussianSplatController::class, 'rawDigitalObject'])
    ->whereNumber('id')->name('splats.do.raw');

// Public "Explore" hub: one landing page that makes this collection's public
// capabilities discoverable in one place (ask the collection, read a record in
// your language, reconstructions gallery, content credentials, system map, open
// data graph). Each card is gated by Route::has() in the controller, so a card
// only shows when its feature's package is installed - the hub never 500s or
// shows a dead link.
//
// /explore is a SINGLE-segment public path, like /reconstructions and /verify.
// ahg-core boots early, so this route is registered before the single-segment
// /{slug} archival-record catch-all in ahg-information-object-manage and wins the
// match. (First-registered route wins; the IO catch-all's exclusion list is a
// belt-and-braces for late-registered packages, not the mechanism relied on here.)
Route::get('/explore', [\AhgCore\Controllers\ExploreController::class, 'index'])->name('explore.index');

// Public "Collection at a glance" overview: a positive, visitor-facing snapshot of
// the PUBLISHED collection's size and shape (total descriptions, by level, top
// holding repositories, by century, digital/IIIF/3D coverage, and the actors,
// repositories, subjects and places it connects). All figures come from the
// read-only CollectionOverviewService as cheap aggregate COUNTs; breakdown rows
// deep-link into the GLAM browse with the matching filter only when that route
// exists (Route::has-gated in the controller). Zero records / missing tables render
// a calm "still being catalogued" empty-state, never a 500. This is the welcoming
// outward counterpart to the admin data-quality dashboard (which shows gaps).
//
// /collection-overview is a SINGLE-segment public path, like /explore and
// /open-data. ahg-core boots early, so this route is registered before the
// single-segment /{slug} archival-record catch-all in ahg-information-object-manage
// and wins the match. (First-registered route wins.)
Route::get('/collection-overview', [\AhgCore\Controllers\CollectionOverviewController::class, 'index'])->name('collection.overview');

// Public "Open Data & APIs" hub: one landing page that surfaces every open-data
// endpoint this platform exposes for researchers and developers (the linked-data
// graph, bulk dataset dumps, OAI-PMH, the VoID discovery document, the API
// reference, the content-credentials API, the RiC SPARQL endpoint, ResourceSync).
// Each card is gated by Route::has() in the controller, so a card only shows when
// its feature's package is installed and at least one endpoint resolves - the hub
// never 500s and never shows a dead link.
//
// /open-data is a SINGLE-segment public path, like /explore and /reconstructions.
// ahg-core boots early, so this route is registered before the single-segment
// /{slug} archival-record catch-all in ahg-information-object-manage and wins the
// match. (First-registered route wins.)
Route::get('/open-data', [\AhgCore\Controllers\OpenDataController::class, 'index'])->name('open-data.index');

// Public ACCESSIBILITY STATEMENT (heratio#1211 north-star, public-statement slice):
// the standard, outward, human-readable conformance statement every public digital
// service is expected to publish, following the W3C model accessibility statement
// structure (commitment, conformance status against WCAG 2.2 with EN 301 549 named
// as ONE recognised harmonised standard - international, never one country's law,
// what is accessible, honest known limitations, how to report a barrier, and the
// preparation / last-reviewed date). Configurable institution / contact / level are
// read from the existing ahg_settings table with neutral international defaults; no
// new table. Distinct from the internal /admin/accessibility coverage report and the
// /admin/alt-text curation surface. Read-only; the controller falls back to an
// all-defaults statement so the page never 500s.
//
// /accessibility-statement is a SINGLE-segment public path, like /explore and
// /open-data above. ahg-core boots early, so this route is registered before the
// single-segment /{slug} archival-record catch-all in ahg-information-object-manage
// and wins the match (first-registered route wins; the IO catch-all's exclusion list
// is belt-and-braces, not the mechanism relied on here). A normal record slug still
// resolves, because the catch-all only matches a single-segment path that no earlier
// route has already claimed.
Route::get('/accessibility-statement', [\AhgCore\Controllers\AccessibilityStatementController::class, 'index'])->name('accessibility.statement');
// heratio#1788: one accessibility statement. The older static page at
// /pages/accessibility disagreed with this one, so it now points here.
Route::redirect('/pages/accessibility', '/accessibility-statement', 301);

// oEmbed provider endpoint (heratio#1211 family - discoverability/embedding). oEmbed
// ( https://oembed.com/ ) is the open standard that lets ANY consumer site turn a
// pasted Heratio record URL into a rich embeddable card (the same mechanism that
// auto-embeds a YouTube / Flickr link). A consumer calls:
//
//   GET /oembed?url={recordUrl}&format=json|xml&maxwidth=&maxheight=
//
// The handler resolves the `url` to a PUBLISHED record via OembedResolverService
// (URL -> first path segment -> slug -> status type_id=158 status_id=160 gate, root
// id=1 excluded) and returns an oEmbed 1.0 `rich` response with a small, self-
// contained, escaped embeddable HTML card linking back to the record. json (default,
// CORS-open) and xml (well-formed <oembed>) are both supported. Read-only, bounded to
// ONE record; a bad/missing/unknown/unpublished url returns a CLEAN oEmbed 404/400
// (an unsupported format a 501), never a 500.
//
// /oembed is a SINGLE-segment public path with the record URL carried in the `?url=`
// query string, so the path itself is just /oembed - exactly like /explore,
// /open-data and /accessibility-statement above. ahg-core boots early, so this route
// is registered before the single-segment /{slug} archival-record catch-all in
// ahg-information-object-manage and wins the match (first-registered route wins; and
// `oembed` is also on that catch-all's exclusion list by name). A normal record slug
// still resolves, because the catch-all only matches a single-segment path that no
// earlier route has already claimed.
Route::get('/oembed', [\AhgCore\Controllers\OembedController::class, 'index'])->name('oembed.endpoint');

// OpenSearch description document (search-provider autodiscovery). A browser or a
// federated discovery aggregator fetches GET /opensearch.xml to add this Heratio
// catalogue as a search provider. The document's html search template targets the
// REAL public catalogue search - GET /glam/browse?query={searchTerms} (the free-text
// param DisplayController::browse reads as $request->input('query')) - and, when the
// public JSON search route exists, also advertises GET /api/v1/informationobjects/
// search?query={searchTerms}. Read-only; the controller degrades to a minimal valid
// document rather than ever 500ing.
//
// The path is DOTTED (.xml), so it is inherently safe from the single-segment /{slug}
// archival-record catch-all in ahg-information-object-manage (that route only matches
// a slug of the form [a-z0-9][a-z0-9-]* - a dot disqualifies it). No boot-order or
// exclusion-list reliance is needed for catch-all safety here.
Route::get('/opensearch.xml', [\AhgCore\Controllers\OpenSearchController::class, 'index'])->name('opensearch.description');

// OpenSearch Suggestions extension (typeahead). A browser that has registered the
// catalogue as a search provider calls GET /opensearch/suggest?q={searchTerms} as
// the user types and renders the returned completions in the search bar. The handler
// returns the 4-element OpenSearch Suggestions JSON array, published-only and bounded,
// and degrades to the empty 4-element shape rather than ever 500ing. The path is
// TWO-segment (/opensearch/suggest), so it is inherently safe from the single-segment
// /{slug} archival-record catch-all - no exclusion-list entry is needed.
Route::get('/opensearch/suggest', [\AhgCore\Controllers\OpenSearchController::class, 'suggest'])->name('opensearch.suggest');

// Public "Recently added" surface: the newest PUBLISHED records, most-recent
// first (ORDER BY object.created_at DESC - the real creation signal, since
// information_object has no created_at), so visitors and returning researchers
// can see what is new. Three faces of the same bounded, read-only list served by
// RecentlyAddedController over the read-only RecentlyAddedService:
//
//   - GET /recent       the public Bootstrap-5 / central-theme card grid.
//   - GET /recent.json  the same list as machine data ({id, slug, title,
//                       created_at, url}), CORS-open.
//   - GET /recent.atom  a valid Atom 1.0 feed of recent additions (escaped XML).
//
// The DOTTED .json / .atom paths are declared FIRST and are inherently safe from
// the single-segment /{slug} archival-record catch-all (that route only matches a
// slug of the form [a-z0-9][a-z0-9-]* - a dot disqualifies it).
//
// /recent itself is a SINGLE-segment public path, exactly like /explore,
// /collection-overview, /open-data and /accessibility-statement above. ahg-core
// boots early, so this route is registered before the single-segment /{slug}
// archival-record catch-all in ahg-information-object-manage and wins the match
// (first-registered route wins; the IO catch-all's exclusion list is belt-and-
// braces, not the mechanism relied on here). A normal record slug still resolves,
// because the catch-all only matches a single-segment path that no earlier route
// has already claimed.
//
// Read-only - no writes, no ALTER, no AI calls, bounded LIMIT + offset paging
// (no full scan). A zero-result / missing-table state degrades to a calm empty
// page (or an empty but valid feed/JSON), never a 500.
Route::get('/recent.json', [\AhgCore\Controllers\RecentlyAddedController::class, 'json'])->name('recent.json');
Route::get('/recent.atom', [\AhgCore\Controllers\RecentlyAddedController::class, 'atom'])->name('recent.atom');
Route::get('/recent', [\AhgCore\Controllers\RecentlyAddedController::class, 'index'])->name('recent.index');

// Clipboard routes
Route::prefix('clipboard')->name('clipboard.')->group(function () {
    Route::match(['get', 'post'], '/', [ClipboardController::class, 'index'])->name('index');
    Route::match(['get', 'post'], '/view', [ClipboardController::class, 'index'])->name('view');
    Route::post('/add', [ClipboardController::class, 'add'])->name('add');
    Route::delete('/remove', [ClipboardController::class, 'remove'])->name('remove');
    Route::post('/clear', [ClipboardController::class, 'clear'])->name('clear');
    Route::post('/sync', [ClipboardController::class, 'sync'])->name('sync');
    Route::post('/save', [ClipboardController::class, 'save'])->name('save');
    Route::get('/load', [ClipboardController::class, 'loadForm'])->name('load');
    Route::post('/load', [ClipboardController::class, 'load'])->name('load.post');
    Route::get('/export/csv', [ClipboardController::class, 'exportCsv'])->name('export.csv');
    Route::get('/count', [ClipboardController::class, 'count'])->name('count');
    Route::post('/exportCheck', [ClipboardController::class, 'exportCheck'])->name('exportCheck');
});

// Object import select (auth required). TIFF/PDF merge routes live in ahg-preservation.
Route::middleware('auth')->group(function () {
    Route::get('/object/{slug}/import-select', fn ($slug) => view('ahg-core::object-import-select', ['slug' => $slug]))->name('object.importSelect');
});

// heratio#1764 - face recognition: people, naming, matching, search. Staff only
// (acl:update); faces are personal information. The person page is outside the
// group because the face_search_public setting can open it (controller decides).
Route::middleware(['auth', 'acl:update'])->prefix('admin/faces')->name('faces.')->group(function () {
    Route::get('/', [\AhgCore\Controllers\FaceRecognitionController::class, 'index'])->name('index');
    Route::post('/people', [\AhgCore\Controllers\FaceRecognitionController::class, 'storePerson'])->name('people.store');
    Route::post('/person/{id}', [\AhgCore\Controllers\FaceRecognitionController::class, 'updatePerson'])->whereNumber('id')->name('person.update');
    Route::get('/object/{id}', [\AhgCore\Controllers\FaceRecognitionController::class, 'object'])->whereNumber('id')->name('object');
    Route::get('/face/{id}/image', [\AhgCore\Controllers\FaceRecognitionController::class, 'image'])->whereNumber('id')->name('face.image');
    Route::post('/face/{id}/name', [\AhgCore\Controllers\FaceRecognitionController::class, 'name'])->whereNumber('id')->name('face.name');
    Route::post('/face/{id}/confirm', [\AhgCore\Controllers\FaceRecognitionController::class, 'confirm'])->whereNumber('id')->name('face.confirm');
    Route::post('/face/{id}/reject', [\AhgCore\Controllers\FaceRecognitionController::class, 'reject'])->whereNumber('id')->name('face.reject');
    Route::post('/face/{id}/unassign', [\AhgCore\Controllers\FaceRecognitionController::class, 'unassign'])->whereNumber('id')->name('face.unassign');
    Route::post('/search-photo', [\AhgCore\Controllers\FaceRecognitionController::class, 'searchPhoto'])->name('search-photo');
});
Route::get('/faces/person/{id}', [\AhgCore\Controllers\FaceRecognitionController::class, 'person'])->whereNumber('id')->name('faces.person');

// heratio#1445 - native-speaker review of machine-translated UI strings.
// acl:translate at the route; the controller narrows it to translators and admins.
Route::middleware(['auth', 'acl:translate'])->prefix('admin/translation-review')->name('translation-review.')->group(function () {
    Route::get('/', [\AhgCore\Controllers\UiStringReviewController::class, 'index'])->name('index');
    Route::get('/export', [\AhgCore\Controllers\UiStringReviewController::class, 'export'])->name('export');
    Route::post('/upload', [\AhgCore\Controllers\UiStringReviewController::class, 'upload'])->name('upload');
    Route::post('/apply', [\AhgCore\Controllers\UiStringReviewController::class, 'apply'])->name('apply');
    Route::get('/step', [\AhgCore\Controllers\UiStringReviewController::class, 'step'])->name('step');
    Route::post('/decide', [\AhgCore\Controllers\UiStringReviewController::class, 'decide'])->name('decide');
});

// heratio#1803 - records and repositories whose AI processing is switched off
// (AI4LAM principle 4). acl:update at the route; the controller checks the
// editor may update the record itself.
Route::middleware(['auth', 'acl:update'])->prefix('admin/ai-optout')->name('ai-optout.')->group(function () {
    Route::get('/', [\AhgCore\Controllers\AiOptOutController::class, 'index'])->name('index');
    Route::post('/', [\AhgCore\Controllers\AiOptOutController::class, 'store'])->name('store');
    Route::post('/{id}/remove', [\AhgCore\Controllers\AiOptOutController::class, 'destroy'])->whereNumber('id')->name('destroy');
});

<?php

return [

    /*
    | Shared logins whose credentials are published (a demo admin, a course's
    | training account). Their password, email, profile, groups and permissions
    | cannot be changed through the site, by themselves or by administrators
    | (App\Http\Middleware\ProtectSharedAccounts). Comma-separated emails or
    | usernames, e.g. HERATIO_SHARED_ACCOUNTS=learner@example.org
    */
    'shared_accounts' => array_values(array_filter(array_map('trim', explode(',', (string) env('HERATIO_SHARED_ACCOUNTS', ''))))),

    /*
    |--------------------------------------------------------------------------
    | Storage Base Path
    |--------------------------------------------------------------------------
    |
    | Root directory for all Heratio file storage. By default this is local
    | under the application directory (like AtoM's /atom/uploads). For shared
    | or NAS storage, set HERATIO_STORAGE_PATH in .env.
    |
    | Structure:
    |   {storage_path}/
    |   ├── uploads/              ← AtoM-compatible digital object uploads
    |   ├── uploads/condition_photos/
    |   ├── uploads/provenance/
    |   ├── uploads/loans/
    |   ├── uploads/3d/
    |   ├── uploads/watermarks/
    |   └── backups/
    |
    */

    'storage_path' => env('HERATIO_STORAGE_PATH', base_path('uploads')),

    // NAS watchdog (ahg:nas-watchdog, every 5 minutes). Probes storage_path and
    // requires it to be a MOUNTPOINT with a readable archive/ subdirectory, so
    // an install whose storage_path is deliberately LOCAL reports "down" on
    // every tick and notifies the operator about a NAS it does not use.
    // Default true: installs backed by the NAS keep watching it. Set
    // NAS_WATCHDOG_ENABLED=false where storage is intentionally local.
    'nas_watchdog_enabled' => (bool) env('NAS_WATCHDOG_ENABLED', true),

    // The mount the watchdog probes, when it is not storage_path itself. An
    // install can keep storage_path local and reach the NAS another way - the
    // dev instance layers an overlay over the NFS share, and overlayfs cannot
    // put its upperdir on NFS, so storage_path there can never be a mountpoint.
    // Point this at the real NFS mount (e.g. /mnt/nas/heratio) in that case.
    'nas_watchdog_path' => env('NAS_WATCHDOG_PATH'),

    // How long the watchdog will wait for the mount to answer, in seconds, shared
    // across its readable + canary checks. This is a real deadline: the checks run
    // in a child process that is abandoned when it expires, because a stat blocked
    // in the kernel cannot be cut short from inside PHP.
    'nas_watchdog_timeout' => (float) env('NAS_WATCHDOG_TIMEOUT', 5),

    // Above this probe time the NAS is reported 'degraded' rather than 'up'. It is
    // answering, so it is not down; it is slow enough to be worth seeing.
    'nas_watchdog_slow_ms' => (int) env('NAS_WATCHDOG_SLOW_MS', 2000),

    // Consecutive degraded ticks before the state escalates to 'down' and rings the
    // bell. At the scheduled five-minute interval the default is a quarter of an
    // hour of a mount that will not answer. Set 0 to disable escalation.
    'nas_watchdog_degraded_escalate' => (int) env('NAS_WATCHDOG_DEGRADED_ESCALATE', 3),

    // Uploads path - independently configurable for servers where the subdir
    // name differs (e.g. "archive" on the AHG NAS vs "uploads" on a fresh install).
    'uploads_path' => env('HERATIO_UPLOADS_PATH', env('HERATIO_STORAGE_PATH', base_path('uploads'))),

    // Trash for deleted files (heratio#1734). Must be on the same volume as the
    // uploads so a delete is a rename. Keep it outside a folder another system
    // serves; empty = <uploads_path>/.trash.
    'trash_path' => env('HERATIO_TRASH_PATH'),

    // Finding aids made by ahg:finding-aid-generate. Heratio's own, never under the
    // uploads path: that is shared with another system that serves it to the web.
    'finding_aids_path' => env('HERATIO_FINDING_AIDS_PATH', storage_path('app/finding-aids')),
    // Folder holding the install's Ed25519 signing key (inference log, audit
    // chain, C2PA, federation). Must survive rebuilds: Docker points it at the
    // private volume. Changing it on a running install moves nothing; move the
    // two files yourself or a fresh key is made on first use.
    'keys_path' => env('HERATIO_KEYS_PATH', storage_path('keys')),

    // Condition sync (ConAss): photos and final reports. Staff only, so never
    // under the uploads path or any folder a web server serves.
    'condition_sync_path' => env('HERATIO_CONDITION_SYNC_PATH', storage_path('app/condition-sync')),

    // Loan agreements, insurance papers and other loan documents. Staff only,
    // served by the checked /loan/{id}/document/{doc} route, so never under the
    // uploads path or any folder a web server serves.
    'loan_documents_path' => env('HERATIO_LOAN_DOCUMENTS_PATH', storage_path('app/loan-documents')),

    // AI gateway base URL (e.g. https://gateway.example/ai/v1). Empty = AI
    // features that have no URL in AI Services settings report "not
    // configured" instead of calling a host.
    'ai_gateway_url' => env('HERATIO_AI_GATEWAY_URL', ''),

    // Triple store the PageIndex reader asks for RiC content when no fuseki
    // endpoint is set in Settings. Empty = RiC content is left out.
    'pageindex_fuseki_url' => env('HERATIO_PAGEINDEX_FUSEKI_URL', ''),

    // GPU pool seeding: vRAM (GB) per node host, as "host=GB,host=GB".
    'gpu_node_vram_gb' => collect(explode(',', (string) env('HERATIO_GPU_NODE_VRAM', '')))
        ->map(fn ($p) => array_map('trim', explode('=', $p, 2)))
        ->filter(fn ($p) => count($p) === 2 && $p[0] !== '')
        ->mapWithKeys(fn ($p) => [$p[0] => (int) $p[1]])
        ->all(),

    // HTR tools: the only folders their file and folder fields may point at
    // (AhgAiServices HtrPathGuard). Add more with HERATIO_HTR_ROOTS, a comma list.
    // Never a whole mount (/mnt) or the backups: those fields are browser input.
    'htr_roots' => array_values(array_filter(array_merge(
        ['/opt/ahg-ai/htr', base_path('FamilySearch'), base_path('fs-metadata-capture'), storage_path('app')],
        array_map('trim', explode(',', (string) env('HERATIO_HTR_ROOTS', '')))
    ))),

    // More folders below /uploads/ whose files are public, comma separated. Files
    // in folders the upload gate does not know are for staff only.
    'public_upload_folders' => array_values(array_filter(array_map('trim', explode(',', (string) env('HERATIO_PUBLIC_UPLOAD_FOLDERS', ''))))),

    // Outbound EDI files for partners on the MANUAL transport (#1475). Must be
    // writable by the web worker, which cannot write inside the application tree.
    'ill_edi_outbound_path' => env('HERATIO_ILL_EDI_OUTBOUND_PATH', storage_path('app/library-edi/outbound')),

    // Backups path - independently configurable.
    'backups_path' => env('HERATIO_BACKUPS_PATH', env('HERATIO_STORAGE_PATH', base_path('uploads')).'/backups'),

    // HLS segment keys (heratio#1771). Must be OUTSIDE every folder the web
    // server serves: keys are handed out only by the access-checked
    // /media-streaming/hls-key route, never as static files.
    'media_keys_path' => env('HERATIO_MEDIA_KEYS_PATH', storage_path('app/media-keys')),

    // Live streams (heratio#1743): the rolling HLS segments and the full
    // recording of each live event while it runs. Keep it OUTSIDE the uploads
    // path and every folder the web server serves - segments are handed out
    // only by the access-checked /media-streaming/live route. When the event
    // ends the recording becomes the record's digital object (in the uploads
    // path, the normal way) and the event folder is removed.
    'live_path' => env('HERATIO_LIVE_PATH', storage_path('app/live')),

    // OAIS package storage - where SIP/AIP/DIP bundles are assembled and
    // exported to. Sessions can override via ingest_session.output_*_path.
    'packages_path' => env('HERATIO_PACKAGES_PATH', env('HERATIO_STORAGE_PATH', base_path('uploads')).'/packages'),

    // 3D model optimisation (Draco) CLI tools - obj2gltf + gltf-transform.
    // Installed per host (see docs/model-optimisation-setup.md), not in the repo.
    'model_tools_bin' => env('HERATIO_MODEL_TOOLS_BIN', '/opt/ahg-model-tools/node_modules/.bin'),
    // FBX2glTF standalone binary (Autodesk FBX -> glTF). ModelCompressionService uses it to
    // turn .fbx uploads into a web-ready GLB, then the same texture-cap + Draco pipeline as OBJ.
    'fbx2gltf_bin' => env('HERATIO_FBX2GLTF_BIN', '/opt/ahg-model-tools/FBX2glTF'),
    // C2PA native embed binary (#1201) - the c2patool Rust CLI, installed per host
    // (see docs/c2patool-setup.md), not in the repo. When present, C2paService::embed()
    // writes a signed JUMBF manifest into the media; absent, it degrades to a sidecar.
    'c2patool_bin' => env('HERATIO_C2PATOOL_BIN', '/usr/local/bin/c2patool'),

    // Point-cloud converter (#1183) - PotreeConverter binary, installed per host
    // (built from source into /opt; see docs/pointcloud-setup.md), not in the repo.
    // Converts .las/.laz (and .ply) into a Potree octree for the web viewer.
    'pointcloud_bin' => env('HERATIO_POINTCLOUD_BIN', '/opt/PotreeConverter/build/PotreeConverter'),
    // Potree viewer libs (the page-template libs that ship with PotreeConverter).
    'pointcloud_libs' => env('HERATIO_POINTCLOUD_LIBS', '/opt/PotreeConverter/resources/page_template/libs'),
    // Where converted octrees are written (one subdir per cloud). Defaults under storage.
    'pointclouds_path' => env('HERATIO_POINTCLOUDS_PATH', env('HERATIO_STORAGE_PATH', base_path('uploads')).'/pointclouds'),

    // Gaussian-splat captures (#1193) - uploaded .ply/.splat/.ksplat radiance-field scenes,
    // stored here and served to a standalone web viewer (no server-side conversion). Defaults
    // under storage. The viewer loads three.js + GaussianSplats3D from the CDN (same CDN the
    // walkthrough already uses).
    'splats_path' => env('HERATIO_SPLATS_PATH', env('HERATIO_STORAGE_PATH', base_path('uploads')).'/splats'),

    // 3D optimisation: WebP texture re-encode (~10x smaller than PNG). Enabled now
    // that the exhibition walkthrough loads three.js r137 which decodes
    // EXT_texture_webp (#1181). Texture resize cap (px) bounds dimensions first.
    'model_webp' => env('HERATIO_MODEL_WEBP', true),
    'model_texture_cap' => (int) env('HERATIO_MODEL_TEXTURE_CAP', 2048),

    // Ingest wizard - at or above this row count, commit dispatches to the
    // queue worker instead of running synchronously on the web request.
    // Set to 0 to force sync always; set very high to force queue always.
    'ingest' => [
        'queue_threshold' => (int) env('HERATIO_INGEST_QUEUE_THRESHOLD', 500),
        // Folders on the server (comma-separated) that anyone who may import
        // can read files from. Administrators may also use the uploads and
        // storage folders; files that belong to records are never read.
        'source_dirs' => array_filter(array_map('trim', explode(',', (string) env('HERATIO_INGEST_SOURCE_DIRS', '')))),
    ],

    /*
    |--------------------------------------------------------------------------
    | Homepage mode
    |--------------------------------------------------------------------------
    |
    | 'marketing'      - product-pitch page (vision + pillars + sectors +
    |                    standards + CTAs). Used on the vendor's own marketing
    |                    site (heratio.theahg.co.za).
    | 'institutional'  - operational homepage with browse, popular, marketplace,
    |                    featured carousel, etc. Default for every other host
    |                    so new installs work out of the box.
    | null             - autodetect by request host (marketing only when host
    |                    is heratio.theahg.co.za, institutional otherwise).
    |
    */
    'homepage_mode' => env('HERATIO_HOMEPAGE_MODE'),

    /*
    |--------------------------------------------------------------------------
    | Contact form recipient
    |--------------------------------------------------------------------------
    |
    | Address that receives /contact form submissions. Defaults to the mail
    | from-address so a fresh install with sendmail configured already works
    | out of the box - operators only need to set HERATIO_CONTACT_EMAIL when
    | a different inbox should receive prospect enquiries.
    |
    */
    'contact_email' => env('HERATIO_CONTACT_EMAIL', env('MAIL_FROM_ADDRESS')),

    /*
    |--------------------------------------------------------------------------
    | Scanner / capture pipeline (ahg-scan)
    |--------------------------------------------------------------------------
    |
    | Watched folders (and the scan API) stage files here while the ingest
    | pipeline processes them. Successful files are moved to archive_path;
    | failures to quarantine_path.
    */
    'scan' => [
        'staging_path' => env('HERATIO_SCAN_STAGING', env('HERATIO_STORAGE_PATH', base_path('uploads')).'/.scan_staging'),
        'quarantine_path' => env('HERATIO_SCAN_QUARANTINE', env('HERATIO_STORAGE_PATH', base_path('uploads')).'/.scan_quarantine'),
        'archive_path' => env('HERATIO_SCAN_ARCHIVE', env('HERATIO_STORAGE_PATH', base_path('uploads')).'/.scan_archived'),
        'min_quiet_seconds' => (int) env('HERATIO_SCAN_MIN_QUIET', 10),
        'max_attempts' => (int) env('HERATIO_SCAN_MAX_ATTEMPTS', 5),
        // Exponential backoff ladder (minutes per attempt); comma-separated.
        // Default: 15 min → 1 h → 4 h → 24 h → 72 h.
        'retry_backoff_minutes' => env('HERATIO_SCAN_RETRY_BACKOFF', '15,60,240,1440,4320'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Linked-data namespaces (RDF / Fuseki / SPARQL)
    |--------------------------------------------------------------------------
    |
    | Namespace + URN-authority strings used by every Turtle / SPARQL writer
    | (provenance-ai, RiC, OAI ingest, etc.). Heratio is jurisdiction-neutral,
    | so these MUST be operator-tunable per install - never hardcode the AHG
    | tenant strings into Turtle templates. Defaults derive from APP_URL +
    | a tenant tag so a fresh install on its own domain produces clean,
    | self-referencing graph URIs without operator action.
    |
    | LD_TENANT             - Short tenant token used in urn:{tenant}:* graph
    |                         URIs. Defaults to 'ahg' for backward compat with
    |                         existing data; a new tenant should override.
    | LD_PROVENANCE_NS      - Full URI (with trailing # or /) of the
    |                         provenance-ai vocabulary. Defaults to
    |                         {APP_URL}/ns/provenance-ai# so it self-resolves.
    | LD_RIC_NS             - Same idea for the RiC application profile.
    |
    */
    'ld' => [
        'tenant' => env('LD_TENANT', 'ahg'),
        'provenance_ns' => env('LD_PROVENANCE_NS', rtrim(env('APP_URL', 'http://localhost'), '/').'/ns/provenance-ai#'),
        'ric_ns' => env('LD_RIC_NS', rtrim(env('APP_URL', 'http://localhost'), '/').'/ns/ric-profile#'),
    ],

    /*
    |--------------------------------------------------------------------------
    | RiC / Fuseki triplestore
    |--------------------------------------------------------------------------
    |
    | FUSEKI_ENDPOINT       - Base URL of this site's own Fuseki dataset,
    |                         used only when the RiC settings set none.
    |                         Reads and writes both use it. No default:
    |                         with nothing set, RiC sends no triple store
    |                         requests.
    | RIC_SPARQL_VIA_PYTHON - SparqlQueryService routing. Direct HTTP to the
    |                         Fuseki SPARQL endpoint is the default. Leave
    |                         false: the shipped ric_semantic_search.py is a
    |                         Flask server, not a CLI query tool (heratio#138).
    | RIC_TEXT_INDEX        - true makes SparqlQueryService::search use the
    |                         jena-text Lucene index (text:query). Only for a
    |                         dataset that has one, such as /ric; the default
    |                         CONTAINS match suits /openric-model (heratio#1516).
    |
    */
    'fuseki_endpoint' => env('FUSEKI_ENDPOINT'), // no default address; read via AhgRic\Support\FusekiEndpoint::storeBase()

    // heratio#1540: IIIF image server (Cantaloupe) base for server-side
    // info.json reads; the IIIF Server URL setting overrides it.
    'iiif_image_server_url' => env('IIIF_IMAGE_SERVER_URL', 'http://127.0.0.1:8182'),
    'ric_sparql_via_python' => env('RIC_SPARQL_VIA_PYTHON', false),
    'ric_text_index' => env('RIC_TEXT_INDEX', false),
    // Base URI of RiC-O entities in the triple store, used by the discovery
    // page index (e.g. https://example.org/ric/). Empty = RiC-O indexing off.
    'rico_base_url' => env('HERATIO_RICO_BASE_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | AHG Central (heratio#127)
    |--------------------------------------------------------------------------
    |
    | Cloud registry / heartbeat / fleet-monitoring service. The client
    | (AhgCore\Services\AhgCentralService) reads the per-install ahg_central_*
    | rows from ahg_settings; these two values are the deploy-time defaults the
    | install process (bin/install / docker/init.sh) seeds into .env so a fresh
    | install auto-commissions without an operator touching the settings form.
    |
    | AHG_CENTRAL_API_URL - the Central API base. Public; safe to default.
    | AHG_CENTRAL_API_KEY - the shared fleet enrolment key. NEVER committed -
    |                       it is supplied per deploy via the environment and
    |                       lands in .env only. Empty here by design: an
    |                       install with no key stays quiet (does not phone
    |                       home); one carrying the fleet key auto-enrols.
    |
    */
    'central' => [
        'api_url' => env('AHG_CENTRAL_API_URL', 'https://central.theahg.co.za/api/v1'),
        'api_key' => env('AHG_CENTRAL_API_KEY', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Knowledge Management (KM) RAG grounding - km.theahg.co.za (heratio#1185)
    |--------------------------------------------------------------------------
    |
    | The exhibition room docent can OPTIONALLY enrich its answers with a short,
    | source-grounded snippet from the KM RAG service (the sanctioned cross-agent
    | HTTP query surface), folded in as a clearly-labelled SECONDARY source. The
    | placed-object catalogue always stays the authoritative grounding.
    |
    | KM_BASE_URL    - public KM base (no trailing slash). The docent POSTs to
    |                  {base}/api/ask with a short timeout and degrades to
    |                  catalogue-only on any failure.
    | KM_WEB_API_KEY - bearer token for /api/ask (the public web key). Empty by
    |                  default: with no key the docent simply skips KM and runs
    |                  catalogue-only, so a fresh install needs no extra wiring.
    |
    | exhibition_docent_km - master on/off switch for KM grounding in the docent.
    |                  Default true; set EXHIBITION_DOCENT_KM=false to disable.
    |
    */
    'km' => [
        'base_url' => env('KM_BASE_URL', 'https://km.theahg.co.za'),
        'web_api_key' => env('KM_WEB_API_KEY', ''),
        'timeout_seconds' => (int) env('KM_TIMEOUT_SECONDS', 6),
    ],
    'exhibition_docent_km' => env('EXHIBITION_DOCENT_KM', true),

    // heratio#1217 building-scale: a walkthrough whose building exceeds either threshold
    // streams its rooms' object content (build-on-approach) instead of building it all at
    // load, so big buildings stay performant. Small buildings build everything up-front,
    // unchanged. Lower these (e.g. HERATIO_LAZY_ROOM_THRESHOLD=3) to exercise the lazy path.
    'exhibition_lazy_room_threshold' => (int) env('HERATIO_LAZY_ROOM_THRESHOLD', 12),
    'exhibition_lazy_object_threshold' => (int) env('HERATIO_LAZY_OBJECT_THRESHOLD', 120),

    // The browse CSV export (up to 5,000 rows) and print view (up to 500 rows) are the most
    // expensive public pages, and crawlers hit them by the hundred thousand. Off by default:
    // visitors must sign in. HERATIO_GUEST_EXPORTS=true lets guests use them again (still
    // rate-limited by glamHeavy).
    'guest_exports' => (bool) env('HERATIO_GUEST_EXPORTS', false),

    // Edge bot check for faceted browse, print and CSV export (deploy/nginx/heratio-bot-check/).
    // nginx challenges a visitor without a valid cookie; /_hb/verify checks the proof of work and
    // sets the cookie. Off (404) until a secret is set; it must match $hb_secret in nginx.
    'bot_check' => [
        'secret' => env('HERATIO_BOT_CHECK_SECRET', ''),
        'bits' => (int) env('HERATIO_BOT_CHECK_BITS', 16),          // must match the challenge page
        'ttl' => (int) env('HERATIO_BOT_CHECK_TTL', 86400),          // seconds a solved check lasts
        'ip_header' => env('HERATIO_BOT_CHECK_IP_HEADER', ''),       // e.g. X-Real-IP behind a front proxy
    ],

    // Timezone times are shown to people in (ahg_display_timezone()). Empty =
    // the host's timezone, then app.timezone. The app clock stays as it is.
    'display_timezone' => env('HERATIO_DISPLAY_TIMEZONE'),
];

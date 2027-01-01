# Feature freeze ledger

The feature freeze began on 23 November 2026. Only defect, security, hardening and conformance work may be released, unless Dr Johan Pieterse agrees to an exception. Only Dr Pieterse can lift the freeze.

This list covers every release from 1.167.0 to 1.182.54: 259 releases, of which 212 are repairs, 19 are features and 28 are other work (documentation, translations and housekeeping). "Repair" includes security, hardening and audit work.

The kind follows the label of each release. Releases labelled as a repair were not read again to see whether they also contain something new.

From 1.179.0 on, every feature release message names who agreed the exception and on what date, in the form "freeze exception approved by Dr Johan Pieterse, <date>". A feature release without that wording should not be made.

## Features and their exceptions

"Yes" means the exception was agreed before the release. "Confirmed afterwards" means that no agreement was recorded at the time, and that Dr Pieterse confirmed the release later: on 21 December 2026 for seven releases, and on 28 December 2026 for 1.182.21. Those confirmations cover those releases only. Any further feature release needs its own agreement.

| Version | Date | What | Exception agreed |
| --- | --- | --- | --- |
| 1.167.0 | 2026-11-23 | library suite, source migration, versioned DOI releases, collection linking, help (heratio#1474 #1475 #1476 #1495 #1586 #1524 #1448 #1518 #1502) | Confirmed afterwards - Dr Johan Pieterse, 21 December |
| 1.167.48 | 2026-12-01 | disposal manifests for an approving authority | Yes - Dr Johan Pieterse, 1 December |
| 1.168.0 | 2026-12-02 | lay flat objects in exhibition rooms, with tilt | Yes - Dr Johan Pieterse, 2 December |
| 1.169.0 | 2026-12-02 | open a scrapbook or album in the 3D walkthrough and turn its pages | Confirmed afterwards - Dr Johan Pieterse, 21 December |
| 1.170.0 | 2026-12-04 | ConAss condition sync interface (version 1) for staff; fix: /api/v2/conditions works on condition checks and follows record permissions | Yes - Dr Johan Pieterse, 4 December |
| 1.170.4 | 2026-12-04 | ConAss condition work: the Condition assessment link on record pages shows how many assessments the viewer may see | Yes - part of the same exception as 1.170.0 |
| 1.170.5 | 2026-12-04 | ConAss condition work: an assessment page links back to its record; Condition sync sits under Condition Dashboard on the dashboard; fix: Open in ... | Yes - part of the same exception as 1.170.0 |
| 1.171.0 | 2026-12-05 | audit round 2 - privacy complaints save, research share links and journal export, self-registration approval queue, AI condition training consent and ... | Confirmed afterwards - Dr Johan Pieterse, 21 December |
| 1.173.0 | 2026-12-17 | No AI processing flag on records, collections and repositories (heratio#1803); estimated energy per AI call on the cost dashboard and AI usage report ... | Confirmed afterwards - Dr Johan Pieterse, 21 December |
| 1.174.0 | 2026-12-17 | RiC Explorer shows the record at the centre with entity shapes, readable links, zoom and fit, and dashed links to records sharing its creator, place, ... | Confirmed afterwards - Dr Johan Pieterse, 21 December |
| 1.175.0 | 2026-12-17 | RiC Explorer node menu with Details, Open page and Expand, which adds a node's own links to the graph on screen (heratio#1806) | Confirmed afterwards - Dr Johan Pieterse, 21 December |
| 1.176.0 | 2026-12-21 | collections procedures carry out the work - object moves, object entry with a printable receipt, object exit and dispatch, and inventory checks are ... | Yes - Dr Johan Pieterse, 21 December |
| 1.177.0 | 2026-12-21 | training accounts limited to one repository can carry out the collections procedures on their own objects; Collections Procedure links on a record ... | Yes - Dr Johan Pieterse, 21 December |
| 1.178.0 | 2026-12-21 | storage locations can be imported from and exported to a CSV file, with a sample file to download; saving many locations is faster; locations whose ... | Confirmed afterwards - Dr Johan Pieterse, 21 December |
| 1.179.0 | 2026-12-21 | the graph in the RiC Explorer moves, with light travelling along its relations, a button to pause it, and no movement for people who ask their device for less | Yes - Dr Johan Pieterse, 21 December |
| 1.180.0 | 2026-12-21 | the RiC graph on record pages has the same shapes, legend, relation names and movement as the RiC Explorer, with an icon for each entity type and an octagon for the holder | Yes - Dr Johan Pieterse, 21 December |
| 1.181.0 | 2026-12-22 | exhibition builder: an object can be set On top, so in the walkthrough it stands on the furniture under it (heratio#1793) | Yes - Dr Johan Pieterse, 22 December |
| 1.182.0 | 2026-12-22 | exhibition builder: an item can be put on top of another item, moved on it and taken off again; also fixes to 3D thumbnails and a RiC function page (heratio#1793) | Yes - Dr Johan Pieterse, 22 December |
| 1.182.21 | 2026-12-24 | mixed: shelf scan (heratio#1783) by freeze exception, released together with accessibility fixes, the exhibition upload path and wall view, and two defects (heratio#1788 heratio#1793 heratio#1836 heratio#1837) | Confirmed afterwards - Dr Johan Pieterse, 28 December (the release message named no approver or date) |

## All releases

| Version | Date | Kind | What |
| --- | --- | --- | --- |
| 1.167.0 | 2026-11-23 | Feature | library suite, source migration, versioned DOI releases, collection linking, help (heratio#1474 #1475 #1476 #1495 #1586 #1524 #1448 #1518 #1502) |
| 1.167.1 | 2026-11-23 | Other | session handover note for the Smuts House articles and Windhoek decks |
| 1.167.2 | 2026-11-23 | Repair | Heratio images use their own server, and the release, demo reset and nginx files match what runs live |
| 1.167.3 | 2026-11-23 | Other | translation updates from the daily run |
| 1.167.4 | 2026-11-23 | Repair | library circulation and fines, portable export packaging, and source migration corrections (heratio#1475 #1495) |
| 1.167.5 | 2026-11-23 | Repair | the sasaarchive nginx file in git keeps the rule that blocks public access to backups |
| 1.167.6 | 2026-11-25 | Repair | cron runner no longer holds back frequent jobs, DOI report and RiC occupations pages load, nightly NER evidence scoring, README and naming update, ... |
| 1.167.7 | 2026-11-25 | Repair | redaction page keeps the site layout for 3D and file-less records, release can commit staged files only, sasaarchive nginx copy matches live, CI test ... |
| 1.167.8 | 2026-11-25 | Repair | Docker builds leave out host settings and nested .env files |
| 1.167.9 | 2026-11-25 | Repair | translation lint passes again, missing English keys added and one label translated |
| 1.167.10 | 2026-11-25 | Repair | browse table thumbnails are no longer unnamed links for screen readers, accessibility check passes again |
| 1.167.11 | 2026-11-25 | Repair | audit trail creates only missing triggers and backs off for an hour when the database refuses, so a non-SUPER database user can no longer hang every ... |
| 1.167.12 | 2026-11-26 | Repair | RiC record-set export lists every child record correctly and applies the same visibility and restriction rules as a single record |
| 1.167.13 | 2026-11-26 | Repair | document reader skips pages not headed as an invoice, order or delivery note, matches invoices only to orders with a total, and drops date ranges |
| 1.167.14 | 2026-11-27 | Repair | API privacy and audit lists for administrators only, internal count routes for staff, SPARQL endpoints refuse federated and update queries |
| 1.167.15 | 2026-11-27 | Repair | Docker stack serves theme assets under /vendor/ and uploaded images under /uploads/ |
| 1.167.16 | 2026-11-27 | Repair | settings forms save a blank field instead of failing, and the Docker stack lets the web server write the generated theme CSS |
| 1.167.17 | 2026-11-27 | Repair | Docker stack behind an HTTPS proxy builds https links, so search boxes and forms submit securely |
| 1.167.18 | 2026-11-27 | Repair | authority browse Maintained-by facet lists repositories and filters on them; Afrikaans Save buttons read Stoor |
| 1.167.19 | 2026-11-27 | Repair | heritage landing hero text can be set per language, with the main text as fallback |
| 1.167.20 | 2026-11-27 | Repair | Afrikaans spelling Verbreed die soek met sinonieme |
| 1.167.21 | 2026-11-27 | Repair | heritage landing hero text per language; Semantic search opens its popup from any page, with the synonyms switch moved into it; Afrikaans fixes ... |
| 1.167.22 | 2026-11-27 | Repair | vector index retries long records on a shorter text instead of failing; a GLAM browse search ranks by relevance unless another sort is chosen |
| 1.167.23 | 2026-11-27 | Repair | authority record list shows each record's thumbnail |
| 1.167.24 | 2026-11-27 | Other | authority record list links each record's thumbnail file |
| 1.167.25 | 2026-11-27 | Repair | one switch turns the marketplace off everywhere and only staff may sell unless public seller registration is open; facets stay when all browse ... |
| 1.167.26 | 2026-11-27 | Repair | Afrikaans for Curated Collections |
| 1.167.27 | 2026-11-27 | Repair | CSV-imported subject and place terms get a slug so they list and have pages; Docker image ships the help articles; the vendor documentation link ... |
| 1.167.28 | 2026-11-27 | Repair | My Workspace and other research pages lead a signed-in non-researcher to the researcher registration form instead of the front page |
| 1.167.29 | 2026-11-27 | Repair | My Workspace leads a signed-in non-researcher to researcher registration; 53 Afrikaans corrections (My, ondersoek, gestoor, Gestoorde Soekopdragte, ... |
| 1.167.30 | 2026-11-27 | Repair | My Workspace leads a signed-in non-researcher to researcher registration; Afrikaans: research menu, registration form and admin labels translated, ... |
| 1.167.31 | 2026-11-27 | Repair | researcher registration - My Workspace leads a signed-in non-researcher to the form, ID is optional; Afrikaans corrections (navorsing, Stoor,  ... |
| 1.167.32 | 2026-11-27 | Repair | researcher registration and approval (My Workspace leads to the form, ID optional, researcher and access request approve together, banner opens the ... |
| 1.167.33 | 2026-11-27 | Repair | researcher registration and approval (My Workspace leads to the form, ID optional, researcher and access request approve together, banner opens the ... |
| 1.167.34 | 2026-11-27 | Repair | help hides staff articles from visitors, help import reads subfolders (research modes guide 404), research report templates seeded on fresh installs, ... |
| 1.167.35 | 2026-11-27 | Repair | standard researcher types seeded on fresh installs, Afrikaans dropdown labels, status and quota codes translated, researcher count singular, ... |
| 1.167.36 | 2026-11-27 | Repair | scheduled fixity run found no file on any install (folder without file name; pass counted as failure), Docker image runs the scheduler, demo login ... |
| 1.167.37 | 2026-11-28 | Repair | share-project copy button broke on translated labels (and failed translation lint); link check waits longer for slow sites |
| 1.167.38 | 2026-11-28 | Repair | RiC linked-data API applies the shared access rules to records, lists and exports |
| 1.167.39 | 2026-11-28 | Repair | scheduled fixity run records each check in the integrity ledger, so runs cover the whole collection and the integrity dashboard shows them |
| 1.167.40 | 2026-11-28 | Repair | unread-errors bar can be limited to named logins (error_banner_users) |
| 1.167.41 | 2026-11-30 | Other | tracked nginx configs match the live hosts (old /sparql and name-lookup paths refused) |
| 1.167.42 | 2026-11-30 | Other | RiC tool scripts and docs read the triplestore login from the environment |
| 1.167.43 | 2026-11-30 | Repair | Test Connection on the Fuseki settings page checks the address and login |
| 1.167.44 | 2026-11-30 | Repair | RiC API graph, relations, hierarchy, entity, thumbnail, autocomplete and OAI sets apply the shared access rules |
| 1.167.45 | 2026-11-30 | Repair | container start never drops the search index or walks storage; NAS check uses the uploads folder |
| 1.167.46 | 2026-12-01 | Other | records disposal guide with diagram |
| 1.167.47 | 2026-12-01 | Repair | destruction removes file text, file entries and search text; disposed notice |
| 1.167.48 | 2026-12-01 | Feature | disposal manifests for an approving authority |
| 1.167.49 | 2026-12-01 | Repair | prune expired cache files, save no counts for crawlers, third person for transfers |
| 1.167.50 | 2026-12-02 | Repair | tests keep their memory limit; donor test no longer random |
| 1.167.51 | 2026-12-02 | Repair | file check and exhibition record visibility; staff-only exhibition pages; large walkthrough loads; visit columns |
| 1.167.52 | 2026-12-02 | Other | list your own upload folders; Docker sets them in .env.docker |
| 1.167.53 | 2026-12-02 | Repair | library install file had a leftover merge marker |
| 1.167.54 | 2026-12-02 | Repair | accessibility names, contrast, focus and reflow (heratio#1788) |
| 1.168.0 | 2026-12-02 | Feature | lay flat objects in exhibition rooms, with tilt |
| 1.168.1 | 2026-12-02 | Repair | home page sends visitors to the heritage landing page, as the help describes; Docker passes the home page and upload folder settings |
| 1.168.2 | 2026-12-02 | Repair | phone and tablet visitors can walk in the 3D walkthrough with an arrow pad |
| 1.169.0 | 2026-12-02 | Feature | open a scrapbook or album in the 3D walkthrough and turn its pages |
| 1.169.1 | 2026-12-02 | Repair | book reader pages load the original photograph, so the small print can be read |
| 1.169.2 | 2026-12-02 | Repair | rate-limit the browse print view and CSV export, per visitor and site-wide, against spread-out crawlers |
| 1.169.3 | 2026-12-02 | Repair | a --staged release checks only the staged files against the locked paths, so another session's work does not block it |
| 1.169.4 | 2026-12-02 | Repair | Search within a description finds the word typed, instead of listing every record below it |
| 1.169.5 | 2026-12-02 | Repair | a doorway shared by two rooms shows one door in the walkthrough, and the next-room signs sit flat above the doorway instead of showing through walls |
| 1.169.6 | 2026-12-02 | Repair | walkthrough next-room signs stand clear of wall panels; the VR button sits bottom right and says VR is not enabled when no headset is found |
| 1.169.7 | 2026-12-02 | Repair | the walkthrough VR button can use a connected headset; Heratio no longer blocks VR on its own pages |
| 1.169.8 | 2026-12-03 | Repair | browse CSV export and print need  sign-in by default; an edge browser check (proof of work, signed cookie) keeps rotating-IP crawlers off faceted ... |
| 1.169.9 | 2026-12-03 | Repair | the record page strip of child images follows the hierarchy order, not the order records were created |
| 1.169.10 | 2026-12-03 | Repair | walkthrough doors open into the larger room and a single door hinges on the corner side, so an open door no longer hides the next-room sign or blocks ... |
| 1.169.11 | 2026-12-03 | Repair | the walkthrough docent panel's intro line is readable on the dark panel, and long suggested questions wrap inside the panel instead of running off ... |
| 1.169.12 | 2026-12-03 | Repair | scheduled finding aids are written to Heratio's own private folder instead of the shared uploads folder |
| 1.169.13 | 2026-12-03 | Repair | the walkthrough docent's walk-me-to suggestion wraps inside the panel, and the object name in it is shown as text |
| 1.169.14 | 2026-12-03 | Repair | PDF read-aloud, transcripts and heritage suggestions answer only for records the visitor may open; browse sort direction limited to asc/desc; chatbot ... |
| 1.169.15 | 2026-12-04 | Repair | chatbot and exhibition docent use only records the user may open, the library availability check hides draft items, and the docent keeps its ... |
| 1.169.16 | 2026-12-04 | Repair | condition photos are served only to signed-in users who may read the record |
| 1.169.17 | 2026-12-04 | Repair | condition photos are served only to signed-in users who may read the record; the exhibition docent takes knowledge-base background only from ... |
| 1.169.18 | 2026-12-04 | Repair | token-exempt routes refuse cross-site writes; AI tools and the privacy scan follow record read permissions; HTR settings cannot add lines to .env; ... |
| 1.170.0 | 2026-12-04 | Feature | ConAss condition sync interface (version 1) for staff; fix: /api/v2/conditions works on condition checks and follows record permissions |
| 1.170.1 | 2026-12-04 | Repair | Docker keeps ConAss condition-sync files and finding aids on a private volume across rebuilds |
| 1.170.2 | 2026-12-04 | Repair | Docker keeps ConAss files and finding aids on a private volume; hardening: heratio.org bot check on faceted browse, search, print and export |
| 1.170.3 | 2026-12-04 | Repair | API keys and the condition sync screen reachable from the menus (user menu, admin menu, dashboard, condition admin); API guide describes the key ... |
| 1.170.4 | 2026-12-04 | Feature | ConAss condition work: the Condition assessment link on record pages shows how many assessments the viewer may see |
| 1.170.5 | 2026-12-04 | Feature | ConAss condition work: an assessment page links back to its record; Condition sync sits under Condition Dashboard on the dashboard; fix: Open in ... |
| 1.170.6 | 2026-12-04 | Repair | ConAss photos show on the condition photos, annotate and check pages through the private route; they cannot be deleted or re-marked there |
| 1.170.7 | 2026-12-04 | Repair | updates refresh the Help Center - a git pull that changes docs/help and every Docker start on a new version re-read the help articles |
| 1.170.8 | 2026-12-04 | Repair | HTR tools read and serve files only inside the HTR folders (configurable with HERATIO_HTR_ROOTS); verify-download, captions and splat files answer ... |
| 1.170.9 | 2026-12-05 | Repair | audit fixes - staff-only pages and self-registration off by default, open redirects, FTP and upload checks, throttles; broken pages and dead links; ... |
| 1.171.0 | 2026-12-05 | Feature | audit round 2 - privacy complaints save, research share links and journal export, self-registration approval queue, AI condition training consent and ... |
| 1.171.1 | 2026-12-05 | Repair | retention and disposal live in one place - extended-rights schedules, assignments and disposal actions are copied into records management (old tables ... |
| 1.172.0 | 2026-12-07 | Repair | audit follow-up: records class retention fields, AI consent contribution counts, last vocabularies on the Dropdown Manager with seed loading, one ... |
| 1.172.1 | 2026-12-07 | Repair | hardening from source review - API scopes, tenancy, declared records, publication and sync checks, webhooks after commit, transactional deletes, ... |
| 1.172.2 | 2026-12-07 | Repair | never overwrite an existing signing key that the current account cannot read; keys written group-readable |
| 1.172.3 | 2026-12-07 | Repair | signed audit for declarations, AI review decisions and DPIA sign-off; transactional web delete; webhook owners; permission caches cleared on group ... |
| 1.172.4 | 2026-12-07 | Repair | one lock for every record and term tree change; permission caches cleared on group permission changes; SharePoint download redirects checked; user ... |
| 1.172.5 | 2026-12-07 | Repair | tenant filtering in SQL; cached state reset per queue job; admin undeclare with reason and signed audit; /storage rule in all nginx copies; published ... |
| 1.172.6 | 2026-12-07 | Repair | dependency lock updated to the patched versions (Laravel 12.75, Guzzle, Dompdf, PhpSpreadsheet, CommonMark, WebAuthn, Symfony) so Docker and fresh ... |
| 1.172.7 | 2026-12-07 | Repair | signing key folder is a setting (Docker keeps it on the private volume); finding aids follow their folder setting; help: standards conformance matrix |
| 1.172.8 | 2026-12-07 | Repair | standards conformance - RiC addresses default to the install's own host, generated RiC-O checked with SHACL, extent as an Extent node, creator links ... |
| 1.172.9 | 2026-12-07 | Repair | a deny on a record now beats a general grant on web and API; one shared record service for API, batch, sync and web with webhooks after commit; web ... |
| 1.172.10 | 2026-12-07 | Repair | museum and gallery object templates work as in the original (14 templates, fields shown, hidden and checked per template, completeness, Save anyway); ... |
| 1.172.11 | 2026-12-07 | Repair | gallery valuations tied to artworks with edit and delete, staff only; gallery loans use the loan module and record return closes the loan; gallery ... |
| 1.172.12 | 2026-12-07 | Repair | report builder saves and runs reports with access rules and exports CSV, Excel and PDF, report CSVs complete and aligned; extended rights editor ... |
| 1.172.13 | 2026-12-07 | Repair | exhibition dashboard shows only open exhibitions and counts only existing artworks; deleting an artwork removes its valuations and withdraws its ... |
| 1.172.14 | 2026-12-08 | Repair | gallery artwork page shows its image in the shared viewer above the record (the image address was doubled) and the attached files panel full width; ... |
| 1.172.15 | 2026-12-08 | Repair | Deep Zoom full page covers the whole screen instead of showing the site footer over the image |
| 1.172.16 | 2026-12-08 | Repair | gallery browse and gallery artists list their records (the list pager ignored rows returned as results) and browse thumbnails load (the image address ... |
| 1.172.17 | 2026-12-08 | Repair | gallery artists lists the creators of artworks (linked authority records and names on artworks) as well as artist profiles; gallery browse shows the ... |
| 1.172.18 | 2026-12-08 | Repair | every link on gallery, museum, library, DAM and archival record pages works (rights, RiC JSON-LD, collections procedure pages, move, storage link, ... |
| 1.172.19 | 2026-12-08 | Repair | RiC explorer, graph and JSON-LD data endpoints build only from Heratio records the visitor may see; dashboard and stats need an administrator |
| 1.172.20 | 2026-12-08 | Repair | gallery artwork page has a Publication status button; the Rights links sit under Provenance instead of the sidebar |
| 1.172.21 | 2026-12-08 | Repair | gallery artwork page has Rename, Link physical storage and Import digital objects buttons, as on museum records |
| 1.172.22 | 2026-12-08 | Repair | an artwork can be published from its publication status page, which offers a level of description when the record has none and shows Draft for a ... |
| 1.172.23 | 2026-12-08 | Repair | label Download PNG saves the label as shown on screen (it saved an empty file); gallery artwork sidebar no longer repeats the Provenance card, and ... |
| 1.172.24 | 2026-12-08 | Repair | gallery artwork action bar reads Edit, Delete, Rename, Add new, with publication status, storage link, label, import and condition reports under More |
| 1.172.25 | 2026-12-08 | Repair | 3D walkthrough shows Loading virtual room until the room is ready; narration, tour audio and the voice assistant never speak at the same time; ... |
| 1.172.26 | 2026-12-08 | Repair | exhibition objects page Filter by section shows only that section's objects (the buttons changed colour only) |
| 1.172.27 | 2026-12-08 | Repair | AHG Plugins menu links to Custom Fields, My artwork requests and New artwork request; artwork page has Request this artwork (under More for editors, ... |
| 1.172.28 | 2026-12-08 | Repair | Approve and Decline (and other toggle buttons) show which option is chosen: the chosen one is filled, the other outlined |
| 1.172.29 | 2026-12-08 | Repair | a finding aid always includes the record's own image (it needed the Full details setting); Full details adds the images of the records below |
| 1.172.30 | 2026-12-08 | Repair | hierarchy tree titles wrap for every viewer instead of being cut to ... in the narrow sidebar |
| 1.172.31 | 2026-12-14 | Repair | workflow, audit and statistics pages show real data; Duplicate, virus scan and hardening fixes |
| 1.172.32 | 2026-12-14 | Repair | nginx copies of heratio.org and the SASA archive match the live server again (CH-001185) |
| 1.172.33 | 2026-12-14 | Repair | Save on the digital object, vendor, classification rule and clearance pages no longer deletes or revokes |
| 1.172.34 | 2026-12-14 | Repair | forms, reports and record pages save, show and export what they should; permission checks follow the record; camera and dictation work again |
| 1.172.35 | 2026-12-15 | Repair | new sites install without a database error and start with rights statements, licences, TK labels, researcher types and every starter list; two TK ... |
| 1.172.36 | 2026-12-15 | Repair | EAD XML import accepts year-only and year-month dates instead of failing the record |
| 1.172.37 | 2026-12-15 | Repair | deploy check restarts the background queue workers so imports and other jobs run the new code |
| 1.172.38 | 2026-12-15 | Repair | favorites and cart id conversion no longer fails on sites with old zero dates in their favorites |
| 1.172.39 | 2026-12-15 | Repair | admin pages that existed but could not be reached are linked from menus and dashboards; integrity run detail, integrity schedule save, interlibrary ... |
| 1.172.40 | 2026-12-15 | Repair | heritage search finds and ranks its results with the search index instead of a database text match that timed out on large catalogues; install smoke ... |
| 1.172.41 | 2026-12-15 | Repair | heritage landing page keeps showing its statistics while they refresh, so no visitor waits for the count on large catalogues |
| 1.172.42 | 2026-12-16 | Repair | test suite installs ImageMagick so condition photo tests can save photos; heritage redirect test sets its own site address |
| 1.172.43 | 2026-12-16 | Repair | HTR settings test works without a .env file; artist page test looks only for the artist's own edit link |
| 1.172.44 | 2026-12-16 | Repair | release script and its GitHub release notes say Heratio |
| 1.172.45 | 2026-12-16 | Repair | complexity baseline recorded at current sizes after the December defect fixes; files that shrank are held to their smaller size |
| 1.172.46 | 2026-12-16 | Repair | Laravel 13 (framework 13.46, Tinker 3, Guzzle 7 held); request forgery exclusions use the new middleware name; upgrade notes |
| 1.172.47 | 2026-12-16 | Repair | Laravel 13 dependency files (framework 13.46, Tinker 3, Guzzle 7 held), completing 1.172.46 |
| 1.172.48 | 2026-12-16 | Repair | condition photos are still saved when ImageMagick is missing, unless photo metadata must be removed |
| 1.172.49 | 2026-12-16 | Repair | secret scan ignores an accession address in a QA checklist that it mistook for an API key |
| 1.172.50 | 2026-12-16 | Repair | RiC data is written only to a triple store address set for the site, never to a default one; report option shows where writes go |
| 1.172.51 | 2026-12-16 | Repair | DOI metadata is built from the site's own records, not from a separate migration database |
| 1.172.52 | 2026-12-16 | Repair | RiC reads and writes use one triple store address set for the site, with no default; nothing is sent when none is set |
| 1.172.53 | 2026-12-16 | Repair | RiC integrity check counts only published authority records; RiC place, activity, rule and instantiation identifiers open their entity page |
| 1.172.54 | 2026-12-16 | Repair | Symfony 7.4.27 for the security advisories of 16 December 2026, and Pint 1.33 (development tool) |
| 1.172.55 | 2026-12-16 | Repair | repository form saves every parallel and other name, and its Type, Thematic area and Geographic subregion terms (heratio#1801) |
| 1.172.56 | 2026-12-16 | Repair | the Fuseki Admin button is hidden when the triple store is on the server itself; repository form names and terms move to their own service so the ... |
| 1.172.57 | 2026-12-16 | Repair | E2E tests wait for the browser check to reload the page; the E2E Laravel job installs ImageMagick for watermark and photo tests |
| 1.172.58 | 2026-12-16 | Repair | E2E accessibility and browse-search tests wait for the browser check; CRUD tests are skipped with a warning when no disposable test site is set |
| 1.172.59 | 2026-12-17 | Repair | RiC graph identifiers use the site's RiC base and open through the resolver, terms included; help: Heratio and the AI4LAM responsible AI principles |
| 1.172.60 | 2026-12-17 | Repair | RiC date, finding aid and record part identifiers open through the resolver; the triple-store sync and lookup use the same identifiers as the API; CI ... |
| 1.172.61 | 2026-12-17 | Repair | CI pulls MySQL and OpenSearch from Google's Docker Hub mirror; the Amazon public mirror hit its anonymous data limit |
| 1.172.62 | 2026-12-17 | Repair | the CI CRUD job shows the database and search logs when the stack fails to start; help: AI4LAM gap 3 linked to heratio#1805 |
| 1.172.63 | 2026-12-17 | Repair | the CI CRUD stack no longer inherits the workflow's root database user, which MySQL refused |
| 1.172.64 | 2026-12-17 | Repair | CRUD E2E tests check the record form's required title and the browser's own validation instead of loose selectors |
| 1.172.65 | 2026-12-17 | Repair | CRUD E2E tests sign in through the login form and as the throwaway stack's own admin |
| 1.172.66 | 2026-12-17 | Repair | CRUD E2E create test fills the real record form and checks the saved record page |
| 1.173.0 | 2026-12-17 | Feature | No AI processing flag on records, collections and repositories (heratio#1803); estimated energy per AI call on the cost dashboard and AI usage report ... |
| 1.173.1 | 2026-12-17 | Repair | CRUD E2E create test checks the saved record's page heading |
| 1.173.2 | 2026-12-17 | Repair | the No AI processing check no longer fails on records without tree positions |
| 1.173.3 | 2026-12-17 | Repair | RiC Explorer Node Details panel shows the clicked node, and the legend lists every entity type in the graph (heratio#1806) |
| 1.173.4 | 2026-12-17 | Repair | CRUD E2E tests sign in once and fail, not skip, when the CI stack's admin cannot sign in |
| 1.174.0 | 2026-12-17 | Feature | RiC Explorer shows the record at the centre with entity shapes, readable links, zoom and fit, and dashed links to records sharing its creator, place, ... |
| 1.175.0 | 2026-12-17 | Feature | RiC Explorer node menu with Details, Open page and Expand, which adds a node's own links to the graph on screen (heratio#1806) |
| 1.175.1 | 2026-12-17 | Repair | RiC Explorer 3D view draws solid shapes in the legend colours at an angle with dashed context links, and the explorer script is no longer served ... |
| 1.175.2 | 2026-12-18 | Repair | Heratio's own scripts and stylesheets carry a file version, so browsers load the new copy after a release instead of a cached one for up to 7 days |
| 1.175.3 | 2026-12-18 | Repair | the CSV and XML import screens import every column and element of the standard files - descriptions with creators, dates, repository, access points, ... |
| 1.175.4 | 2026-12-18 | Repair | maintenance notes on authority and repository records show again - they were looked up under the language note type, so notes brought in from other ... |
| 1.175.5 | 2026-12-18 | Repair | DACS and RAD forms list publication and archivist notes under their own types; imports attach digital objects named in the file and reindex only the ... |
| 1.175.6 | 2026-12-18 | Repair | splat 3D models open in the working splat viewer instead of failing on a missing library; .ksplat files open there too and mesh .ply files go to the ... |
| 1.175.7 | 2026-12-18 | Other | remove the unused 3D model card and splat templates; record pages already embed the working splat viewer |
| 1.175.8 | 2026-12-18 | Repair | authority Rename opens the rename page; custom fields can be moved up and down from their list; the disposition queue shows its records and offers ... |
| 1.175.9 | 2026-12-18 | Repair | test suite passes again - unreachable import code removed, EAC-CPF import in its own class, tests make their own administrator |
| 1.175.10 | 2026-12-18 | Repair | tests pass on an empty database - characterisation notes no longer share numbers with records, custom field list test reads the new order cell |
| 1.175.11 | 2026-12-18 | Repair | accession intake screens and face detection status are linked; twelve screens that only showed empty tables or zeros are retired and kept on the ... |
| 1.175.12 | 2026-12-18 | Repair | integrity dashboard links its runs, disposition, certificates, retention events, declarations and vital records; eighteen empty copies of working ... |
| 1.175.13 | 2026-12-18 | Repair | CDPA processing, DPIA, consent, DPO and reports pages show their records, and the breach, DPIA and request pages show the record with a working ... |
| 1.175.14 | 2026-12-18 | Repair | translation lint passes - 146 new interface strings added to lang/en.json, 87 of them from the CDPA pages |
| 1.175.15 | 2026-12-18 | Repair | privacy consent list, jurisdictions, jurisdiction details, notifications and report pages show their records instead of placeholders; notifications ... |
| 1.175.16 | 2026-12-18 | Repair | ICIP community, consent, consultation, record and report pages, NAZ schedules, transfers, protected records and reports, and NMMZ monument, ... |
| 1.175.17 | 2026-12-18 | Repair | marketplace collection and seller offers, sales, payouts, reviews and analytics pages, semantic search templates, history, search logs, sync logs and ... |
| 1.175.18 | 2026-12-18 | Repair | GIS bounding box, radius and GeoJSON addresses return JSON spatial search results across contact details, record geolocations, research map points, ... |
| 1.175.19 | 2026-12-18 | Repair | translation lint passes - export preview breadcrumb label is translatable |
| 1.175.20 | 2026-12-18 | Repair | with multi-tenancy on and tenants on their own addresses, an unknown tenant subdomain or domain gets a 404 Tenant Not Found or Domain Not Configured ... |
| 1.175.21 | 2026-12-18 | Repair | semantic search template editor saves to the search templates table with validation, keeps typed values on error and makes a slug from the name; ... |
| 1.175.22 | 2026-12-18 | Repair | NAZ schedules can be approved and transfers moved through their statuses from their pages; NAZ create forms and config save correctly; object access ... |
| 1.175.23 | 2026-12-19 | Repair | editing a record with a form template no longer gives a 500 error when a select field stores its options as label and value pairs (default record ... |
| 1.175.24 | 2026-12-19 | Repair | MARC validation report no longer crashes and the MARC editor has a Validate card; project collaborators can be removed from the collaborators page; ... |
| 1.175.25 | 2026-12-21 | Repair | tenant users and tenant branding pages work and save; jobs, form assignments, replication targets and the media test page do what their buttons say; ... |
| 1.176.0 | 2026-12-21 | Feature | collections procedures carry out the work - object moves, object entry with a printable receipt, object exit and dispatch, and inventory checks are ... |
| 1.176.1 | 2026-12-21 | Repair | exhibition builder Wall view shows doors stored by edge on rectangular rooms; Modification history on a record opens the history of that record, ... |
| 1.177.0 | 2026-12-21 | Feature | training accounts limited to one repository can carry out the collections procedures on their own objects; Collections Procedure links on a record ... |
| 1.177.1 | 2026-12-21 | Repair | accounts limited to one repository can create top-level records in their own repository again; the photo metadata scan no longer reports a browser ... |
| 1.178.0 | 2026-12-21 | Feature | storage locations can be imported from and exported to a CSV file, with a sample file to download; saving many locations is faster; locations whose ... |
| 1.178.1 | 2026-12-21 | Repair | accounts limited to one repository see the Collections Procedure link on their own objects; people who may edit an object can move its procedure ... |
| 1.178.2 | 2026-12-21 | Repair | accounts limited to one repository no longer see the task bell and task links that lead to a closed page; the evidence count on procedure pages is readable; this ledger |
| 1.178.3 | 2026-12-21 | Repair | RiC data follows RiC-O 1.1 and OpenRiC 0.63.0 for creator types, mandates and repository access conditions, and names digital objects, file types and places |
| 1.178.4 | 2026-12-21 | Repair | storage locations accept shelves and cubic meters as capacity units, so CSV files that use them import (heratio#1819); suggestion lists on museum forms are styled again |
| 1.179.0 | 2026-12-21 | Feature | the graph in the RiC Explorer moves, with light travelling along its relations, a button to pause it, and no movement for people who ask their device for less |
| 1.179.1 | 2026-12-21 | Repair | name searches, the site search and the agents of the RiC API return authority records and repositories only; graph labels show as plain text |
| 1.180.0 | 2026-12-21 | Feature | the RiC graph on record pages has the same shapes, legend, relation names and movement as the RiC Explorer |
| 1.180.1 | 2026-12-21 | Repair | activities on the RiC graph show who carried them out and when; the RiC Context box lists the same activities, files, places and rules as the graph; names in RiC lists show as plain text |
| 1.180.2 | 2026-12-22 | Repair | activities on the RiC graph show the years of their start and end dates when no date was typed as text; labels on small RiC graphs no longer run into each other |
| 1.180.3 | 2026-12-22 | Repair | conformance: RiC data uses RiC-O 1.1 and OpenRiC names; activities say what they resulted in and who carried them out; rules carry an OpenRiC rule type |
| 1.181.0 | 2026-12-22 | Feature | exhibition builder: an object can be set On top, so in the walkthrough it stands on the furniture under it (heratio#1793) |
| 1.182.0 | 2026-12-22 | Feature | exhibition builder: an item can be put on top of another item; 3D thumbnails render instead of FILE tiles; a RiC function page no longer fails (heratio#1793) |
| 1.182.1 | 2026-12-22 | Repair | an uploaded 3D model gets a rendered picture a few seconds after the upload instead of a grey FILE tile |
| 1.182.2 | 2026-12-22 | Repair | exhibition builder Bring to front and Send to back buttons no longer run under the room plan |
| 1.182.3 | 2026-12-22 | Repair | Docker installs render pictures of 3D models; the image includes Blender 4.2 LTS run in a virtual screen |
| 1.182.4 | 2026-12-23 | Repair | the arm64 Docker image no longer carries an x86-64 Blender it cannot run, and image builds may take 90 minutes instead of 45, a limit that left the ... |
| 1.182.5 | 2026-12-23 | Repair | the Docker image builds again; the redis PHP extension is pinned to 6.3.0 because 6.4.0 fails to build, which left v1.182.4 without an image; docs: the ... |
| 1.182.6 | 2026-12-23 | Repair | a record that was moved with a collections procedure can be deleted again; the delete failed with a server error because its movements still pointed at the ... |
| 1.182.7 | 2026-12-23 | Repair | the tracked facet-cache and discovery-prune cron files match the live ones again, where each database is handled by the code of the site that owns it with ... |
| 1.182.8 | 2026-12-23 | Other | stable line and roadmap proposal for Heratio 2.0.0 |
| 1.182.9 | 2026-12-23 | Repair | bin/release pushes next to next as 2.0.0 pre-releases and refuses major or 2.x releases on main; roadmap marked approved |
| 1.182.10 | 2026-12-23 | Repair | next pre-release tags publish only the exact and next images and are never marked latest |
| 1.182.11 | 2026-12-23 | Other | roadmap - no Preview marks on shipped modules, next ruleset in place, instance and freeze-check change approved |
| 1.182.12 | 2026-12-23 | Other | wish list for feature requests (issue form, wishlist label, docs/wishlist.md); roadmap: no Preview marks on shipped modules, next ruleset in place |
| 1.182.13 | 2026-12-23 | Repair | bin/release passes the branch to the freeze check; on next a named issue must be on the roadmap scope list |
| 1.182.14 | 2026-12-23 | Repair | bin/release makes the final major release from next |
| 1.182.15 | 2026-12-23 | Repair | major branches are named heratio-N.0 (now heratio-2.0); roadmap renamed with the major-version policy |
| 1.182.16 | 2026-12-23 | Other | roadmap and wish list name the Heratio 2.0.0 milestone |
| 1.182.17 | 2026-12-23 | Other | README badge and requirements table name Laravel 13 |
| 1.182.18 | 2026-12-23 | Other | README roadmap lists the Heratio 2.0.0 items, each linked to its issue |
| 1.182.19 | 2026-12-23 | Other | README roadmap ticks heratio#1802 and heratio#1829 |
| 1.182.20 | 2026-12-23 | Other | README earlier goals link their issues (heratio#1831 heratio#1832 heratio#1833 heratio#1834) |
| 1.182.21 | 2026-12-24 | Feature (mixed) | Accessibility fixes, exhibition upload path and wall view, two defects; shelf scan by freeze exception (heratio#1788 heratio#1793 heratio#1836 heratio#1837 ... |
| 1.182.22 | 2026-12-24 | Other | README roadmap ticks the 2.0.0 items released in alpha.13 |
| 1.182.23 | 2026-12-24 | Other | README roadmap ticks heratio#1799 and moves heratio#1832 after 2.0.0 |
| 1.182.24 | 2026-12-24 | Other | README roadmap ticks heratio#1789 heratio#1584 heratio#1798 heratio#1792 |
| 1.182.25 | 2026-12-24 | Repair | tests clear a controller's time limit after each test, so the full suite no longer dies part-way |
| 1.182.26 | 2026-12-24 | Repair | discovery benchmark reads Heratio records, Blender download retries, delete actions for artwork requests and condition reports (heratio#1838 heratio#1839 ... |
| 1.182.27 | 2026-12-24 | Other | README moves heratio#1830 after 2.0.0 |
| 1.182.28 | 2026-12-24 | Repair | demo reset logs in with its own MySQL account, bare test runs no longer warn, collaborator removal test (heratio#1842) |
| 1.182.29 | 2026-12-25 | Repair | audit Mask Sensitive Data now applies to record-change entries at any depth, and both settings pages show masking and IP anonymising on until saved ... |
| 1.182.30 | 2026-12-26 | Repair | South African languages are never machine-translated by the general AI model when the translation service is down, so nothing invented is shown or cached |
| 1.182.31 | 2026-12-27 | Repair | demo reset clears the schema existence cache after restoring the baseline, so migrations no longer skip columns the older baseline lacks (heratio#1842) |
| 1.182.32 | 2026-12-27 | Repair | 3D model uploads and model settings no longer fail with an out-of-range rotation speed; the column now holds degrees per second |
| 1.182.33 | 2026-12-27 | Repair | rotation speed test checks only the rotation_speed column definition |
| 1.182.34 | 2026-12-27 | Repair | request basket test compares the set of records, not their order |
| 1.182.35 | 2026-12-28 | Other | freeze ledger covers every release to 1.182.34; 1.182.21 recorded as mixed |
| 1.182.36 | 2026-12-28 | Repair | the RiC record list and OAI-PMH no longer offer the root description, whose own record page answers 404 |
| 1.182.37 | 2026-12-28 | Other | freeze ledger records the 1.182.21 shelf scan exception as confirmed afterwards on 28 December |
| 1.182.38 | 2026-12-29 | Repair | security: email-validator, commonmark, html5, carbon, nette/utils and pki-framework updated to their fixed releases (15 advisories from composer audit) |
| 1.182.39 | 2026-12-29 | Repair | hardening: bin/release refuses while composer audit reports a security advisory (--skip-audit overrides); testing guide explains CI cancellations |
| 1.182.40 | 2026-12-29 | Repair | hardening: demo reset ends its log with a check of the columns, exercise storage locations and a walkthrough, and skips the re-snapshot when it fails (heratio#1842); bin/release marks a --skip-audit release in its session log; freeze ledger to 1.182.39 |
| 1.182.41 | 2026-12-29 | Repair | conformance: RiC list items carry each entity's own RiC identifier, the record graph leaves out feedback, publication requests and rights records, and the RDF/XML export holds the same statements as JSON-LD and Turtle |
| 1.182.42 | 2026-12-29 | Other | README roadmap lists every 2.0.0 item by area with its state and explains the stable and next release lines |
| 1.182.43 | 2026-12-29 | Other | README roadmap adds the heritage permit workflow and the AI condition assessment to 2.0.0 and shows OpenID Connect sign-in in beta.16 |
| 1.182.44 | 2026-12-29 | Other | heratio.org publishes its own RiC addresses under heratio.org/ric; the old addresses still redirect |
| 1.182.45 | 2026-12-29 | Repair | ahg:ead-import imports every level of components, in one transaction per file; CI keeps each release's own result and runs coverage beside the unit and feature jobs; bin/release refuses after a failed Test Suite or RiC run unless --skip-ci |
| 1.182.46 | 2026-12-30 | Repair | RiC entities and EAD-imported records with names longer than the slug column save with a shortened slug instead of failing |
| 1.182.47 | 2026-12-30 | Repair | hardening: an API key's last-used time is written at most once a minute and a failed write no longer fails the request |
| 1.182.48 | 2026-12-30 | Repair | hardening: the error log lists errors and warnings by default and hides info-level notes from the list, its counts and the unread-errors banner |
| 1.182.49 | 2026-12-30 | Repair | hardening: the DNS-pinning test asks the OS for a free port and waits longer for its local server; freeze ledger to 1.182.48 and the healthy Sunday demo reset log described (heratio#1842) |
| 1.182.50 | 2026-12-30 | Other | migration proof of an ANC-sized catalogue onto Heratio 2.0: 1 h 33 min, every core count kept |
| 1.182.51 | 2026-12-30 | Other | migration proof notes the test containers and database were removed |
| 1.182.52 | 2026-12-30 | Repair | archaeology site pages no longer fail under strict MySQL; the assemblage summary groups by the material it shows |
| 1.182.53 | 2026-12-31 | Other | freeze ledger covers every release to 1.182.52 - 257 releases, matching git |
| 1.182.54 | 2026-12-31 | Repair | ahg:ead-import brings dates, extents, creators, access points and digital object links, through the same mapping as the web import (heratio#1868) |

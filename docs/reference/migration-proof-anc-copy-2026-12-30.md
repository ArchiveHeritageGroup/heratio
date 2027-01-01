# Migration proof: an ANC-sized AtoM catalogue onto Heratio 2.0 (30 December 2026)

A timed, full migration of a large AtoM database onto Heratio 2.0, run in isolation, with every table counted before and after. It answers two questions from the Heratio plan: how long does a real move take, and what is lost on the way. It also covers a smaller test of importing ArchivesSpace EAD.

## What was migrated

The source was the local `atom` database, an ANC-sized copy: 454,393 descriptions, 1,350,947 digital objects, 558,946 terms (362,095 subjects and 196,322 places), 12,203 authority records and one repository row (the root only). It has 1,314 tables and takes about 16 GB.

The target was the `heratio-2.0` branch as it stood on 30 December 2026 (2.0.0-beta.21, with the beta.22 document-compare change), run through `php artisan ahg:onboard-atom-db --workers=8`.

## Where it ran, and why

The run used its own MySQL 8.0.46 container (16 GB buffer pool, no statement time limit) and its own Elasticsearch 7.17.29 container, the same version as the host. An earlier attempt copied the data on the MySQL server that production shares. That load is the likely cause of a production API error at 02:29 SAST: an API key update waited out its 50-second lock timeout and the request returned a 500. Heratio 1.182.47 made that write best-effort. The lesson stands, though: run a migration on its own database server.

The copy's `fuseki_endpoint` setting pointed at the triple store that another application uses. It was changed in the container copy to an address that does not answer, so the RiC places that the migration creates were not written anywhere outside the test.

## Copying the data

The copy took 2 hours 4 minutes. The host refuses any read longer than 300 seconds, so tables over 300,000 rows were copied in chunks of 100,000 ids on the leading key column, four at a time. Five chunks failed: two ran past the limit while the container took the rows slowly, and three deadlocked against the jobs loading beside them. They were deleted and copied again in 10,000-id slices, one at a time, in 2.5 minutes. Every one of the 1,314 tables then held exactly the same number of rows as in `atom`.

The views could not be copied, because the read-only login cannot read view definitions. That turned out not to matter: five of the six are not used by any code, and the sixth (`grap_heritage_asset`) is only read after a check that it exists.

## Timings

| Step | Time | Notes |
| --- | --- | --- |
| Migrations (174) | 1 h 18 min | two account for almost all of it, below |
| - places name history (heratio#1847) | 59 min 11 s | one RiC place per place term, 196,322 of them, about 3,100 a minute |
| - status rows moved to their own object rows | 13 min 18 s | 466,940 rows |
| Ancestor closure | 1 min 15 s | 980,677 and 1,117,904 closure rows |
| Search index, descriptions | 6 min 51 s | 454,392 documents, 4.2 GB, 8 workers |
| Search index, authority records | 3 s | 12,202 documents |
| Search index, terms | 4 min 57 s | 558,946 documents |
| Search index, repositories | 0 s | the catalogue holds only the root repository |
| Classify object types | 1 s | none left unclassified |
| Browse facet caches | 1 min 49 s | |
| **Total** | **1 h 33 min** | |

Table: Timed steps of the migration

## What came through, and what changed

The core tables hold the same number of rows after the migration as before: descriptions, authority records, terms, repositories, digital objects, statuses, events and relations. Two tables grew, and both changes add up exactly. `object` gained 663,262 rows: 466,940 status rows given their own object rows and 196,322 new RiC places. `slug` gained the 196,322 place slugs.

Every search index holds every record it should once refreshed. The only records left out are the root description and the root authority record, which are excluded by design.

One record changed. In the source, a taxonomy term (object 7074316) and a static page share the slug `copyright-notice`. The source was loaded with its key checks off, so it holds a pair its own unique key forbids. Heratio refuses the pair, and in the copy the term's slug became `copyright-notice-7074316`. A real move would have to do the same for any such pair.

## Faults the test found

| Fault | Fixed in |
| --- | --- |
| The places migration stopped on a place name longer than the slug column | 1.182.46 (also merged into 2.0) |
| `ahg:ead-import` kept only the first level of components and dropped the rest without a word | 1.182.45 |
| Copy load on the shared server stalled a production API write into a 500 | 1.182.47 |

Table: Faults found by the migration test

## ArchivesSpace EAD

Three real ArchivesSpace files were tried with `ahg:ead-import`: one of ArchivesSpace's own exports and two files from its test suite. Before 1.182.45 the command imported 1 of 12 and 1 of 18 components; it now imports all of them, each under its right parent, and a dry run counts the whole tree. At the time of the proof the command did not carry over dates, extents, creators, subjects or digital object links. Since 1.182.54 it does, through the same mapping as the web import screen (heratio#1868).

## What this test did not check

- Pages were not opened against the migrated database, because no site was pointed at the container.
- Digital object files were not copied; the files live on the shared NAS and were never touched.
- Triple store sync, AI processing and notification sending were switched off or not part of the run.

## Leftovers

The two containers (`heratio-migtest-mysql` and `heratio-migtest-es`) and their volumes were removed on 30 December 2026 once the results were written up. The `heratio_migration_test` database on the shared server, which held the stopped first attempt, was dropped the same day.

## Follow-up list (1 January 2027)

Every fault the test found is fixed (table above), and the EAD command's missing fields were fixed in 1.182.54. What remains is hardening, not a loss of data:

| Item | Kind | State |
| --- | --- | --- |
| A source loaded with key checks off can hold slug pairs its own unique key forbids (here a term and a static page both `copyright-notice`). The copy renamed the term's slug by hand; a real move has no check that finds such pairs first. | Hardening | Open: a read-only pre-flight count of duplicate slugs before a move |
| The places name-history migration (heratio#1847) runs at about 3,100 places a minute, 59 minutes of the 1 h 33 min. | Performance | Open: batch the inserts if moves of this size become routine |
| Pages were never opened against a migrated database. | Check not done | Open: point a test site at a migrated copy and open the main record pages |
| Digital object files, triple store sync, AI processing and notices were out of scope. | Check not done | Open, as listed under "What this test did not check" |

Table: Follow-up items from the migration proof

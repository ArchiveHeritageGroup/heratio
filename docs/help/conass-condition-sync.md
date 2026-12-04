> Heratio Help Center article. Category: Collections / Condition.

# ConAss condition sync

ConAss is the tablet app (CMP Benchmarks) that conservators use to assess the condition of books and other bound items on site. Condition sync is the one standard way its work reaches Heratio: assessments, photos with their marked-up damage, the site questionnaire, and the final condition and cost-estimation reports.

It is for staff only. Nothing synced from ConAss appears on a public page or can be fetched by address, and ConAss photos are never used to train AI models.

## How it works

The tablet never talks to Heratio. When a tablet uploads, the CMP sync service stores and checks the upload, then forwards it to the Heratio instance linked to that site profile. Heratio stores:

- **The field list.** ConAss publishes its fields (sections, names, labels, pick lists) and Heratio keeps them as a condition template. Heratio's field names are the app's field names. When the app's fields change, Heratio makes a new template version; assessments already stored keep the version they were captured with.
- **Assessments.** Each becomes a condition check on the matching record, with every ConAss value kept. Heratio's own overall condition and treatment priority come from the ConAss repair category: Good gives good and low priority, Fair gives fair and normal, Bad gives poor and high.
- **Photos**, checked against their SHA-256, with the app's annotations.
- **Site surveys**, stored with the version of the question list, so the wording stays with the answers.
- **Final reports**, the condition and cost-estimation PDFs produced at the end of the work. The newest report of each type is the current one; earlier ones stay as history.

Every item carries ConAss's own id, so sending it again updates it and never makes a duplicate. A later assessment of the same item on another day makes a new check, so the condition history builds up. Sync never deletes anything.

## Matching an assessment to a record

Heratio tries, in order:

1. a link it already remembers for that item;
2. the museum reference (book id or accession number) against the record's identifier and alternative identifiers;
3. the ISBN;
4. the title, and the author when the title alone is not enough, within the repository linked to the site profile.

Only a single match is used. Anything else waits in the match queue. The museum reference is saved on the record as an alternative identifier, so later matches are exact.

## The condition sync screen

Administrators: **AHG Plugins -> Condition sync** in the menu bar. Editors: the user menu (your name) -> **Condition sync**. It is also on the central dashboard and on the condition administration page. The address is `/admin/condition-sync`; you need to be an administrator or editor.

- **Sources** shows each sending service's last sync, its number of calls and how many were refused.
- **Site profiles**: link each ConAss site profile to its repository once. Until a profile is linked, its assessments wait in the queue.
- **Match queue**: for each waiting assessment, enter the record's slug, identifier or id and choose **Link**. Heratio remembers the choice, so the next sync of that item goes straight to the record. **Try matching all again** re-runs matching on everything in the queue, for example after linking a profile.
- **Synced assessments** opens each one: its fields as captured, the photos with the marks drawn on them and the comments listed, and the final reports that cover it.
- **Recent refusals and errors** lists what Heratio turned away and why.

On a record's **Condition** tab, ConAss assessments are listed with the other checks for administrators and editors, with a link to the full view. Other signed-in users do not see them.

## Setting up a sending service

1. Sign in as an administrator or editor and create an API key with the **condition-sync** permission for the sending service. Only administrators and editors can hold or issue it, and a key stops working for condition sync if its owner stops being one.
2. Give the key to the operator of the sending service (for ConAss, the CMP sync service). Never put it on a tablet.
3. Send the field list first, then profiles, then assessments and their photos.
4. Have the sender identify itself with its own `User-Agent` header (for example `CMP-ConAss-Sync/1.0`). Web servers that filter crawlers often refuse the default agents of programming libraries, such as `Python-urllib`, before Heratio sees the request.

Photos and reports are stored in Heratio's own private folder, `storage/app/condition-sync/`, which no web server serves. An administrator can move it with `HERATIO_CONDITION_SYNC_PATH` in `.env`; keep it outside the uploads folder. On Docker it is on the `heratio-private` volume (`storage/private/condition-sync`), so rebuilding the container keeps the files. If the folder ever moves, send the items again from ConAss: the resend points Heratio at the new location.

## Interface reference (version 1)

All addresses are under `/api/v2/condition-sync`, with the key in the `X-API-Key` header. Answers are JSON: `{"success": true, "data": {...}}`, or `success: false` with an `error` and the HTTP status (401 no key, 403 no permission, 409 send something else first, 422 invalid or a wrong SHA-256, 500 try again later). Ids may use letters, digits and `: . _ @ -`, which covers the ConAss ids such as `cmp:<user>:<device>:condition:<collection>:<photo>`.

| Method and address | What it does |
| --- | --- |
| `PUT /templates/{code}` | The field list: `name`, `app_version`, `sections[]` each with `name` and `fields[]` (`name`, `label`, `type`, `options`, `required`). Answers with the template version, and `created: false` when nothing changed. |
| `GET /templates/{code}` | The latest version as Heratio holds it (`?version=` for an older one). |
| `PUT /profiles/{id}` | A site profile: `name`, `location`, and anything else ConAss holds, which is kept as sent. |
| `PUT /assessments/{id}` | `template_code`, `template_version`, `profile_id`, `collection`, `book_id`, `title`, `author`, `isbn`, `assessed_at`, `assessor`, `training_eligible`, and `fields` (field name to value, exactly as captured). Answers `created`, `updated` or `unchanged` with the check id, or `queued`. |
| `POST /assessments/{id}/photos/{photo id}` | Multipart: `file`, `sha256`, `role` (cover, content, dust cover, other), `title`, `captured_at`, `annotations` (the app's JSON). PHP cannot read a multipart PUT, so send POST (PUT is also accepted). A photo for an assessment still in the queue answers 409: send it again once the assessment is linked. |
| `PUT /profiles/{id}/surveys/{survey id}` | `dictionary_version`, `questions` (optional), `answers[]` with `section_id`, `question_id`, `value` and `comment`. |
| `POST /profiles/{id}/reports/{report id}` | Multipart: `file` (PDF), `sha256`, `report_type` (for example condition or cost_estimation), `title`, `generated_at`, `covers[]` (the assessment ids it covers). |
| `GET /status?since=` | What Heratio holds (changed since the date given) and what is queued, for the sender to reconcile. |

## Related

- [Condition reports](condition-reports.md)
- [Condition user guide](condition-user-guide.md)
- [API user guide](api-user-guide.md) (creating keys)

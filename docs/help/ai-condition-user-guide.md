> Heratio Help Center article. Category: User Guide.

# AI Condition Assessment

AI condition assessment looks at a photograph of an object and proposes what damage it can see: the kind of damage, how severe it is, where it is and how sure the model is. Heratio turns that into a score out of 100 and a condition grade, and stores it as a **proposal waiting for review**. Nothing is written into a record or a condition report until a reviewer confirms it.

The image goes to a vision model through the AHG AI gateway, never straight to a GPU server. Records whose AI processing is switched off, and records under a community protocol, are never sent.

## What it does

| Step | Detail |
| --- | --- |
| Look | The image (first page or frame, reduced to at most 1600 pixels on its long side) goes to the vision model with the list of damage types and severities from the Dropdown Manager (`damage_type`, `damage_severity`). |
| Filter | Damage below the **Min Confidence** setting, or named with a type or severity that is not in those lists, is dropped. |
| Score | The score starts at 100 and loses 5 points for each minor damage, 15 for each moderate one and 30 for each severe one, never going below 0. |
| Grade | 90 and above is Excellent, 75 Good, 60 Fair, 40 Poor, 20 Unacceptable, below 20 Critical. |
| Store | The assessment is saved with the status **Pending**, with each damage, the model's care advice, the model name and how long it took. The image you uploaded is kept with it as evidence. |
| Review | A reviewer opens the assessment and chooses **Confirm** or **Dismiss**. A dismissed proposal stays on file. Every decision goes into the audit trail. |

The gateway records each call, so the AI energy estimate counts condition assessments like any other AI work.

## Where it lives

| Page | Address |
| --- | --- |
| Assess one image | `/admin/ai/condition/assess` |
| Review list | `/admin/ai/condition/browse` |
| Dashboard | `/admin/ai/condition/dashboard` |
| One assessment, with Confirm and Dismiss | `/admin/ai/condition/<id>` |
| Bulk scan (how to run it) | `/admin/ai/condition/bulk` |
| Assessment history | `/admin/ai/condition/history` |
| API clients | `/admin/ai/condition/clients` |
| Settings | `/admin/ahgSettings/aiCondition` |

All of these pages are for administrators.

## Settings

Under Admin -> Settings -> AI Condition:

| Setting | Meaning | Empty means |
| --- | --- | --- |
| Service URL | The gateway address the image is sent to. An address on any other host is refused, so a GPU server cannot be used directly. | The AI gateway's own chat address |
| API Key | The gateway key for condition assessment. Write-only: leave it blank to keep the current key. | The AI services gateway key |
| Vision model | The gateway model that looks at the images. | The default vision model (the one OCR uses) |
| Min Confidence | Damage the model is less sure of than this (0 to 1) is dropped. | 0.5 |
| Overlay Enabled | The model is also asked where each damage is, and the assessment shows the image with each damage boxed. | Off |
| Alert Grade | Administrators get a notification when an assessment's grade is at or below this grade. The grades come from the condition_grade list in the Dropdown Manager; choose **Never notify** to switch alerts off. | Poor |

**Test** checks that the gateway answers with your key and offers the vision model. If the gateway refuses the key, an assessment says so ("The AI gateway refused the condition key") rather than reporting the gateway as down; correct the key, or clear it to use the AI services key.

## Common workflows

### Assess one image

1. Go to `/admin/ai/condition/assess`.
2. Find the record by title and choose an image file (JPEG, PNG, TIFF or WebP, up to 50 MB).
3. The confidence slider starts at the Min Confidence setting; move it for a different threshold for this image, then select **Analyze Image**.
4. The score, grade, damages and care advice appear after the model answers, which usually takes a few seconds to a minute. **View Full Report** opens the assessment; **Confirm Assessment** confirms it straight away.

If the record's AI processing is switched off, the page says so and nothing is sent.

### Scan many records

A bulk scan takes the newest image of each record that has no assessment yet, up to a limit, and assesses each one. Run it on the server:

```
php artisan ahg:ai-condition-scan --limit=50 [--repository=ID] [--confidence=0.5] [--dry-run]
```

`--dry-run` lists what would be sent without sending anything. An image that has been assessed once is not assessed again by a later scan. The command reports how many it assessed, how many failed or were refused, how many image files it could not find, and how many it skipped because they are encrypted by external tooling. Heratio cannot open those files, so they are never sent and do not use up the limit; files encrypted by Heratio itself are opened and assessed as usual. It stops with exit code 2 when no gateway address or key is set.

To run it on a schedule, switch on **AI Condition Scan** under Scheduled jobs. It is off by default and set to weekdays at 10:00, because AI work runs in the day (the GPU servers are off from 18:00 to 06:00).

### Review

Open the review list (`/admin/ai/condition/browse`), filter by **Pending**, open each assessment and choose **Confirm** or **Dismiss**.

With **Overlay Enabled** on, the assessment page shows a **Damage overlay**: the assessed image with a box and label for each damage the model located, yellow for minor, orange for moderate and red for severe. The boxes are where the model says it saw the damage, so check them against the object before you confirm. A box that would run off the image is left out; the damage itself stays in the list. The overlay is drawn when the page is opened, from the stored boxes and the assessed image, and only for people who may read the record. Assessments made with the overlay off, or whose image has since been removed, have no overlay.

When an assessment's grade is at or below the **Alert Grade**, every other active administrator gets a notification with a link to the assessment. The person who ran the assessment is not notified, as they already see the result. Bulk scans notify all administrators.

### Training data: consent and dataset packages

Confirmed assessments can be packaged as training data for the damage detection model. Two screens are involved, both for administrators.

**Client consent** sits under Admin -> Settings -> AI Condition, in **Client Training Data Approval**. It lists the API clients whose **Training** switch is on. For each one:

1. Select **Record Consent** and fill in who agreed (name and role), the date they agreed, what they agreed to, and attach the signed document (PDF, Word or image, up to 20 MB). The choices for "what they agreed to" come from the Dropdown Manager (`ai_training_consent_scope`): images and damage annotations, or annotations only. The document is kept in private storage and opens from the **Signed document** link.
2. Select **Approve**. Only approved consent counts.
3. **Package Dataset** builds a dataset from that client's eligible assessments. **Revoke** keeps the record but stops new datasets from using the client's data. Recording a new consent replaces the old one, which stays on file as superseded.

**Model Training** (`/admin/ai/condition/training`) shows how many assessments are eligible and why others were left out, lists the dataset packages, and has **Package Eligible Assessments**, which packages everything eligible across your own assessments and every consenting client. Each package is a ZIP with `manifest.json` (the rules applied, the counts and the consent records used), one `annotations/<id>.json` per assessment with the grade and damage boxes, and `images/<id>.<ext>` where an image may be included. Download it with **Download**.

The rules a package follows:

- Only assessments a reviewer has confirmed.
- ConAss assessments and ConAss photos are never included, even when an AI assessment was run on a ConAss photo.
- Records under a cultural protocol (ICIP/TK), a rights policy, an embargo or a security classification are left out.
- A client's assessments need the client's Training switch on and an approved, unrevoked consent. Assessments made by your own staff are your institution's own data.
- Images go in only when the consent covers images and the file is inside the uploads or storage folders.

**Starting a training run is not available from Heratio.** The AI gateway has no training endpoint for the condition model, so the Model Training page has no Start Training button and no model information panel. Download a package and train the model elsewhere; the Start Training control will come back once the gateway offers that endpoint.

### Looking back: assessment history and API clients

**Assessment history** (`/admin/ai/condition/history`, also linked from the condition dashboard and the review list) lists every AI condition assessment, newest first. Each row shows the record, the date, the score, grade and number of damages found, the model version, the review status, who ran it, who confirmed it and when, and which API client asked for it ("In the app" when someone used Heratio directly). Buttons open the assessment, the record's condition page when the assessment belongs to a condition report, and the assessment page shows the damage overlay where the model located the damage.

Narrow the list by date range, grade, review status, source, client or the person who ran it. **Export CSV** downloads the rows you are looking at, filters included. Cells that start like a spreadsheet formula are prefixed with a quote, so opening the file in a spreadsheet runs nothing.

**API clients** (`/admin/ai/condition/clients`) shows, for each client that has used condition assessment, how many assessments it asked for, how many of those were confirmed (and the share), and the first and last date. Work done inside Heratio appears as one row, "In the app (no client)". **View** opens the history filtered to that client.

Both screens are for administrators and editors. An assessment of a record you may not read (a record rule, a repository rule or another tenant's collection) is left out of the list, the CSV and the client counts, so the counts you see are counts of what you may see. Assessments not tied to a record are shown as "Standalone".

## How it works (operational notes)

- **Gateway only.** The call goes to the gateway's Ollama chat route with the image, a prompt listing the allowed damage types and severities, and a request for a JSON reply. A reply that is not JSON stores nothing and the page says the model did not return a usable assessment.
- **Images.** TIFFs and other large images are reduced before sending, and small images are enlarged to 1280 pixels on the long side, so that the damage boxes the model returns line up with the image; only the first page of a multi-page file is looked at. Uploaded images are kept in the application's private storage under `condition-ai/`; a scan points at the record's own file.
- **Fences.** The per-record AI switch (Do not process with AI) and community protocols are checked before anything is sent, for both the single upload and the scan.

## Quality notes

- The model is **not a conservator**. Treat a proposal as a triage signal; the review step is there to catch confident-sounding wrong answers.
- The model only sees the photograph. Damage on the back, inside or out of frame cannot be found.
- A general vision model has not been trained on conservation images. Check its proposals against your own judgement, especially on materials it is unlikely to have seen, such as parchment or early photographs.

## Related

- **Condition reports** - the manual condition workflow; a confirmed AI proposal is evidence for it, not a replacement.
- **AI opt-out** - switch AI processing off for a record and everything below it.
- **Help articles**: *AI Tools - Overview*, *Condition Reports - Manual Workflow*

> Heratio Help Center article. Category: Viewers & Media.

# Depth Pop-out for Photographs

Most of a collection is flat: prints, negatives, glass plates, postcards, born-digital photographs. The Depth view gives those pictures a little room to breathe. As a visitor moves the mouse, or tilts a phone, the subject seems to stand out from its background. It is a computed visual effect, nothing more, and Heratio labels it that way every time it appears.

The effect needs two things: the photograph and a depth map, a greyscale picture of the same scene where light means near and dark means far. A depth map can come from an AI model through the AHG AI gateway, or a member of staff can upload one made elsewhere.

Open it from **Admin > Media > Depth pop-out** (`/admin/depth`). Staff who may edit records can queue, review and upload depth maps. The settings page is for administrators.

## Switching it on

Everything is off when Heratio is installed. Under **Depth pop-out > Settings** there are two switches.

**Show the Depth view on record pages** turns on the Depth mode for images that have an accepted depth map. Nothing else changes until a map exists.

**Make depth maps through the AHG AI gateway** lets Heratio send photographs to the gateway's depth model. It only works by day, between 06:00 and 18:00 SAST, because the GPUs are off at night. Leave it off and the Depth view still works with depth maps that staff upload.

When AI is on, a depth map made by the model waits for an archivist before visitors see it, unless you untick **Show a depth map made by AI only after an archivist accepts it**.

## What is never sent to AI

Heratio checks every image before it leaves, and again just before the call, so a change made after queueing still counts. An image is never sent when:

- the record, a collection above it or its repository is flagged **No AI processing**
- the record is under a community protocol, an ICIP restriction, an ODRL rights policy, an embargo or a security classification
- the image has redactions, or its files wait for privacy screening
- depth estimation has been halted under the AI oversight policy

Skipped images are listed with the reason, so you can see why a batch came back short.

## Documents are left out

Depth effects look wrong on letters, maps, plans and printed pages, so these are excluded by default. An image counts as a document when its recognised text is longer than the threshold in the settings (200 characters to start with), or when the record's level of description or genre is on the exclusion list (Document, Text, Map, Manuscript, Letter, Newspaper and so on). If the rules catch a real photograph, open its depth page and choose **Include this image anyway**.

## Making depth maps

For **one image**, open the depth page from the record (staff see a "Review depth map" link under the image) and choose **Make depth map now**. By day the map is made at once; at night it is queued for the morning.

For **a batch**, use **Queue a batch** on the Depth pop-out page. Enter one collection (its id or slug) to queue every image in it and below it, or paste a selection of record ids or slugs. Each batch gets a reference so you can filter the list by it.

The queue is worked by the scheduled job **Depth Maps for Photographs** (`depth-generate`, every 15 minutes between 06:00 and 17:45 SAST). It is off until an administrator enables it under the cron jobs. You can also run it by hand:

```
php artisan ahg:depth-generate --batch=<reference>
php artisan ahg:depth-generate --collection=<id or slug> --limit=200
```

If the gateway cannot answer, the run stops and the rest of the batch stays queued for the next run.

## Model, licence and receipts

Only a model whose licence allows commercial use may be used. The default is Depth Anything V2 Small, which is Apache-2.0; its larger siblings carry a non-commercial licence and would be refused. The gateway reports the model, version and licence with every map. Heratio stores all three with the map and refuses any map whose licence is not on the allowed list in the settings.

Each map made by AI is logged like other AI services: a row in the record's AI history and a signed inference receipt, visible in the record's evidence panel.

## Reviewing a depth map

The depth page shows a live preview with the depth effect, the model, version, licence, receipt number and size. Three buttons decide what visitors get:

- **Accept and show** - the Depth mode appears on the record page.
- **Switch off** - no Depth mode for this image, whatever else is set. Use it for bad maps, flat originals or anything that looks odd.
- **Back to review** - hides it again until someone decides.

**Remove depth map** deletes the file and its record.

## Uploading a depth map

Any depth map made outside Heratio can be uploaded on the image's depth page. Use a greyscale image with the same shape as the photograph, light for near and dark for far. PNG, JPEG and WebP are accepted, at least 16 by 16 pixels and no larger than the size set in the settings (10 MB to start with). Heratio re-saves it as a PNG. An uploaded map is accepted straight away, because a person chose it; it can be switched off like any other.

## What visitors see

On a record page with an accepted map, a small bar under the image offers **Original image** and **Depth**. The Depth view:

- follows the mouse on a desktop, and touch on a phone
- moves with the tilt of a phone after the visitor taps **Move with tilt** (phones ask for permission first)
- can be moved with the arrow keys once the picture has focus; **Centre** or the Home key puts it back
- drifts gently on its own when nobody is moving it

When a device asks for reduced motion, the picture stays still. The visitor can still choose **Allow motion**.

Every Depth view carries the label "Computed effect" and the line saying it is not part of the original. The original image is always one click away. Downloads, IIIF manifests and the image viewer keep serving the original; the depth map is never offered as a file of the record.

Browsers without WebGL simply keep showing the original image.

## Who can see a depth map

A depth map follows its image. Visitors only get it on published records that are not restricted, redacted or waiting for screening. Staff see it on records they can work on, and can preview a map before it is accepted. Redacted records show no Depth view to anyone but administrators. Asking for a depth map you may not see returns "not found".

## Where the files live

Depth maps are derivatives, stored in the same folder as the image and its reference copy and thumbnail, inside Heratio's uploads folder, as `depth_<name>.png`. They are not digital objects of the record, which is why they never show up in downloads, exports or IIIF.

## For the gateway owner

The gateway has no depth route yet. The request and response Heratio expects are written down in `docs/technical/depth-estimation-gateway-contract.md`: a POST to `/ai/v1/vision/depth` with the image as base64, answered with a greyscale PNG and the model, version and licence. Until the route exists, staff uploads are the way to use the Depth view.

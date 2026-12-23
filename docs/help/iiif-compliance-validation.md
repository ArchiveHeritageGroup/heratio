> Heratio Help Center article. Category: Reference / Viewers & Media.

# Heratio - IIIF Compliance Hardening

## Overview

The **IIIF Compliance Hardening** enhancement brings Heratio's IIIF implementation into full alignment with IIIF Presentation API 3.0, which is now the default manifest format (with v2.1 fallback via `?format=2`). It adds manifest validation, quality control dashboards, and integrates IIIF readiness checks into the publish gate system.

This feature is part of the Heratio framework v2.8.2 by The Archive and Heritage Digital Commons Group (Pty) Ltd.

## Key Features

### Manifest Enhancements (IIIF Presentation API 3.0)
- **ImageService3**: Declares both `ImageService2` and `ImageService3` types for maximum viewer compatibility
- **Rights**: Extracts Creative Commons and RightsStatements.org URIs from the rights table
- **Required Statement**: Automatically includes institution attribution from repository metadata or IIIF settings
- **Provider**: Adds institution details (name, homepage) from the linked repository
- **seeAlso**: Links back to the Heratio archival description page
- **Thumbnail Dimensions**: Explicit width/height on thumbnail resources (200px scaled)

### IIIF Validation
- **Seven checks per record**: image files on disk, manifest label, canvases with images, thumbnail, rights statement, attribution and the image server (see the table below)
- **Stored results**: the latest result of each check is kept per record
- **Batch runs**: check the records with image files that were never checked, from the dashboard (50 at a time) or with `php artisan ahg:iiif-validate`

### Validation Dashboard
Open **IIIF Validation** on the central dashboard, or `/admin/iiif-validation`.
- **Overview**: how many records were checked, and how many passed, have warnings or failed; when the last check ran and how many records with image files are not checked yet
- **Check one record**: enter an identifier, slug or object ID and click **Validate**; the result of each check is shown at the top
- **Validate the next 50**: checks records with image files that were never checked
- **Checks**: failures and warnings per check
- **Recent problems**: the records with failed or warning checks, failures first, with the details

A failed **required** check means viewers cannot show the record properly. A **recommended** or **health** check that fails is a warning. The image server check asks the image server for the first image; a slow first answer can show as a warning, so check again before acting on it.

For every record without a check yet: `php artisan ahg:iiif-validate` (default 500 per run, `--limit=` to change). For one record with the results printed: `php artisan ahg:iiif-validate --object=<object ID>`.

## Validation Checks

| Check | Type | Description |
|-------|------|-------------|
| `label_present` | Required | Manifest has a non-empty label (title) |
| `has_canvases` | Required | At least one canvas with painting annotation |
| `thumbnail_present` | Recommended | Thumbnail can be derived from first canvas |
| `rights_present` | Recommended | Rights statement available for manifest |
| `required_statement` | Recommended | Institution attribution available |
| `image_service` | Health | Cantaloupe image server is responding |
| `derivatives_exist` | Required | Digital object files exist on disk |

## Architecture

### Database Tables
- `iiif_validation_result` - Stores validation results per object per check

### Services
- `IiifValidationService` - runs the checks, stores the results, dashboard figures
- `IiifCollectionService` - builds the manifest the viewer uses, which the checks read

### Access Points
| URL | Purpose |
|-----|---------|
| `/iiif/manifest/:slug` | Default manifest endpoint (v3 since M2, ?format=2 for v2.1 fallback) |
| `/iiif/compare` | Side-by-side comparison viewer (Mirador mosaic) |
| `/admin/iiif-validation` | Validation dashboard |
| `/admin/iiif-media/queue` | Media processing queue: derivative jobs waiting, running and failed, and derivative files made in the last 7 days |

## Sample Manifest Output (New Fields)

```json
{
  "@context": "http://iiif.io/api/presentation/3/context.json",
  "type": "Manifest",
  "rights": "https://creativecommons.org/licenses/by/4.0/",
  "requiredStatement": {
    "label": {"none": ["Attribution"]},
    "value": {"en": ["National Archives of South Africa"]}
  },
  "provider": [{
    "id": "https://example.org/repository-slug",
    "type": "Agent",
    "label": {"en": ["National Archives of South Africa"]},
    "homepage": [{"id": "https://example.org", "type": "Text"}]
  }],
  "seeAlso": [{
    "id": "https://example.org/record-slug",
    "type": "Dataset",
    "format": "text/html"
  }],
  "thumbnail": [{
    "type": "Image",
    "width": 200,
    "height": 267,
    "service": [
      {"type": "ImageService2", "profile": "level2"},
      {"type": "ImageService3", "profile": "level2"}
    ]
  }]
}
```

## Technical Requirements

- PHP 8.1+
- MySQL 8.0+
- Heratio Framework v2.8.2+
- ahgIiifPlugin (required)
- Cantaloupe IIIF Image Server (recommended for full functionality)
- ahgWorkflowPlugin (optional, for publish gate integration)

## Standards Compliance

- IIIF Presentation API 3.0
- IIIF Image API 2.1 and 3.0 (dual service declaration)
- Creative Commons license URIs
- RightsStatements.org vocabulary
- W3C Web Annotation Data Model (existing annotation support)
- IIIF Authentication API 1.0 (login, clickthrough, kiosk, external profiles)

---

*The Archive and Heritage Digital Commons Group (Pty) Ltd*
*https://github.com/ArchiveHeritageGroup*

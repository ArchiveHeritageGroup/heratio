# 11 - ahg-reports: CRUD tick list

Scope: Central reports dashboard, standard reports, audit reports, report builder, health and trust consoles.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: QA seed saved report 4 (gallery artworks with current value; reports 5 and 6 use the accession and loan sources). QA seed data (script `/home/johanpiet/dev-qa-seed.php`, everything tagged "QA seed") was added to heratio_dev on 8 December 2026 and these screens were opened again.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `admin/ai-usage` | `/admin/ai-usage` | 200 | AI usage transparency report |
| S2 | `admin/catalogue-growth` | `/admin/catalogue-growth` | 200 | Catalogue growth report |
| S3 | `admin/data-quality` | `/admin/data-quality` | 200 | Collection data-quality report |
| S4 | `admin/north-stars` | `/admin/north-stars` | 200 | North Star Cockpit |
| S5 | `admin/preservation-health` | `/admin/preservation-health` | 200 | Preservation health report |
| S6 | `admin/reports` | `/admin/reports` | 200 | Central Dashboard |
| S7 | `admin/reports/accessions` | `/admin/reports/accessions` | 200 | Browse Accession Report |
| S8 | `admin/reports/activity` | `/admin/reports/activity` | 200 | User Activity |
| S9 | `admin/reports/audit/actor` | `/admin/reports/audit/actor` | 200 | Audit Actor / Authority Record |
| S10 | `admin/reports/audit/description` | `/admin/reports/audit/description` | 200 | Audit Archival Description |
| S11 | `admin/reports/audit/donor` | `/admin/reports/audit/donor` | 200 | Audit Donor |
| S12 | `admin/reports/audit/permissions` | `/admin/reports/audit/permissions` | 200 | Audit Permissions |
| S13 | `admin/reports/audit/physical-storage` | `/admin/reports/audit/physical-storage` | 200 | Audit Physical Storage |
| S14 | `admin/reports/audit/repository` | `/admin/reports/audit/repository` | 200 | Audit Repository |
| S15 | `admin/reports/audit/taxonomy` | `/admin/reports/audit/taxonomy` | 200 | Audit Taxonomy |
| S16 | `admin/reports/authorities` | `/admin/reports/authorities` | 200 | Browse Authority Record/Actor Report |
| S17 | `admin/reports/browse` | `/admin/reports/browse` | 200 | Browse Reports |
| S18 | `admin/reports/browse-publish` | `/admin/reports/browse-publish` | 200 | Publish Preservation |
| S19 | `admin/reports/builder` | `/admin/reports/builder` | 200 | Report Builder |
| S20 | `admin/reports/builder/archive` | `/admin/reports/builder/archive` | 200 -> /admin/reports/builder | Report Builder |
| S21 | `admin/reports/builder/create` | `/admin/reports/builder/create` | 200 | Create report |
| S22 | `admin/reports/builder/template/{id}/edit` | `/admin/reports/builder/template/4/edit` | 200 -> /admin/reports/builder/4/edit | Edit report |
| S23 | `admin/reports/builder/template/{id}/preview` | `/admin/reports/builder/template/4/preview` | 200 -> /admin/reports/builder/4/view | QA seed - Gallery artworks with current value |
| S24 | `admin/reports/builder/templates` | `/admin/reports/builder/templates` | 200 -> /admin/reports/builder/create | Create report |
| S25 | `admin/reports/builder/{id}/edit` | `/admin/reports/builder/4/edit` | 200 | Edit report |
| S26 | `admin/reports/builder/{id}/history` | `/admin/reports/builder/4/history` | 200 -> /admin/reports/builder/4/view | QA seed - Gallery artworks with current value |
| S27 | `admin/reports/builder/{id}/preview` | `/admin/reports/builder/4/preview` | 200 | QA seed - Gallery artworks with current value |
| S28 | `admin/reports/builder/{id}/query` | `/admin/reports/builder/4/query` | 200 -> /admin/reports/builder/4/edit | Edit report |
| S29 | `admin/reports/builder/{id}/schedule` | `/admin/reports/builder/4/schedule` | 200 -> /admin/reports/builder/4/view | QA seed - Gallery artworks with current value |
| S30 | `admin/reports/builder/{id}/share` | `/admin/reports/builder/4/share` | 200 -> /admin/reports/builder/4/view | QA seed - Gallery artworks with current value |
| S31 | `admin/reports/builder/{id}/view` | `/admin/reports/builder/4/view` | 200 | QA seed - Gallery artworks with current value |
| S32 | `admin/reports/builder/{id}/widget` | `/admin/reports/builder/4/widget` | 200 -> /admin/reports/builder/4/view | QA seed - Gallery artworks with current value |
| S33 | `admin/reports/collections-health` | `/admin/reports/collections-health` | 200 | Collections Health |
| S34 | `admin/reports/descriptions` | `/admin/reports/descriptions` | 200 | Browse Archival Description |
| S35 | `admin/reports/donors` | `/admin/reports/donors` | 200 | Browse Donor Report |
| S36 | `admin/reports/recent` | `/admin/reports/recent` | 200 | Recent Updates |
| S37 | `admin/reports/report` | `/admin/reports/report` | 200 | Records by type |
| S38 | `admin/reports/report-access` | `/admin/reports/report-access` | 200 | Browse Access Items |
| S39 | `admin/reports/report-accession` | `/admin/reports/report-accession` | 200 | Accession Report (Audit) |
| S40 | `admin/reports/report-authority-record` | `/admin/reports/report-authority-record` | 200 | Authority Record Report |
| S41 | `admin/reports/report-donor` | `/admin/reports/report-donor` | 200 | Donor Report |
| S42 | `admin/reports/report-information-object` | `/admin/reports/report-information-object` | 200 | Archival Description Report |
| S43 | `admin/reports/report-physical-storage` | `/admin/reports/report-physical-storage` | 200 | Physical Storage Report |
| S44 | `admin/reports/report-repository` | `/admin/reports/report-repository` | 200 | Repository Report |
| S45 | `admin/reports/report-spatial-analysis` | `/admin/reports/report-spatial-analysis` | 200 | Spatial Analysis Report |
| S46 | `admin/reports/report-taxonomy-audit` | `/admin/reports/report-taxonomy-audit` | 200 | Taxonomy Report |
| S47 | `admin/reports/report-updates` | `/admin/reports/report-updates` | 200 | Updates Report |
| S48 | `admin/reports/report-user` | `/admin/reports/report-user` | 200 | User Activity Report |
| S49 | `admin/reports/repositories` | `/admin/reports/repositories` | 200 | Browse Repository Report |
| S50 | `admin/reports/select` | `/admin/reports/select` | 200 | Select Report Type |
| S51 | `admin/reports/spatial-analysis` | `/admin/reports/spatial-analysis` | 200 | Spatial Analysis Export |
| S52 | `admin/reports/storage` | `/admin/reports/storage` | 200 | Browse Physical Storage Report |
| S53 | `admin/reports/taxonomy` | `/admin/reports/taxonomy` | 200 | Taxonomy Report |
| S54 | `admin/rights-report` | `/admin/rights-report` | 200 | Rights and access report |
| S55 | `admin/trust-console` | `/admin/trust-console` | 200 | Trust and Transparency Console |
| S56 | `reports` | `/reports` | 200 | Central Dashboard |
| S57 | `reports/checksums-integrity` | `/reports/checksums-integrity` | 200 | Checksums & Integrity |
| S58 | `reports/custom/{id}` | `/reports/custom/4` | 200 | QA seed - Gallery artworks with current value |
| S59 | `reports/index` | `/reports/index` | 200 | Reports |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [ ] `GET` admin/reports/builder/{id}/clone - not opened by the crawl (GET inserts a copy of the report (state change on GET)) : returns the right data for the calling screen
- [ ] `GET` admin/reports/builder/{id}/export/{format} - export or download : returns the right data for the calling screen
- [ ] `GET` api/report-builder/columns/{source} - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen

## S1. AI usage transparency report

Route: `GET admin/ai-usage` (`AiUsageController@index`)
Checked at: `/admin/ai-usage`

Views: `packages/ahg-reports/resources/views/ai-usage/index.blade.php`

### Buttons and links

- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Trust and Transparency Console (`/admin/trust-console`) : does what it says; result checked (opens the right page/record)

## S2. Catalogue growth report

Route: `GET admin/catalogue-growth` (`CatalogueGrowthController@index`)
Checked at: `/admin/catalogue-growth`

Views: `packages/ahg-reports/resources/views/catalogue-growth/index.blade.php`

### Buttons and links

- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Trust and Transparency Console (`/admin/trust-console`) : does what it says; result checked (opens the right page/record)
- [ ] Data-quality report (`/admin/data-quality`) : does what it says; result checked (opens the right page/record)
- [ ] AI usage report (`/admin/ai-usage`) : does what it says; result checked (opens the right page/record)

## S3. Collection data-quality report

Route: `GET admin/data-quality` (`DataQualityController@index`)
Checked at: `/admin/data-quality`

Views: `packages/ahg-reports/resources/views/data-quality/index.blade.php`

### Buttons and links

- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)

## S4. North Star Cockpit

Route: `GET admin/north-stars` (`NorthStarCockpitController@index`)
Checked at: `/admin/north-stars`

Views: `packages/ahg-reports/resources/views/north-star-cockpit/index.blade.php`

### Buttons and links

- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Open (`/explore`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/ask-the-collection`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/discoveries`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/reconstructions`) : does what it says; result checked (opens the right page/record)
- [ ] Not available x2 (`button`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Open (`/verify`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/displaced-heritage`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/race-against-loss`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/api/v1/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/help/system-map`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/record/title-of-object/translate`) : does what it says; result checked (opens the right page/record)

## S5. Preservation health report

Route: `GET admin/preservation-health` (`PreservationHealthController@index`)
Checked at: `/admin/preservation-health`

Views: `packages/ahg-reports/resources/views/preservation-health/index.blade.php`

### Buttons and links

- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Fixity dashboard (`/admin/fixity`) : does what it says; result checked (opens the right page/record)
- [ ] Preservation maturity (`/admin/preservation-maturity`) : does what it says; result checked (opens the right page/record)
- [ ] Format identification log (`/admin/preservation/formats`) : does what it says; result checked (opens the right page/record)
- [ ] Virus-scan log (`/admin/preservation/virus-scan`) : does what it says; result checked (opens the right page/record)
- [ ] Trust and Transparency Console (`/admin/trust-console`) : does what it says; result checked (opens the right page/record)
- [ ] Open dashboard (`/admin/fixity`) : does what it says; result checked (opens the right page/record)
- [ ] Open log (`/admin/preservation/formats`) : does what it says; result checked (opens the right page/record)
- [ ] Open log (`/admin/preservation/virus-scan`) : does what it says; result checked (opens the right page/record)
- [ ] Open event log (`/admin/preservation/events`) : does what it says; result checked (opens the right page/record)

## S6. Central Dashboard

Route: `GET admin/reports` (`ReportController@dashboard`)
Checked at: `/admin/reports`

Views: `packages/ahg-reports/resources/views/dashboard.blade.php`

### Buttons and links

- [ ] Report Builder (`/admin/report-builder`) : does what it says; result checked (opens the right page/record)
- [ ] AI Condition (`/admin/ai/condition/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Dashboard (`/admin/ai/condition/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Approval Workflow (`/workflow`) : does what it says; result checked (opens the right page/record)
- [ ] Workflow Dashboard (`/workflow`) : does what it says; result checked (opens the right page/record)
- [ ] Audit (`/admin/audit/statistics`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Statistics (`/admin/audit/statistics`) : does what it says; result checked (opens the right page/record)
- [ ] Backup (`/admin/backup`) : does what it says; result checked (returns without saving)
- [ ] Backup Dashboard (`/admin/backup`) : does what it says; result checked (returns without saving)
- [ ] CDPA Data Protection (`/admin/cdpa`) : does what it says; result checked (opens the right page/record)
- [ ] CDPA Dashboard (`/admin/cdpa`) : does what it says; result checked (opens the right page/record)
- [ ] Condition (`/admin/condition`) : does what it says; result checked (opens the right page/record)
- [ ] Condition Dashboard (`/admin/condition`) : does what it says; result checked (opens the right page/record)
- [ ] Condition sync (ConAss) x2 (`/admin/condition-sync`) : does what it says; result checked (opens the right page/record)
- [ ] DAM (`/dam/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Digital Asset Management (`/dam/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Data Migration (`/admin/data-migration`) : does what it says; result checked (opens the right page/record)
- [ ] Migration Dashboard (`/admin/data-migration`) : does what it says; result checked (opens the right page/record)
- [ ] Dedupe (`/admin/dedupe`) : does what it says; result checked (opens the right page/record)
- [ ] Dedupe Dashboard (`/admin/dedupe`) : does what it says; result checked (opens the right page/record)
- [ ] Run Scan (`/admin/dedupe`) : does what it says; result checked (opens the right page/record)
- [ ] DOI Management (`/admin/doi`) : does what it says; result checked (opens the right page/record)
- [ ] DOI Dashboard (`/admin/doi`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Mint (`/admin/doi`) : does what it says; result checked (opens the right page/record)
- [ ] Donor Management x2 (`/donor/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Donor Agreements (`/donor/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Donor Dashboard (`/donor/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Form Templates (`/admin/formTemplates`) : does what it says; result checked (opens the right page/record)
- [ ] Forms Dashboard (`/admin/formTemplates`) : does what it says; result checked (opens the right page/record)
- [ ] Gallery x2 (`/gallery/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Heritage Accounting (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] GRAP 103 / Heritage Accounting (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Heritage Management (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] IPSAS Heritage Assets (`/ipsas`) : does what it says; result checked (opens the right page/record)
- [ ] IPSAS Dashboard (`/ipsas`) : does what it says; result checked (opens the right page/record)
- [ ] Library x2 (`/library-manage/index`) : does what it says; result checked (opens the right page/record)
- [ ] Marketplace (`/admin/marketplace/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Dashboard (`/admin/marketplace/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Museum x2 (`/museum/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] NAZ Archives (`/admin/naz`) : does what it says; result checked (opens the right page/record)
- [ ] NAZ Dashboard (`/admin/naz`) : does what it says; result checked (opens the right page/record)
- [ ] NMMZ Monuments (`/nmmz`) : does what it says; result checked (opens the right page/record)
- [ ] NMMZ Dashboard (`/nmmz`) : does what it says; result checked (opens the right page/record)
- [ ] Preservation (`/admin/preservation`) : does what it says; result checked (opens the right page/record)
- [ ] Preservation Dashboard (`/admin/preservation`) : does what it says; result checked (opens the right page/record)
- [ ] Privacy & Data Protection (`/admin/privacy/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Privacy Dashboard (`/admin/privacy/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] RDM Dashboard (`/research/datasets/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] RDM Compliance (`/research/datasets/compliance`) : does what it says; result checked (opens the right page/record)
- [ ] Research (`/research/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Research Dashboard (`/research/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] RiC Explorer x2 (`/admin/ric/explorer`) : does what it says; result checked (opens the right page/record)
- [ ] Rights & Licensing (`/admin/rights`) : does what it says; result checked (opens the right page/record)
- [ ] Rights Dashboard (`/admin/rights`) : does what it says; result checked (opens the right page/record)
- [ ] Security & Compliance (`/admin/acl/clearances`) : does what it says; result checked (opens the right page/record)
- [ ] Security Dashboard (`/admin/acl/clearances`) : does what it says; result checked (opens the right page/record)
- [ ] Clearance Report (`/admin/acl/clearances`) : does what it says; result checked (opens the right page/record)
- [ ] Collections Procedure Workflow (`/admin/spectrum/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Collections Procedure Dashboard (`/admin/spectrum/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Vendor Management (`/admin/vendor`) : does what it says; result checked (opens the right page/record)
- [ ] Vendor Dashboard (`/admin/vendor`) : does what it says; result checked (opens the right page/record)
- [ ] AHG Settings (`/admin/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Levels of Description (`/admin/ahgSettings/levels`) : does what it says; result checked (opens the right page/record)
- [ ] Archival Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] CSV Export (`/admin/reports/descriptions?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Authority Records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Physical Storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial Analysis Export (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] Collections Health (`/admin/reports/collections-health`) : does what it says; result checked (opens the right page/record)
- [ ] Gallery Reports (`/gallery-reports`) : does what it says; result checked (opens the right page/record)
- [ ] Library Reports (`/library-manage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] DAM Reports (`/dam/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Museum Reports (`/museum/reports`) : does what it says; result checked (opens the right page/record)
- [ ] 3D Object Reports (`/admin/iiif-3d-reports`) : does what it says; result checked (opens the right page/record)
- [ ] Collections Procedure Reports (`/admin/spectrum/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Exhibitions (`/museum/exhibitions`) : does what it says; result checked (opens the right page/record)
- [ ] GRAP 103 National Treasury Report (`/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Museum Procedure History Export (`/admin/spectrum/export`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] EAD 2002 Export (`/export/ead`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Metadata Export Hub (`/admin/metadata-export/index`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] EAC-CPF 2.0 (`/admin/metadata-export/preview?format=eac2`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] EAC-F (Functions) (`/admin/metadata-export/preview?format=eac-f`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] EAG 3.0 (Repositories) (`/admin/metadata-export/preview?format=eag`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Bulk Metadata Export (`/admin/metadata-export/bulk`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] My Tasks (`/workflow/my-tasks`) : does what it says; result checked (opens the right page/record)
- [ ] Task Pool (`/workflow/pool`) : does what it says; result checked (opens the right page/record)
- [ ] Workflow History (`/workflow/history`) : does what it says; result checked (opens the right page/record)
- [ ] Configure Workflows (`/workflow/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Gate Rules (`/workflow/admin/gates`) : does what it says; result checked (opens the right page/record)
- [ ] My Museum Procedure Tasks (`/admin/spectrum/my-tasks`) : does what it says; result checked (opens the right page/record)
- [ ] Workflow Configurations (`/admin/spectrum/workflow`) : does what it says; result checked (opens the right page/record)
- [ ] Notifications (`/admin/spectrum/notifications`) : does what it says; result checked (opens the right page/record)
- [ ] Item controls x7 (e.g. "Research & Access", "Security, Compliance & Rights") (`data-bs-toggle=collapse data-bs-target=#collapse-research`) : does what it says; result checked (section expands and collapses)
- [ ] Projects (`/research/projects`) : does what it says; result checked (opens the right page/record)
- [ ] Evidence Sets (`/research/collections`) : does what it says; result checked (opens the right page/record)
- [ ] Research Journal (`/research/journal`) : does what it says; result checked (opens the right page/record)
- [ ] Research Reports (`/research/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Bibliographies (`/research/bibliographies`) : does what it says; result checked (opens the right page/record)
- [ ] Annotation Studio (`/research/annotations`) : does what it says; result checked (opens the right page/record)
- [ ] Saved Searches (`/research/savedSearches`) : does what it says; result checked (opens the right page/record)
- [ ] Validation Queue (`/research/validationQueue`) : does what it says; result checked (opens the right page/record)
- [ ] Entity Resolution (`/research/entity-resolution`) : does what it says; result checked (opens the right page/record)
- [ ] ODRL Policies (`/research/odrl-policies`) : does what it says; result checked (opens the right page/record)
- [ ] Document Templates (`/research/document-templates`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Researchers (`/research/admin/researchers`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Bookings (`/research/admin/bookings`) : does what it says; result checked (opens the right page/record)
- [ ] Reading Rooms (`/research/rooms`) : does what it says; result checked (opens the right page/record)
- [ ] Reproduction Requests (`/research/reproductions`) : does what it says; result checked (opens the right page/record)
- [ ] Statistics (`/research/admin/statistics`) : does what it says; result checked (opens the right page/record)
- [ ] Pending Requests (`/admin/acl/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Request History (`/admin/acl/access-requests?status=all`) : does what it says; result checked (opens the right page/record)
- [ ] Approvers (`/admin/acl/approvers`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Log (`/admin/audit`) : does what it says; result checked (opens the right page/record)
- [ ] Export Audit Log (`/admin/audit/export`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] ROPA (`/admin/privacy/ropa-list`) : does what it says; result checked (opens the right page/record)
- [ ] DSAR Requests (`/admin/privacy/dsar-list`) : does what it says; result checked (opens the right page/record)
- [ ] Breach Register (`/admin/privacy/breach-list`) : does what it says; result checked (opens the right page/record)
- [ ] PAIA Requests (`/admin/privacy/paia-list`) : does what it says; result checked (opens the right page/record)
- [ ] Privacy Officers (`/admin/privacy/officer-list`) : does what it says; result checked (opens the right page/record)
- [ ] Template Library (`/admin/privacy/config`) : does what it says; result checked (opens the right page/record)
- [ ] Risk Assessment (`/admin/condition/risk`) : does what it says; result checked (opens the right page/record)
- [ ] Condition Templates (`/condition/templates`) : does what it says; result checked (opens the right page/record)
- [ ] New AI Assessment (`/admin/ai/condition/assess`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Manual Assessment (`/admin/ai/condition/manual`) : does what it says; result checked (opens the right page/record)
- [ ] Bulk Scan not available (`/admin/ai/condition/bulk`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assessments (`/admin/ai/condition/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Model Training (`/admin/ai/condition/training`) : does what it says; result checked (opens the right page/record)
- [ ] Settings & API Clients (`/admin/ahgSettings/aiCondition`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Rights Assignment (`/admin/rights/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Apply Embargo (`/admin/rights/batch?type=embargo`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Rights (`/admin/rights/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Export Rights Report (`/admin/rights/export`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Active Embargoes (`/admin/rights/embargo`) : does what it says; result checked (opens the right page/record)
- [ ] Expiring Soon (`/admin/rights/expiring`) : does what it says; result checked (opens the right page/record)
- [ ] Rights Statements (`/admin/rights/statements`) : does what it says; result checked (opens the right page/record)
- [ ] Creative Commons (`/admin/rights/creative-commons`) : does what it says; result checked (opens the right page/record)
- [ ] TK Labels (`/admin/rights/tk-labels`) : does what it says; result checked (print view opens with the right records)
- [ ] Rights Holders (`/rightsholder/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Vendors (`/admin/vendor/list`) : does what it says; result checked (opens the right page/record)
- [ ] Add Vendor (`/admin/vendor/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Transactions (`/admin/vendor/transactions/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Service Types (`/admin/vendor/service-types`) : does what it says; result checked (opens the right page/record)
- [ ] Donor Agreements (`/donor/agreements`) : does what it says; result checked (opens the right page/record)
- [ ] All Listings (`/admin/marketplace/listings`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Marketplace (`/marketplace/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Sellers (`/admin/marketplace/sellers`) : does what it says; result checked (opens the right page/record)
- [ ] Active Auctions (`/marketplace/auction-browse`) : does what it says; result checked (opens the right page/record)
- [ ] All Transactions (`/admin/marketplace/transactions`) : does what it says; result checked (opens the right page/record)
- [ ] Pending Payouts (`/admin/marketplace/payouts`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Payouts (`/admin/marketplace/payouts`) : does what it says; result checked (opens the right page/record)
- [ ] Revenue Reports (`/admin/marketplace/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Shop Orders (`/admin/orders`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Templates (`/admin/formTemplates/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Create Template (`/admin/formTemplates/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Assignments (`/admin/formTemplates/assignments`) : does what it says; result checked (opens the right page/record)
- [ ] Browse DOIs (`/admin/doi/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Minting Queue (`/admin/doi/queue`) : does what it says; result checked (opens the right page/record)
- [ ] DataCite Config (`/admin/doi/config`) : does what it says; result checked (opens the right page/record)
- [ ] RiC Dashboard (`/admin/ric`) : does what it says; result checked (opens the right page/record)
- [ ] Sync Status (`/admin/ric/sync-status`) : does what it says; result checked (opens the right page/record)
- [ ] Import Data (`/admin/data-migration/upload`) : does what it says; result checked (opens the right page/record)
- [ ] Export Data (`/admin/data-migration/batch-export`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Migration History (`/admin/data-migration/jobs`) : does what it says; result checked (opens the right page/record)
- [ ] Ingest Dashboard (`/ingest`) : does what it says; result checked (opens the right page/record)
- [ ] Scan Dashboard (`/admin/scan`) : does what it says; result checked (opens the right page/record)
- [ ] New Watched Folder (`/admin/scan/folders/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Watched Folders (`/admin/scan/folders`) : does what it says; result checked (opens the right page/record)
- [ ] Scan Inbox (`/admin/scan/inbox`) : does what it says; result checked (opens the right page/record)
- [ ] 4,309 PREMIS events (`/admin/preservation/events`) : does what it says; result checked (opens the right page/record)
- [ ] PREMIS Events (`/admin/preservation/events`) : does what it says; result checked (opens the right page/record)
- [ ] 45 with checksums (`/admin/preservation/fixity-log`) : does what it says; result checked (opens the right page/record)
- [ ] Fixity Verification (`/admin/preservation/fixity-log`) : does what it says; result checked (opens the right page/record)
- [ ] Failed Checks (`/admin/preservation/fixity-log?status=failed`) : does what it says; result checked (opens the right page/record)
- [ ] Restore (`/admin/restore`) : does what it says; result checked (opens the right page/record)
- [ ] Background Jobs (`/admin/jobs`) : does what it says; result checked (returns without saving)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Duplicates (`/admin/dedupe/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Detection Rules (`/admin/dedupe/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Reports (`/admin/dedupe/report`) : does what it says; result checked (opens the right page/record)
- [ ] New Merge Job (`/admin/preservation/tiffpdfmerge`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Browse Merge Jobs (`/admin/preservation/tiffpdfmerge/browse`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Preservation Reports (`/admin/preservation/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Missing Checksums (`/admin/preservation/reports?type=missing`) : does what it says; result checked (opens the right page/record)
- [ ] Stale Verification (`/admin/preservation/reports?type=stale`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Formats (`/admin/preservation/formats`) : does what it says; result checked (opens the right page/record)
- [ ] At-Risk Formats (`/admin/preservation/formats?risk=high`) : does what it says; result checked (opens the right page/record)
- [ ] Preservation Policies (`/admin/preservation/policies`) : does what it says; result checked (opens the right page/record)
- [ ] Checksums & Integrity (`/reports/checksums-integrity`) : does what it says; result checked (opens the right page/record)
- [ ] PDF Merge Jobs (`/reports/checksums-integrity`) : does what it says; result checked (opens the right page/record)
- [ ] POTRAZ License (`/admin/cdpa/license`) : does what it says; result checked (opens the right page/record)
- [ ] Data Subject Requests (`/admin/cdpa/requests`) : does what it says; result checked (opens the right page/record)
- [ ] Breach Register (`/admin/cdpa/breaches`) : does what it says; result checked (opens the right page/record)
- [ ] Closure Periods (`/admin/naz/closures`) : does what it says; result checked (opens the right page/record)
- [ ] Research Permits (`/admin/naz/permits`) : does what it says; result checked (opens the right page/record)
- [ ] Records Transfers (`/admin/naz/transfers`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/ipsas/assets`) : does what it says; result checked (opens the right page/record)
- [ ] Valuations (`/ipsas/valuations`) : does what it says; result checked (opens the right page/record)
- [ ] Insurance (`/ipsas/insurance`) : does what it says; result checked (opens the right page/record)
- [ ] National Monuments (`/nmmz/monuments`) : does what it says; result checked (opens the right page/record)
- [ ] Antiquities Register (`/nmmz/antiquities`) : does what it says; result checked (opens the right page/record)
- [ ] Export Permits (`/nmmz/permits`) : does what it says; result checked (opens the right page/record)
- [ ] Archaeological Sites (`/nmmz/sites`) : does what it says; result checked (opens the right page/record)
- [ ] New Ingest (`/ingest/configure`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] CSV Template (`/ingest/template/archive`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)

## S7. Browse Accession Report

Route: `GET admin/reports/accessions` (`ReportController@accessions`)
Checked at: `/admin/reports/accessions`

Views: `packages/ahg-reports/resources/views/report-accessions.blade.php`, `packages/ahg-reports/resources/views/_pagination.blade.php`

Forms:

- form 0: `GET /admin/reports/accessions` -> `ReportController@accessions` (filter)

### Fields

**Filter options**

- [ ] Date start (`dateStart`, date) : applies | clears | combined
- [ ] Date end (`dateEnd`, date) : applies | clears | combined
- [ ] Date of (`dateOf`, select, options: hardcoded list (created_at, updated_at); 2 on screen) : applies | clears | combined
- [ ] Results per page (`limit`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : applies | clears | combined

### Buttons and links

- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Search (`GET /admin/reports/accessions`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Export CSV (`onclick=exportTableToCSV() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)

## S8. User Activity

Route: `GET admin/reports/activity` (`ReportController@activity`)
Checked at: `/admin/reports/activity`

Views: `packages/ahg-reports/resources/views/report-activity.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`, `packages/ahg-reports/resources/views/_pagination.blade.php`

Forms:

- form 0: `GET /admin/reports/activity` -> `ReportController@activity` (filter)

### Fields

**Filters**

- [ ] Date start (`dateStart`, date) : applies | clears | combined
- [ ] Date end (`dateEnd`, date) : applies | clears | combined
- [ ] User (`actionUser`, select, options: `$users` = $this->service->getAuditUsers(); 15 on screen) : applies | clears | combined
- [ ] Action (`userAction`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : applies | clears | combined
- [ ] Results per page (`limit`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Filter (`GET /admin/reports/activity`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Pagination / breadcrumb links x5 : move between pages and keep filters

## S9. Audit Actor / Authority Record

Route: `GET admin/reports/audit/actor` (`ReportController@auditActor`)
Checked at: `/admin/reports/audit/actor`

Views: `packages/ahg-reports/resources/views/audit-actor.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filters**

- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined
- [ ] Per Page (`limit`, select, options: hardcoded list (25, 50, 100); 3 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S10. Audit Archival Description

Route: `GET admin/reports/audit/description` (`ReportController@auditDescription`)
Checked at: `/admin/reports/audit/description`

Views: `packages/ahg-reports/resources/views/audit-archival-description.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filters**

- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined
- [ ] Per Page (`limit`, select, options: hardcoded list (25, 50, 100); 3 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Pagination / breadcrumb links x3 : move between pages and keep filters

## S11. Audit Donor

Route: `GET admin/reports/audit/donor` (`ReportController@auditDonor`)
Checked at: `/admin/reports/audit/donor`

Views: `packages/ahg-reports/resources/views/audit-donor.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filters**

- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined
- [ ] Per Page (`limit`, select, options: hardcoded list (25, 50, 100); 3 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S12. Audit Permissions

Route: `GET admin/reports/audit/permissions` (`ReportController@auditPermissions`)
Checked at: `/admin/reports/audit/permissions`

Views: `packages/ahg-reports/resources/views/audit-permissions.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filters**

- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined
- [ ] Per Page (`limit`, select, options: hardcoded list (25, 50, 100); 3 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S13. Audit Physical Storage

Route: `GET admin/reports/audit/physical-storage` (`ReportController@auditPhysicalStorage`)
Checked at: `/admin/reports/audit/physical-storage`

Views: `packages/ahg-reports/resources/views/audit-physical-storage.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filters**

- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined
- [ ] Per Page (`limit`, select, options: hardcoded list (25, 50, 100); 3 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S14. Audit Repository

Route: `GET admin/reports/audit/repository` (`ReportController@auditRepository`)
Checked at: `/admin/reports/audit/repository`

Views: `packages/ahg-reports/resources/views/audit-repository.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filters**

- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined
- [ ] Per Page (`limit`, select, options: hardcoded list (25, 50, 100); 3 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S15. Audit Taxonomy

Route: `GET admin/reports/audit/taxonomy` (`ReportController@auditTaxonomy`)
Checked at: `/admin/reports/audit/taxonomy`

Views: `packages/ahg-reports/resources/views/audit-taxonomy.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filters**

- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined
- [ ] Per Page (`limit`, select, options: hardcoded list (25, 50, 100); 3 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S16. Browse Authority Record/Actor Report

Route: `GET admin/reports/authorities` (`ReportController@authorities`)
Checked at: `/admin/reports/authorities`

Views: `packages/ahg-reports/resources/views/report-authorities.blade.php`, `packages/ahg-reports/resources/views/_pagination.blade.php`

Forms:

- form 0: `GET /admin/reports/authorities` -> `ReportController@authorities` (filter)

### Fields

**Filter options**

- [ ] Date start (`dateStart`, date) : applies | clears | combined
- [ ] Date end (`dateEnd`, date) : applies | clears | combined
- [ ] Date of (`dateOf`, select, options: hardcoded list (created_at, updated_at); 2 on screen) : applies | clears | combined
- [ ] Entity type (`entityType`, select, options: `$entityTypes` = $this->service->getEntityTypes(); 4 on screen) : applies | clears | combined
- [ ] Results per page (`limit`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : applies | clears | combined

### Buttons and links

- [ ] Search (`GET /admin/reports/authorities`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Export CSV (`onclick=exportTableToCSV() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Row links x17 (`actor/{slug}`, e.g. `/actor/bert-bates`) : each opens the right record; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x5 : move between pages and keep filters

## S17. Browse Reports

Route: `GET admin/reports/browse` (`ReportController@browse`)
Checked at: `/admin/reports/browse`

Views: `packages/ahg-reports/resources/views/browse.blade.php`

### Fields

**Reports**

- [ ] Strong Rooms: (`dropd`, select, options: `$strongrooms` = DB::table('physical_object_i18n') ->select('name') ->whereNotNull('name') ->where('name',  plus literal options Select, All; 3 on screen) (outside any form: used by script) : used by the page script (not in a form); effect visible
- [ ] Location: (`dropl`, select, options: `$locations ?? []` plus literal options Select, All; 2 on screen) (outside any form: used by script) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] Search (`/admin/reports/browse?action=search`) : does what it says; result checked (opens the right page/record)
- [ ] Strongrooms Export (`/admin/reports/browse?export=strongrooms`) : does what it says; result checked (opens the right page/record)
- [ ] Booked Out (`/physicalobject/browse?booked_out=1`) : does what it says; result checked (opens the right page/record)
- [ ] Publish (`/admin/reports/browse-publish`) : does what it says; result checked (opens the right page/record)
- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority Records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical Storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent Updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial Analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User Activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Actors (`/admin/reports/audit/actor`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Descriptions (`/admin/reports/audit/description`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Donors (`/admin/reports/audit/donor`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Permissions (`/admin/reports/audit/permissions`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Physical Storage (`/admin/reports/audit/physical-storage`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Repository (`/admin/reports/audit/repository`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Taxonomy (`/admin/reports/audit/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Report Select (`/admin/reports/select`) : does what it says; result checked (opens the right page/record)
- [ ] Generic Report (`/admin/reports/report`) : does what it says; result checked (opens the right page/record)
- [ ] Report Builder (`/admin/reports/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Access Report (`/admin/reports/report-access`) : does what it says; result checked (opens the right page/record)
- [ ] Accession Report (`/admin/reports/report-accession`) : does what it says; result checked (opens the right page/record)
- [ ] Authority Record Report (`/admin/reports/report-authority-record`) : does what it says; result checked (opens the right page/record)
- [ ] Donor Report (`/admin/reports/report-donor`) : does what it says; result checked (opens the right page/record)
- [ ] Information Object Report (`/admin/reports/report-information-object`) : does what it says; result checked (opens the right page/record)
- [ ] Physical Storage Report (`/admin/reports/report-physical-storage`) : does what it says; result checked (opens the right page/record)
- [ ] Repository Report (`/admin/reports/report-repository`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial Analysis Report (`/admin/reports/report-spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomy Audit Report (`/admin/reports/report-taxonomy-audit`) : does what it says; result checked (opens the right page/record)
- [ ] Updates Report (`/admin/reports/report-updates`) : does what it says; result checked (opens the right page/record)
- [ ] User Report (`/admin/reports/report-user`) : does what it says; result checked (opens the right page/record)

## S18. Publish Preservation

Route: `GET admin/reports/browse-publish` (`ReportController@browsePublish`)
Checked at: `/admin/reports/browse-publish`

Views: `packages/ahg-reports/resources/views/browse-publish.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Forms:

- form 0: `POST /admin/reports/browse-publish` -> `ReportController@browsePublish` (action)

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `ids[]` (input, `browse-publish.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/admin/reports/browse`) : does what it says; result checked (returns without saving)

## S19. Report Builder

Route: `GET admin/reports/builder` (`ReportBuilderController@index`)
Checked at: `/admin/reports/builder`

Views: `packages/ahg-reports/resources/views/report-builder/index.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

### Fields

**1**

- [ ] Search reports... (placeholder only, no label) (`(no name)`, text) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Create New Report (`/admin/reports/builder/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Row links x3 (`admin/reports/builder/{id}/view`, e.g. `/admin/reports/builder/4/view`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x3 (`admin/reports/builder/{id}/edit`, e.g. `/admin/reports/builder/4/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)

## S20. Report Builder

Route: `GET admin/reports/builder/archive` (`ReportBuilderController@archive`)
Checked at: `/admin/reports/builder/archive`

Same screen as S19 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/reports/builder/archive` opens the same screen as S19 : does what it says; result checked (same heading, data and controls)

## S21. Create report

Route: `GET admin/reports/builder/create` (`ReportBuilderController@create`)
Checked at: `/admin/reports/builder/create`

Views: `packages/ahg-reports/resources/views/report-builder/create.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`, `packages/ahg-reports/resources/views/report-builder/_form.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /admin/reports/builder/store` -> `ReportBuilderController@store` (create)

### Fields

**Report details**

- [ ] Report name (`name`, text, required) : C saved on create | R shown on record page
- [ ] Description (`description`, textarea) : C saved on create | R shown on record page
- [ ] Category (`category`, select, options: Dropdown Manager (`report_category`); 12 on screen) : C saved on create | R shown on record page
- [ ] Visibility (`visibility`, select, options: hardcoded list (private, shared, public); 3 on screen) : C saved on create | R shown on record page

**Data source**

- [ ] What should the report list? (`data_source`, select, required, options: `$sources` = array_keys(ReportSourceRegistry::options()); 7 on screen) : C saved on create | R shown on record page

**Columns - Gallery artworks**

- [ ] Order of Identifier (`def[gallery_artwork][position][identifier]`, number) : C saved on create | R shown on record page
- [ ] Identifier (`def[gallery_artwork][columns][]`, checkbox, choices: Identifier, Title, Artist, Date, Work type, Medium, Dimensions, Credit line, Location, Condition) : C saved on create | R shown on record page
- [ ] Order of Title (`def[gallery_artwork][position][title]`, number) : C saved on create | R shown on record page
- [ ] Order of Artist (`def[gallery_artwork][position][artist]`, number) : C saved on create | R shown on record page
- [ ] Order of Date (`def[gallery_artwork][position][date]`, number) : C saved on create | R shown on record page
- [ ] Order of Work type (`def[gallery_artwork][position][work_type]`, number) : C saved on create | R shown on record page
- [ ] Order of Medium (`def[gallery_artwork][position][medium]`, number) : C saved on create | R shown on record page
- [ ] Order of Dimensions (`def[gallery_artwork][position][dimensions]`, number) : C saved on create | R shown on record page
- [ ] Order of Credit line (`def[gallery_artwork][position][credit_line]`, number) : C saved on create | R shown on record page
- [ ] Order of Location (`def[gallery_artwork][position][location]`, number) : C saved on create | R shown on record page
- [ ] Order of Condition (`def[gallery_artwork][position][condition]`, number) : C saved on create | R shown on record page
- [ ] Order of Current value (`def[gallery_artwork][position][value]`, number) : C saved on create | R shown on record page
- [ ] Order of Currency (`def[gallery_artwork][position][currency]`, number) : C saved on create | R shown on record page
- [ ] Order of Valuation type (`def[gallery_artwork][position][valuation_type]`, number) : C saved on create | R shown on record page
- [ ] Order of Valuation date (`def[gallery_artwork][position][valuation_date]`, number) : C saved on create | R shown on record page
- [ ] Order of Valuer (`def[gallery_artwork][position][valuer]`, number) : C saved on create | R shown on record page
- [ ] Order of Publication status (`def[gallery_artwork][position][publication_status]`, number) : C saved on create | R shown on record page
- [ ] Order of Link (`def[gallery_artwork][position][url]`, number) : C saved on create | R shown on record page
- [ ] Order of Created (`def[gallery_artwork][position][created]`, number) : C saved on create | R shown on record page
- [ ] Order of Updated (`def[gallery_artwork][position][updated]`, number) : C saved on create | R shown on record page
- [ ] Order of Internal ID (`def[gallery_artwork][position][id]`, number) : C saved on create | R shown on record page

**Filters Optional**

- [ ] Filter column (`def[gallery_artwork][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : C saved on create | R shown on record page
- [ ] Filter condition (`def[gallery_artwork][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) : C saved on create | R shown on record page
- [ ] Filter value (`def[gallery_artwork][filters][0][value]`, text) : C saved on create | R shown on record page
- [ ] Filter column (`def[gallery_artwork][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : C saved on create | R shown on record page
- [ ] Filter condition (`def[gallery_artwork][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) : C saved on create | R shown on record page
- [ ] Filter value (`def[gallery_artwork][filters][1][value]`, text) : C saved on create | R shown on record page
- [ ] Filter column (`def[gallery_artwork][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : C saved on create | R shown on record page
- [ ] Filter condition (`def[gallery_artwork][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) : C saved on create | R shown on record page
- [ ] Filter value (`def[gallery_artwork][filters][2][value]`, text) : C saved on create | R shown on record page
- [ ] Filter column (`def[museum_object][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[museum_object][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[museum_object][filters][0][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[museum_object][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[museum_object][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[museum_object][filters][1][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[museum_object][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[museum_object][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[museum_object][filters][2][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[archival_description][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[archival_description][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[archival_description][filters][0][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[archival_description][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[archival_description][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[archival_description][filters][1][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[archival_description][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[archival_description][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[archival_description][filters][2][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[accession][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[accession][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[accession][filters][0][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[accession][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[accession][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[accession][filters][1][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[accession][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[accession][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[accession][filters][2][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[loan][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[loan][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[loan][filters][0][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[loan][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[loan][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[loan][filters][1][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[loan][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[loan][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[loan][filters][2][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[valuation][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[valuation][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[valuation][filters][0][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[valuation][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[valuation][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[valuation][filters][1][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[valuation][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[valuation][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[valuation][filters][2][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[exhibition][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[exhibition][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[exhibition][filters][0][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[exhibition][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[exhibition][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[exhibition][filters][1][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter column (`def[exhibition][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter condition (`def[exhibition][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Filter value (`def[exhibition][filters][2][value]`, text) [hidden until shown by script] : C saved on create | R shown on record page

**Sort Optional**

- [ ] Sort by (`def[gallery_artwork][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : C saved on create | R shown on record page
- [ ] Sort direction (`def[gallery_artwork][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) : C saved on create | R shown on record page
- [ ] Sort by (`def[gallery_artwork][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : C saved on create | R shown on record page
- [ ] Sort direction (`def[gallery_artwork][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) : C saved on create | R shown on record page
- [ ] Sort by (`def[gallery_artwork][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : C saved on create | R shown on record page
- [ ] Sort direction (`def[gallery_artwork][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) : C saved on create | R shown on record page
- [ ] Sort by (`def[museum_object][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[museum_object][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[museum_object][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[museum_object][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[museum_object][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[museum_object][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[archival_description][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[archival_description][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[archival_description][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[archival_description][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[archival_description][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[archival_description][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[accession][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[accession][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[accession][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[accession][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[accession][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[accession][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[loan][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[loan][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[loan][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[loan][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[loan][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[loan][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[valuation][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[valuation][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[valuation][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[valuation][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[valuation][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[valuation][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[exhibition][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[exhibition][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[exhibition][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[exhibition][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort by (`def[exhibition][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Sort direction (`def[exhibition][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : C saved on create | R shown on record page

**Columns - Museum objects**

- [ ] Order of Identifier (`def[museum_object][position][identifier]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Identifier (`def[museum_object][columns][]`, checkbox, choices: Identifier, Title, Object name, Classification, Maker, Date, Materials, Techniques, Dimensions, Culture or group) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Title (`def[museum_object][position][title]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Object name (`def[museum_object][position][object_name]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Classification (`def[museum_object][position][classification]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Maker (`def[museum_object][position][maker]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Date (`def[museum_object][position][date]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Materials (`def[museum_object][position][materials]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Techniques (`def[museum_object][position][techniques]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Dimensions (`def[museum_object][position][dimensions]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Culture or group (`def[museum_object][position][culture]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Period or style (`def[museum_object][position][period]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Provenance (`def[museum_object][position][provenance]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Condition (`def[museum_object][position][condition]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Location (`def[museum_object][position][location]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Credit line (`def[museum_object][position][credit_line]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Legal status (`def[museum_object][position][legal_status]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Publication status (`def[museum_object][position][publication_status]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Link (`def[museum_object][position][url]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Created (`def[museum_object][position][created]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Updated (`def[museum_object][position][updated]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Internal ID (`def[museum_object][position][id]`, number) [hidden until shown by script] : C saved on create | R shown on record page

**Columns - Archival descriptions**

- [ ] Order of Identifier (`def[archival_description][position][identifier]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Identifier (`def[archival_description][columns][]`, checkbox, choices: Identifier, Title, Level of description, Repository, Dates of creation, Extent and medium, Scope and content, Conditions of access, Publication status, Link) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Title (`def[archival_description][position][title]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Level of description (`def[archival_description][position][level]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Repository (`def[archival_description][position][repository]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Dates of creation (`def[archival_description][position][dates]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Extent and medium (`def[archival_description][position][extent]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Scope and content (`def[archival_description][position][scope]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Conditions of access (`def[archival_description][position][access_conditions]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Publication status (`def[archival_description][position][publication_status]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Link (`def[archival_description][position][url]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Created (`def[archival_description][position][created]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Updated (`def[archival_description][position][updated]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Internal ID (`def[archival_description][position][id]`, number) [hidden until shown by script] : C saved on create | R shown on record page

**Columns - Accessions**

- [ ] Order of Accession number (`def[accession][position][identifier]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Accession number (`def[accession][columns][]`, checkbox, choices: Accession number, Title, Accession date, Acquisition type, Resource type, Processing status, Processing priority, Source of acquisition, Received extent, Scope and content) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Title (`def[accession][position][title]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Accession date (`def[accession][position][date]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Acquisition type (`def[accession][position][acquisition_type]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Resource type (`def[accession][position][resource_type]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Processing status (`def[accession][position][processing_status]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Processing priority (`def[accession][position][processing_priority]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Source of acquisition (`def[accession][position][source]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Received extent (`def[accession][position][extent]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Scope and content (`def[accession][position][scope]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Location information (`def[accession][position][location]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Created (`def[accession][position][created]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Updated (`def[accession][position][updated]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Internal ID (`def[accession][position][id]`, number) [hidden until shown by script] : C saved on create | R shown on record page

**Columns - Loans**

- [ ] Order of Loan number (`def[loan][position][loan_number]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Loan number (`def[loan][columns][]`, checkbox, choices: Loan number, Direction, Sector, Title, Partner institution, Partner contact, Purpose, Status, Request date, Start date) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Direction (`def[loan][position][loan_type]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Sector (`def[loan][position][sector]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Title (`def[loan][position][title]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Partner institution (`def[loan][position][partner]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Partner contact (`def[loan][position][contact]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Purpose (`def[loan][position][purpose]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Status (`def[loan][position][status]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Request date (`def[loan][position][request_date]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Start date (`def[loan][position][start_date]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of End date (`def[loan][position][end_date]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Return date (`def[loan][position][return_date]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Insurance value (`def[loan][position][insurance_value]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Insurance currency (`def[loan][position][insurance_currency]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Loan fee (`def[loan][position][loan_fee]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Objects (`def[loan][position][object_count]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Object titles (`def[loan][position][objects]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Exhibition (`def[loan][position][exhibition]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Created (`def[loan][position][created]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Internal ID (`def[loan][position][id]`, number) [hidden until shown by script] : C saved on create | R shown on record page

**Columns - Valuations**

- [ ] Order of Object identifier (`def[valuation][position][identifier]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Object identifier (`def[valuation][columns][]`, checkbox, choices: Object identifier, Object title, Artist or maker, Valuation type, Value, Currency, Valuation date, Valid until, Valuer, Valuer organisation) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Object title (`def[valuation][position][title]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Artist or maker (`def[valuation][position][artist]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Valuation type (`def[valuation][position][valuation_type]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Value (`def[valuation][position][value]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Currency (`def[valuation][position][currency]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Valuation date (`def[valuation][position][valuation_date]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Valid until (`def[valuation][position][valid_until]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Valuer (`def[valuation][position][valuer]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Valuer organisation (`def[valuation][position][organisation]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Current (`def[valuation][position][current]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Methodology (`def[valuation][position][methodology]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Notes (`def[valuation][position][notes]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Created (`def[valuation][position][created]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Internal ID (`def[valuation][position][id]`, number) [hidden until shown by script] : C saved on create | R shown on record page

**Columns - Exhibitions**

- [ ] Order of Title (`def[exhibition][position][title]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Title (`def[exhibition][columns][]`, checkbox, choices: Title, Subtitle, Type, Status, Opening date, Closing date, Venue, City, Objects, Expected visitors) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Subtitle (`def[exhibition][position][subtitle]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Type (`def[exhibition][position][type]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Status (`def[exhibition][position][status]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Opening date (`def[exhibition][position][opening_date]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Closing date (`def[exhibition][position][closing_date]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Venue (`def[exhibition][position][venue]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of City (`def[exhibition][position][city]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Objects (`def[exhibition][position][object_count]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Expected visitors (`def[exhibition][position][expected_visitors]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Actual visitors (`def[exhibition][position][actual_visitors]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Budget (`def[exhibition][position][budget]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Budget currency (`def[exhibition][position][budget_currency]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Actual cost (`def[exhibition][position][actual_cost]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Insurance value (`def[exhibition][position][insurance_value]`, number) [hidden until shown by script] : C saved on create | R shown on record page
- [ ] Order of Internal ID (`def[exhibition][position][id]`, number) [hidden until shown by script] : C saved on create | R shown on record page

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/admin/reports/builder`) : does what it says; result checked (returns without saving)
- [ ] Save report (`POST /admin/reports/builder/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/admin/reports/builder`) : does what it says; result checked (returns without saving)

## S22. Edit report

Route: `GET admin/reports/builder/template/{id}/edit` (`ReportBuilderController@editTemplate`)
Checked at: `/admin/reports/builder/template/4/edit`

Forms:

- form 0: `PUT /admin/reports/builder/4` -> `ReportBuilderController@update` (edit)

### Fields

**Report details**

- [ ] Report name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Category (`category`, select, options: not traced: built in a shared partial, component or script; 12 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Visibility (`visibility`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Data source**

- [ ] What should the report list? (`data_source`, select, required, options: not traced: built in a shared partial, component or script; 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it

**Columns - Gallery artworks**

- [ ] Order of Identifier (`def[gallery_artwork][position][identifier]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Identifier (`def[gallery_artwork][columns][]`, checkbox, choices: Identifier, Title, Artist, Date, Work type, Medium, Dimensions, Credit line, Location, Condition) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Order of Title (`def[gallery_artwork][position][title]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Artist (`def[gallery_artwork][position][artist]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Date (`def[gallery_artwork][position][date]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Work type (`def[gallery_artwork][position][work_type]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Medium (`def[gallery_artwork][position][medium]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Dimensions (`def[gallery_artwork][position][dimensions]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Credit line (`def[gallery_artwork][position][credit_line]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Location (`def[gallery_artwork][position][location]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Condition (`def[gallery_artwork][position][condition]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Current value (`def[gallery_artwork][position][value]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Currency (`def[gallery_artwork][position][currency]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Valuation type (`def[gallery_artwork][position][valuation_type]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Valuation date (`def[gallery_artwork][position][valuation_date]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Valuer (`def[gallery_artwork][position][valuer]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Publication status (`def[gallery_artwork][position][publication_status]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Link (`def[gallery_artwork][position][url]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Created (`def[gallery_artwork][position][created]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Updated (`def[gallery_artwork][position][updated]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Internal ID (`def[gallery_artwork][position][id]`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Filters Optional**

- [ ] Filter column (`def[gallery_artwork][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[gallery_artwork][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[gallery_artwork][filters][0][value]`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[gallery_artwork][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[gallery_artwork][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[gallery_artwork][filters][1][value]`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[gallery_artwork][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[gallery_artwork][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[gallery_artwork][filters][2][value]`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[museum_object][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[museum_object][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[museum_object][filters][0][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[museum_object][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[museum_object][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[museum_object][filters][1][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[museum_object][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[museum_object][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[museum_object][filters][2][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[archival_description][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[archival_description][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[archival_description][filters][0][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[archival_description][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[archival_description][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[archival_description][filters][1][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[archival_description][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[archival_description][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[archival_description][filters][2][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[accession][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[accession][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[accession][filters][0][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[accession][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[accession][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[accession][filters][1][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[accession][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[accession][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[accession][filters][2][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[loan][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[loan][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[loan][filters][0][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[loan][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[loan][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[loan][filters][1][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[loan][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[loan][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[loan][filters][2][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[valuation][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[valuation][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[valuation][filters][0][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[valuation][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[valuation][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[valuation][filters][1][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[valuation][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[valuation][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[valuation][filters][2][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[exhibition][filters][0][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[exhibition][filters][0][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[exhibition][filters][0][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[exhibition][filters][1][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[exhibition][filters][1][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[exhibition][filters][1][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter column (`def[exhibition][filters][2][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter condition (`def[exhibition][filters][2][operator]`, select, options: not traced: built in a shared partial, component or script; 10 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Filter value (`def[exhibition][filters][2][value]`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Sort Optional**

- [ ] Sort by (`def[gallery_artwork][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[gallery_artwork][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[gallery_artwork][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[gallery_artwork][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[gallery_artwork][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[gallery_artwork][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[museum_object][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[museum_object][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[museum_object][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[museum_object][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[museum_object][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 22 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[museum_object][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[archival_description][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[archival_description][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[archival_description][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[archival_description][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[archival_description][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 14 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[archival_description][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[accession][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[accession][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[accession][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[accession][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[accession][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 15 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[accession][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[loan][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[loan][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[loan][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[loan][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[loan][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 21 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[loan][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[valuation][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[valuation][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[valuation][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[valuation][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[valuation][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 16 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[valuation][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[exhibition][sort][0][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[exhibition][sort][0][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[exhibition][sort][1][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[exhibition][sort][1][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort by (`def[exhibition][sort][2][column]`, select, options: not traced: built in a shared partial, component or script; 17 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort direction (`def[exhibition][sort][2][dir]`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Columns - Museum objects**

- [ ] Order of Identifier (`def[museum_object][position][identifier]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Identifier (`def[museum_object][columns][]`, checkbox, choices: Identifier, Title, Object name, Classification, Maker, Date, Materials, Techniques, Dimensions, Culture or group) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Order of Title (`def[museum_object][position][title]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Object name (`def[museum_object][position][object_name]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Classification (`def[museum_object][position][classification]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Maker (`def[museum_object][position][maker]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Date (`def[museum_object][position][date]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Materials (`def[museum_object][position][materials]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Techniques (`def[museum_object][position][techniques]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Dimensions (`def[museum_object][position][dimensions]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Culture or group (`def[museum_object][position][culture]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Period or style (`def[museum_object][position][period]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Provenance (`def[museum_object][position][provenance]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Condition (`def[museum_object][position][condition]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Location (`def[museum_object][position][location]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Credit line (`def[museum_object][position][credit_line]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Legal status (`def[museum_object][position][legal_status]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Publication status (`def[museum_object][position][publication_status]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Link (`def[museum_object][position][url]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Created (`def[museum_object][position][created]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Updated (`def[museum_object][position][updated]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Internal ID (`def[museum_object][position][id]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Columns - Archival descriptions**

- [ ] Order of Identifier (`def[archival_description][position][identifier]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Identifier (`def[archival_description][columns][]`, checkbox, choices: Identifier, Title, Level of description, Repository, Dates of creation, Extent and medium, Scope and content, Conditions of access, Publication status, Link) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Order of Title (`def[archival_description][position][title]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Level of description (`def[archival_description][position][level]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Repository (`def[archival_description][position][repository]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Dates of creation (`def[archival_description][position][dates]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Extent and medium (`def[archival_description][position][extent]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Scope and content (`def[archival_description][position][scope]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Conditions of access (`def[archival_description][position][access_conditions]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Publication status (`def[archival_description][position][publication_status]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Link (`def[archival_description][position][url]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Created (`def[archival_description][position][created]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Updated (`def[archival_description][position][updated]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Internal ID (`def[archival_description][position][id]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Columns - Accessions**

- [ ] Order of Accession number (`def[accession][position][identifier]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Accession number (`def[accession][columns][]`, checkbox, choices: Accession number, Title, Accession date, Acquisition type, Resource type, Processing status, Processing priority, Source of acquisition, Received extent, Scope and content) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Order of Title (`def[accession][position][title]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Accession date (`def[accession][position][date]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Acquisition type (`def[accession][position][acquisition_type]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Resource type (`def[accession][position][resource_type]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Processing status (`def[accession][position][processing_status]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Processing priority (`def[accession][position][processing_priority]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Source of acquisition (`def[accession][position][source]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Received extent (`def[accession][position][extent]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Scope and content (`def[accession][position][scope]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Location information (`def[accession][position][location]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Created (`def[accession][position][created]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Updated (`def[accession][position][updated]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Internal ID (`def[accession][position][id]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Columns - Loans**

- [ ] Order of Loan number (`def[loan][position][loan_number]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Loan number (`def[loan][columns][]`, checkbox, choices: Loan number, Direction, Sector, Title, Partner institution, Partner contact, Purpose, Status, Request date, Start date) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Order of Direction (`def[loan][position][loan_type]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Sector (`def[loan][position][sector]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Title (`def[loan][position][title]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Partner institution (`def[loan][position][partner]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Partner contact (`def[loan][position][contact]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Purpose (`def[loan][position][purpose]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Status (`def[loan][position][status]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Request date (`def[loan][position][request_date]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Start date (`def[loan][position][start_date]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of End date (`def[loan][position][end_date]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Return date (`def[loan][position][return_date]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Insurance value (`def[loan][position][insurance_value]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Insurance currency (`def[loan][position][insurance_currency]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Loan fee (`def[loan][position][loan_fee]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Objects (`def[loan][position][object_count]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Object titles (`def[loan][position][objects]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Exhibition (`def[loan][position][exhibition]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Created (`def[loan][position][created]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Internal ID (`def[loan][position][id]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Columns - Valuations**

- [ ] Order of Object identifier (`def[valuation][position][identifier]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Object identifier (`def[valuation][columns][]`, checkbox, choices: Object identifier, Object title, Artist or maker, Valuation type, Value, Currency, Valuation date, Valid until, Valuer, Valuer organisation) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Order of Object title (`def[valuation][position][title]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Artist or maker (`def[valuation][position][artist]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Valuation type (`def[valuation][position][valuation_type]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Value (`def[valuation][position][value]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Currency (`def[valuation][position][currency]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Valuation date (`def[valuation][position][valuation_date]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Valid until (`def[valuation][position][valid_until]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Valuer (`def[valuation][position][valuer]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Valuer organisation (`def[valuation][position][organisation]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Current (`def[valuation][position][current]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Methodology (`def[valuation][position][methodology]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Notes (`def[valuation][position][notes]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Created (`def[valuation][position][created]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Internal ID (`def[valuation][position][id]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Columns - Exhibitions**

- [ ] Order of Title (`def[exhibition][position][title]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Title (`def[exhibition][columns][]`, checkbox, choices: Title, Subtitle, Type, Status, Opening date, Closing date, Venue, City, Objects, Expected visitors) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Order of Subtitle (`def[exhibition][position][subtitle]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Type (`def[exhibition][position][type]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Status (`def[exhibition][position][status]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Opening date (`def[exhibition][position][opening_date]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Closing date (`def[exhibition][position][closing_date]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Venue (`def[exhibition][position][venue]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of City (`def[exhibition][position][city]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Objects (`def[exhibition][position][object_count]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Expected visitors (`def[exhibition][position][expected_visitors]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Actual visitors (`def[exhibition][position][actual_visitors]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Budget (`def[exhibition][position][budget]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Budget currency (`def[exhibition][position][budget_currency]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Actual cost (`def[exhibition][position][actual_cost]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Insurance value (`def[exhibition][position][insurance_value]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Order of Internal ID (`def[exhibition][position][id]`, number) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Save report (`PUT /admin/reports/builder/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Back to report (`/admin/reports/builder/4/view`) : does what it says; result checked (returns without saving)
- [ ] Cancel (`/admin/reports/builder/4/view`) : does what it says; result checked (returns without saving)

## S23. QA seed - Gallery artworks with current value

Route: `GET admin/reports/builder/template/{id}/preview` (`ReportBuilderController@previewTemplate`)
Checked at: `/admin/reports/builder/template/4/preview`

Forms:

- form 0: `POST /admin/reports/builder/4/delete` -> `ReportBuilderController@apiDelete` (delete)

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] All reports (`/admin/reports/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Delete (`POST /admin/reports/builder/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] CSV (`/admin/reports/builder/4/export/csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Excel (`/admin/reports/builder/4/export/xlsx`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] PDF (`/admin/reports/builder/4/export/pdf`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Copy (`/admin/reports/builder/4/clone`) : does what it says; result checked (opens the right page/record)
- [ ] Edit (`/admin/reports/builder/4/edit`) : does what it says; result checked (edit form opens for this record with stored values)

## S24. Create report

Route: `GET admin/reports/builder/templates` (`ReportBuilderController@templates`)
Checked at: `/admin/reports/builder/templates`

Same screen as S21 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/reports/builder/templates` opens the same screen as S21 : does what it says; result checked (same heading, data and controls)

## S25. Edit report

Route: `GET admin/reports/builder/{id}/edit` (`ReportBuilderController@edit`)
Checked at: `/admin/reports/builder/4/edit`

Views: `packages/ahg-reports/resources/views/report-builder/edit.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`, `packages/ahg-reports/resources/views/report-builder/_form.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Same screen as S22 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/reports/builder/4/edit` opens the same screen as S22 : does what it says; result checked (same heading, data and controls)

## S26. QA seed - Gallery artworks with current value

Route: `GET admin/reports/builder/{id}/history` (`ReportBuilderController@history`)
Checked at: `/admin/reports/builder/4/history`

Same screen as S23 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/reports/builder/4/history` opens the same screen as S23 : does what it says; result checked (same heading, data and controls)

## S27. QA seed - Gallery artworks with current value

Route: `GET admin/reports/builder/{id}/preview` (`ReportBuilderController@preview`)
Checked at: `/admin/reports/builder/4/preview`

Same screen as S23 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/reports/builder/4/preview` opens the same screen as S23 : does what it says; result checked (same heading, data and controls)

## S28. Edit report

Route: `GET admin/reports/builder/{id}/query` (`ReportBuilderController@query`)
Checked at: `/admin/reports/builder/4/query`

Same screen as S22 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/reports/builder/4/query` opens the same screen as S22 : does what it says; result checked (same heading, data and controls)

## S29. QA seed - Gallery artworks with current value

Route: `GET admin/reports/builder/{id}/schedule` (`ReportBuilderController@schedule`)
Checked at: `/admin/reports/builder/4/schedule`

Same screen as S23 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/reports/builder/4/schedule` opens the same screen as S23 : does what it says; result checked (same heading, data and controls)

## S30. QA seed - Gallery artworks with current value

Route: `GET admin/reports/builder/{id}/share` (`ReportBuilderController@share`)
Checked at: `/admin/reports/builder/4/share`

Same screen as S23 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/reports/builder/4/share` opens the same screen as S23 : does what it says; result checked (same heading, data and controls)

## S31. QA seed - Gallery artworks with current value

Route: `GET admin/reports/builder/{id}/view` (`ReportBuilderController@view`)
Checked at: `/admin/reports/builder/4/view`

Views: `packages/ahg-reports/resources/views/report-builder/view.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Same screen as S23 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/reports/builder/4/view` opens the same screen as S23 : does what it says; result checked (same heading, data and controls)

## S32. QA seed - Gallery artworks with current value

Route: `GET admin/reports/builder/{id}/widget` (`ReportBuilderController@widget`)
Checked at: `/admin/reports/builder/4/widget`

Same screen as S23 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/reports/builder/4/widget` opens the same screen as S23 : does what it says; result checked (same heading, data and controls)

## S33. Collections Health

Route: `GET admin/reports/collections-health` (`CollectionsHealthController@index`)
Checked at: `/admin/reports/collections-health`

Views: `packages/ahg-reports/resources/views/collections-health.blade.php`

### Buttons and links

- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)

## S34. Browse Archival Description

Route: `GET admin/reports/descriptions` (`ReportController@descriptions`)
Checked at: `/admin/reports/descriptions`

Views: `packages/ahg-reports/resources/views/report-descriptions.blade.php`, `packages/ahg-reports/resources/views/_pagination.blade.php`

Forms:

- form 0: `GET /admin/reports/descriptions` -> `ReportController@descriptions` (filter)

### Fields

**Filter options**

- [ ] Level of description (`level`, select, options: `$levels` = $this->service->getLevelsOfDescription(); 28 on screen) : applies | clears | combined
- [ ] Publication status (`publicationStatus`, select, options: hardcoded list (159, 160); 3 on screen) : applies | clears | combined
- [ ] Date start (`dateStart`, date) : applies | clears | combined
- [ ] Date end (`dateEnd`, date) : applies | clears | combined
- [ ] Date of (`dateOf`, select, options: hardcoded list (created_at, updated_at); 2 on screen) : applies | clears | combined
- [ ] Results per page (`limit`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : applies | clears | combined

**(no section heading)**

- [ ] Identifier (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Title (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Alt Title (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Extent (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Archival History (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Acquisition (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Scope (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Appraisal (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Accruals (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Arrangement (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Access (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Reproduction (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Physical (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Finding Aids (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Originals (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Copies (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Related (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Institution (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Rules (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Sources (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Revision (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Culture (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Repository (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Created (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] Search (`GET /admin/reports/descriptions`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Export to CSV (`onclick=exportTableToCSV() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Item links x24 (e.g. "on", "on") (`onclick=toggleColumn(0) onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Row links (`/NWU-GAL-7399962`) : does what it says; result checked (opens the right page/record)

## S35. Browse Donor Report

Route: `GET admin/reports/donors` (`ReportController@donors`)
Checked at: `/admin/reports/donors`

Views: `packages/ahg-reports/resources/views/report-donors.blade.php`, `packages/ahg-reports/resources/views/_pagination.blade.php`

Forms:

- form 0: `GET /admin/reports/donors` -> `ReportController@donors` (filter)

### Fields

**Filter options**

- [ ] Date start (`dateStart`, date) : applies | clears | combined
- [ ] Date end (`dateEnd`, date) : applies | clears | combined
- [ ] Results per page (`limit`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : applies | clears | combined

### Buttons and links

- [ ] Search (`GET /admin/reports/donors`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Export CSV (`onclick=exportTableToCSV() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Back (`/reports`) : does what it says; result checked (returns without saving)

## S36. Recent Updates

Route: `GET admin/reports/recent` (`ReportController@recent`)
Checked at: `/admin/reports/recent`

Views: `packages/ahg-reports/resources/views/report-recent.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`, `packages/ahg-reports/resources/views/_filters.blade.php`, `packages/ahg-reports/resources/views/_pagination.blade.php`

Forms:

- form 0: `GET /admin/reports/recent` -> `ReportController@recent` (filter)

### Fields

**Filters**

- [ ] Date start (`dateStart`, date) : applies | clears | combined
- [ ] Date end (`dateEnd`, date) : applies | clears | combined
- [ ] Date of (`dateOf`, select, options: hardcoded list (created_at, updated_at); 2 on screen) : applies | clears | combined
- [ ] Entity type (`className`, select, options: hardcoded list (QubitInformationObject, QubitActor, QubitRepository, QubitAccession, QubitPhysicalObject, QubitDonor); 7 on screen) : applies | clears | combined
- [ ] Results per page (`limit`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : applies | clears | combined

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `culture` (select, `_filters.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Filter (`GET /admin/reports/recent`) : does what it says; result checked (list or results update to match the inputs)

## S37. Records by type

Route: `GET admin/reports/report` (`ReportController@report`)
Checked at: `/admin/reports/report`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filters**

- [ ] From (`date_from`, date) : applies | clears | combined
- [ ] To (`date_to`, date) : applies | clears | combined
- [ ] Per Page (`limit`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] CSV (`/admin/reports/report?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] PDF (`/admin/reports/report?export=pdf`) : does what it says; result checked (opens the right page/record)
- [ ] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S38. Browse Access Items

Route: `GET admin/reports/report-access` (`ReportController@reportAccess`)
Checked at: `/admin/reports/report-access`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-access?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Pagination / breadcrumb links x3 : move between pages and keep filters

## S39. Accession Report (Audit)

Route: `GET admin/reports/report-accession` (`ReportController@reportAccession`)
Checked at: `/admin/reports/report-accession`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-accession?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S40. Authority Record Report

Route: `GET admin/reports/report-authority-record` (`ReportController@reportAuthorityRecord`)
Checked at: `/admin/reports/report-authority-record`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-authority-record?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Pagination / breadcrumb links x13 : move between pages and keep filters

## S41. Donor Report

Route: `GET admin/reports/report-donor` (`ReportController@reportDonor`)
Checked at: `/admin/reports/report-donor`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-donor?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S42. Archival Description Report

Route: `GET admin/reports/report-information-object` (`ReportController@reportInformationObject`)
Checked at: `/admin/reports/report-information-object`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-information-object?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Pagination / breadcrumb links x13 : move between pages and keep filters

## S43. Physical Storage Report

Route: `GET admin/reports/report-physical-storage` (`ReportController@reportPhysicalStorage`)
Checked at: `/admin/reports/report-physical-storage`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-physical-storage?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S44. Repository Report

Route: `GET admin/reports/report-repository` (`ReportController@reportRepository`)
Checked at: `/admin/reports/report-repository`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-repository?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S45. Spatial Analysis Report

Route: `GET admin/reports/report-spatial-analysis` (`ReportController@reportSpatialAnalysis`)
Checked at: `/admin/reports/report-spatial-analysis`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-spatial-analysis?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S46. Taxonomy Report

Route: `GET admin/reports/report-taxonomy-audit` (`ReportController@reportTaxonomyAudit`)
Checked at: `/admin/reports/report-taxonomy-audit`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-taxonomy-audit?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Pagination / breadcrumb links x13 : move between pages and keep filters

## S47. Updates Report

Route: `GET admin/reports/report-updates` (`ReportController@reportUpdates`)
Checked at: `/admin/reports/report-updates`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-updates?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Pagination / breadcrumb links x4 : move between pages and keep filters

## S48. User Activity Report

Route: `GET admin/reports/report-user` (`ReportController@reportUser`)
Checked at: `/admin/reports/report-user`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Options**

- [ ] Culture (`culture`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] Date Start (`dateStart`, date) : applies | clears | combined
- [ ] Date End (`dateEnd`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Reports (`/admin/reports/select`) : does what it says; result checked (returns without saving)
- [ ] CSV (`/admin/reports/report-user?export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Pagination / breadcrumb links x13 : move between pages and keep filters

## S49. Browse Repository Report

Route: `GET admin/reports/repositories` (`ReportController@repositories`)
Checked at: `/admin/reports/repositories`

Views: `packages/ahg-reports/resources/views/report-repositories.blade.php`, `packages/ahg-reports/resources/views/_pagination.blade.php`

Forms:

- form 0: `GET /admin/reports/repositories` -> `ReportController@repositories` (filter)

### Fields

**Filter options**

- [ ] Date start (`dateStart`, date) : applies | clears | combined
- [ ] Date end (`dateEnd`, date) : applies | clears | combined
- [ ] Date of (`dateOf`, select, options: hardcoded list (created_at, updated_at); 2 on screen) : applies | clears | combined
- [ ] Results per page (`limit`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : applies | clears | combined

### Buttons and links

- [ ] Search (`GET /admin/reports/repositories`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Export CSV (`onclick=exportTableToCSV() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)

## S50. Select Report Type

Route: `GET admin/reports/select` (`ReportController@reportSelect`)
Checked at: `/admin/reports/select`

Views: `packages/ahg-reports/resources/views/report-select.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Forms:

- form 0: `GET /admin/reports/select` -> `ReportController@reportSelect` (filter)

### Fields

**Report Type**

- [ ] Type (`objectType`, select, options: hardcoded list (accession, informationObject, authorityRecord, donor, physical_storage, repository); 6 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Select (`GET /admin/reports/select`) : does what it says; result checked (list or results update to match the inputs)

## S51. Spatial Analysis Export

Route: `GET admin/reports/spatial-analysis` (`ReportController@spatialAnalysis`)
Checked at: `/admin/reports/spatial-analysis`

Views: `packages/ahg-reports/resources/views/report-spatial.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Forms:

- form 0: `POST /admin/reports/spatial-analysis` -> `ReportController@spatialAnalysis` (action)

### Fields

**Coordinate Source**

- [ ] Where are coordinates stored? (`coordinate_source`, select, options: `$coordinateSources` = [ 'property' => 'Property Table (custom fields)', 'nmmz_site' => 'NMMZ Archaeological Site; 4 on screen) (CHECK: not saved? `coordinate_source` not found in `ReportController@spatialAnalysis` or its services) : C saved by this form | R shown after save
- [ ] Latitude Property Name (`latitude_property`, text) (CHECK: not saved? `latitude_property` not found in `ReportController@spatialAnalysis` or its services) : C saved by this form | R shown after save
- [ ] Longitude Property Name (`longitude_property`, text) (CHECK: not saved? `longitude_property` not found in `ReportController@spatialAnalysis` or its services) : C saved by this form | R shown after save

**Record Filters**

- [ ] Place Access Points (Countries) (`places[]`, multi-select, options: `$availablePlaces` = $placeTerms->pluck('name', 'id')->toArray(); 182 on screen) (CHECK: not saved? `places` not found in `ReportController@spatialAnalysis` or its services) : C saved by this form | R shown after save
- [ ] Level of Description (`level_of_description`, select, options: `$availableLevels` = $levels->pluck('name', 'id')->toArray(); 28 on screen) : C saved by this form | R shown after save
- [ ] Subject Access Point Filter (`subject_filter_terms`, textarea) (CHECK: not saved? `subject_filter_terms` not found in `ReportController@spatialAnalysis` or its services) : C saved by this form | R shown after save
- [ ] Top-level records only (exclude child records like panels/images) (`top_level_only`, checkbox) (CHECK: not saved? `top_level_only` not found in `ReportController@spatialAnalysis` or its services) : C saved by this form | R shown after save
- [ ] Require coordinates (exclude records without lat/long) (`require_coordinates`, checkbox) (CHECK: not saved? `require_coordinates` not found in `ReportController@spatialAnalysis` or its services) : C saved by this form | R shown after save

**Tradition Classification**

- [ ] Painted Tradition Terms (`painted_terms`, textarea) (CHECK: not saved? `painted_terms` not found in `ReportController@spatialAnalysis` or its services) : C saved by this form | R shown after save
- [ ] Engraved Tradition Terms (`engraved_terms`, textarea) (CHECK: not saved? `engraved_terms` not found in `ReportController@spatialAnalysis` or its services) : C saved by this form | R shown after save

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Preview (10 records) (`POST /admin/reports/spatial-analysis`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Export CSV (`POST /admin/reports/spatial-analysis`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Export JSON (`POST /admin/reports/spatial-analysis`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S52. Browse Physical Storage Report

Route: `GET admin/reports/storage` (`ReportController@storage`)
Checked at: `/admin/reports/storage`

Views: `packages/ahg-reports/resources/views/report-storage.blade.php`, `packages/ahg-reports/resources/views/_pagination.blade.php`

Forms:

- form 0: `GET /admin/reports/storage` -> `ReportController@storage` (filter)

### Fields

**Filter options**

- [ ] Date start (`dateStart`, date) : applies | clears | combined
- [ ] Date end (`dateEnd`, date) : applies | clears | combined
- [ ] Date of (`dateOf`, select, options: hardcoded list (created_at, updated_at); 2 on screen) : applies | clears | combined
- [ ] Results per page (`limit`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : applies | clears | combined

**(no section heading)**

- [ ] Name (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Location (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Type (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Culture (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Created (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Search (`GET /admin/reports/storage`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Export CSV (`onclick=exportTableToCSV() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item links x5 (e.g. "on", "on") (`onclick=toggleColumn(0) onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Row links (`/physicalobject/1275540`) : does what it says; result checked (opens the right page/record)

## S53. Taxonomy Report

Route: `GET admin/reports/taxonomy` (`ReportController@taxonomy`)
Checked at: `/admin/reports/taxonomy`

Views: `packages/ahg-reports/resources/views/report-taxonomy.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`, `packages/ahg-reports/resources/views/_filters.blade.php`, `packages/ahg-reports/resources/views/_pagination.blade.php`

Forms:

- form 0: `GET /admin/reports/taxonomy` -> `ReportController@taxonomy` (filter)

### Fields

**Filters**

- [ ] Date start (`dateStart`, date) : applies | clears | combined
- [ ] Date end (`dateEnd`, date) : applies | clears | combined
- [ ] Date of (`dateOf`, select, options: hardcoded list (created_at, updated_at); 2 on screen) : applies | clears | combined
- [ ] Sort (`sort`, select, options: hardcoded list (nameUp, nameDown, updatedUp, updatedDown); 4 on screen) : applies | clears | combined
- [ ] Results per page (`limit`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : applies | clears | combined

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `culture` (select, `_filters.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Filter (`GET /admin/reports/taxonomy`) : does what it says; result checked (list or results update to match the inputs)

## S54. Rights and access report

Route: `GET admin/rights-report` (`RightsReportController@index`)
Checked at: `/admin/rights-report`

Views: `packages/ahg-reports/resources/views/rights-report/index.blade.php`

### Buttons and links

- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Trust and Transparency Console (`/admin/trust-console`) : does what it says; result checked (opens the right page/record)
- [ ] Catalogue growth (`/admin/catalogue-growth`) : does what it says; result checked (opens the right page/record)
- [ ] Preservation health (`/admin/preservation-health`) : does what it says; result checked (opens the right page/record)

## S55. Trust and Transparency Console

Route: `GET admin/trust-console` (`TrustConsoleController@index`)
Checked at: `/admin/trust-console`

Views: `packages/ahg-reports/resources/views/trust-console/index.blade.php`

### Buttons and links

- [ ] Back to Reports (`/reports`) : does what it says; result checked (returns without saving)
- [ ] Open (`/trust`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/verified-records`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/verify`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/verify/check`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/admin/c2pa/coverage`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/admin/preservation`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/admin/fixity`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/admin/preservation-maturity`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/admin/accessibility`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/admin/alt-text`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/open-data`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/open-data/protocol`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/open-data/maturity`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/data/catalog`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/data/dataset`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/union-catalogue`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/api/oai`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/themes`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/authenticity/title-of-object`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/inference-provenance/ai-test-25`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/preservation-timeline/am-xfer-20260728-123659`) : does what it says; result checked (opens the right page/record)

## S56. Central Dashboard

Route: `GET reports` (`ReportController@dashboard`)
Checked at: `/reports`

Views: `packages/ahg-reports/resources/views/dashboard.blade.php`

Same screen as S6 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/reports` opens the same screen as S6 : does what it says; result checked (same heading, data and controls)

## S57. Checksums & Integrity

Route: `GET reports/checksums-integrity` (`ReportController@checksumsIntegrity`)
Checked at: `/reports/checksums-integrity`

Views: `packages/ahg-reports/resources/views/checksums-integrity.blade.php`

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] View All (`/admin/preservation/tiffpdfmerge/browse`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] New Merge (`/admin/preservation/tiffpdfmerge`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] View All Jobs (`/admin/preservation/tiffpdfmerge/browse`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Row links x10 (`admin/preservation/tiffpdfmerge/{id}`, e.g. `/admin/preservation/tiffpdfmerge/31`) : each opens the right record; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Row links x10 (`admin/preservation/tiffpdfmerge/{id}/download`, e.g. `/admin/preservation/tiffpdfmerge/31/download`) : each opens the right record; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S58. QA seed - Gallery artworks with current value

Route: `GET reports/custom/{id}` (`ReportBuilderController@view`)
Checked at: `/reports/custom/4`

Views: `packages/ahg-reports/resources/views/report-builder/view.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

Same screen as S23 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/reports/custom/4` opens the same screen as S23 : does what it says; result checked (same heading, data and controls)

## S59. Reports

Route: `GET reports/index` (`ReportController@index`)
Checked at: `/reports/index`

Views: `packages/ahg-reports/resources/views/index.blade.php`, `packages/ahg-reports/resources/views/_menu.blade.php`

### Buttons and links

- [ ] Dashboard (`/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Repositories x2 (`/admin/reports/repositories`) : does what it says; result checked (opens the right page/record)
- [ ] Accessions x2 (`/admin/reports/accessions`) : does what it says; result checked (opens the right page/record)
- [ ] Donors x2 (`/admin/reports/donors`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)
- [ ] Taxonomies (`/admin/reports/taxonomy`) : does what it says; result checked (opens the right page/record)
- [ ] Recent updates (`/admin/reports/recent`) : does what it says; result checked (opens the right page/record)
- [ ] Spatial analysis (`/admin/reports/spatial-analysis`) : does what it says; result checked (opens the right page/record)
- [ ] User activity (`/admin/reports/activity`) : does what it says; result checked (opens the right page/record)
- [ ] Archival Descriptions (`/admin/reports/descriptions`) : does what it says; result checked (opens the right page/record)
- [ ] Authority Records (`/admin/reports/authorities`) : does what it says; result checked (opens the right page/record)
- [ ] Physical Storage (`/admin/reports/storage`) : does what it says; result checked (opens the right page/record)

## Flags

- [ ] GET route changes data: `admin/reports/builder/{id}/clone` - GET inserts a copy of the report (state change on GET)
- [ ] S7 `admin/reports/accessions`: hardcoded option list for `dateOf` (hardcoded list (created_at, updated_at)) - low: UI control values (page size, sort, yes/no)
- [ ] S7 `admin/reports/accessions`: hardcoded option list for `limit` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no)
- [ ] S8 `admin/reports/activity`: hardcoded option list for `userAction` (hardcoded list in Blade (@foreach over literal array))
- [ ] S8 `admin/reports/activity`: hardcoded option list for `limit` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no)
- [ ] S9 `admin/reports/audit/actor`: hardcoded option list for `limit` (hardcoded list (25, 50, 100)) - low: UI control values (page size, sort, yes/no)
- [ ] S10 `admin/reports/audit/description`: hardcoded option list for `limit` (hardcoded list (25, 50, 100)) - low: UI control values (page size, sort, yes/no)
- [ ] S11 `admin/reports/audit/donor`: hardcoded option list for `limit` (hardcoded list (25, 50, 100)) - low: UI control values (page size, sort, yes/no)
- [ ] S12 `admin/reports/audit/permissions`: hardcoded option list for `limit` (hardcoded list (25, 50, 100)) - low: UI control values (page size, sort, yes/no)
- [ ] S13 `admin/reports/audit/physical-storage`: hardcoded option list for `limit` (hardcoded list (25, 50, 100)) - low: UI control values (page size, sort, yes/no)
- [ ] S14 `admin/reports/audit/repository`: hardcoded option list for `limit` (hardcoded list (25, 50, 100)) - low: UI control values (page size, sort, yes/no)
- [ ] S15 `admin/reports/audit/taxonomy`: hardcoded option list for `limit` (hardcoded list (25, 50, 100)) - low: UI control values (page size, sort, yes/no)
- [ ] S16 `admin/reports/authorities`: hardcoded option list for `dateOf` (hardcoded list (created_at, updated_at)) - low: UI control values (page size, sort, yes/no)
- [ ] S16 `admin/reports/authorities`: hardcoded option list for `limit` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no)
- [ ] S21 `admin/reports/builder/create`: hardcoded option list for `visibility` (hardcoded list (private, shared, public))
- [ ] S34 `admin/reports/descriptions`: hardcoded option list for `publicationStatus` (hardcoded list (159, 160)) - low: UI control values (page size, sort, yes/no)
- [ ] S34 `admin/reports/descriptions`: hardcoded option list for `dateOf` (hardcoded list (created_at, updated_at)) - low: UI control values (page size, sort, yes/no)
- [ ] S34 `admin/reports/descriptions`: hardcoded option list for `limit` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no)
- [ ] S35 `admin/reports/donors`: hardcoded option list for `limit` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no)
- [ ] S36 `admin/reports/recent`: hardcoded option list for `dateOf` (hardcoded list (created_at, updated_at)) - low: UI control values (page size, sort, yes/no)
- [ ] S36 `admin/reports/recent`: hardcoded option list for `className` (hardcoded list (QubitInformationObject, QubitActor, QubitRepository, QubitAccession, QubitPhysicalObject, QubitDonor))
- [ ] S36 `admin/reports/recent`: hardcoded option list for `limit` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no)
- [ ] S49 `admin/reports/repositories`: hardcoded option list for `dateOf` (hardcoded list (created_at, updated_at)) - low: UI control values (page size, sort, yes/no)
- [ ] S49 `admin/reports/repositories`: hardcoded option list for `limit` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no)
- [ ] S50 `admin/reports/select`: hardcoded option list for `objectType` (hardcoded list (accession, informationObject, authorityRecord, donor, physical_storage, repository))
- [ ] S51 `admin/reports/spatial-analysis`: field `coordinate_source` (Where are coordinates stored?) is not read by `ReportController@spatialAnalysis` or its services (not saved / ignored?)
- [ ] S51 `admin/reports/spatial-analysis`: field `latitude_property` (Latitude Property Name) is not read by `ReportController@spatialAnalysis` or its services (not saved / ignored?)
- [ ] S51 `admin/reports/spatial-analysis`: field `longitude_property` (Longitude Property Name) is not read by `ReportController@spatialAnalysis` or its services (not saved / ignored?)
- [ ] S51 `admin/reports/spatial-analysis`: field `places[]` (Place Access Points (Countries)) is not read by `ReportController@spatialAnalysis` or its services (not saved / ignored?)
- [ ] S51 `admin/reports/spatial-analysis`: field `subject_filter_terms` (Subject Access Point Filter) is not read by `ReportController@spatialAnalysis` or its services (not saved / ignored?)
- [ ] S51 `admin/reports/spatial-analysis`: field `top_level_only` (Top-level records only (exclude child records like panels/images)) is not read by `ReportController@spatialAnalysis` or its services (not saved / ignored?)
- [ ] S51 `admin/reports/spatial-analysis`: field `require_coordinates` (Require coordinates (exclude records without lat/long)) is not read by `ReportController@spatialAnalysis` or its services (not saved / ignored?)
- [ ] S51 `admin/reports/spatial-analysis`: field `painted_terms` (Painted Tradition Terms) is not read by `ReportController@spatialAnalysis` or its services (not saved / ignored?)
- [ ] S51 `admin/reports/spatial-analysis`: field `engraved_terms` (Engraved Tradition Terms) is not read by `ReportController@spatialAnalysis` or its services (not saved / ignored?)
- [ ] S52 `admin/reports/storage`: hardcoded option list for `dateOf` (hardcoded list (created_at, updated_at)) - low: UI control values (page size, sort, yes/no)
- [ ] S52 `admin/reports/storage`: hardcoded option list for `limit` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no)
- [ ] S53 `admin/reports/taxonomy`: hardcoded option list for `dateOf` (hardcoded list (created_at, updated_at)) - low: UI control values (page size, sort, yes/no)
- [ ] S53 `admin/reports/taxonomy`: hardcoded option list for `sort` (hardcoded list (nameUp, nameDown, updatedUp, updatedDown)) - low: UI control values (page size, sort, yes/no)
- [ ] S53 `admin/reports/taxonomy`: hardcoded option list for `limit` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no)
- [ ] Spatial analysis form and handler disagree on names: the form sends `top_level_only`, `require_coordinates`, `places[]`, `coordinate_source`, `latitude_property`, `longitude_property`, `subject_filter_terms`, `painted_terms`, `engraved_terms`; `ReportController@spatialAnalysis` reads `topLevelOnly`, `requireCoordinates`, `place`, `subjects`, `level`, `culture`. Those filters have no effect.
- [ ] Report builder template routes are aliases: `/admin/reports/builder/templates` redirects to create, and `template/{id}/edit` and `template/{id}/preview` redirect to `builder/{id}/edit` and `builder/{id}/view` with the same id, so a `report_template` id opens an unrelated report (or 404).

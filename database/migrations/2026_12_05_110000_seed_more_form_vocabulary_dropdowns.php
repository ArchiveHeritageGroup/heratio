<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Dropdown Manager rule, second pass: more form vocabularies that were
 * hard-coded <option> lists (research, workflow, storage, records, NAZ, CDPA,
 * privacy, accession, loan, access request and others) now come from
 * ahg_dropdown. Fresh installs of packages that ship a database/seed_dropdowns.sql
 * also get the same rows from there.
 *
 * Codes are exactly the values the forms always stored, so existing records
 * keep matching. insertOrIgnore on (taxonomy, code) never overwrites a row an
 * administrator already edited. Codes added to a taxonomy that already
 * existed (see EXTENDED) sort after its existing rows.
 */
return new class extends Migration
{
    /** Taxonomies that existed before; new codes are appended after the existing ones. */
    public const EXTENDED = ['workflow_step_type'];

    /** [taxonomy, taxonomy label, section, [[code, label], ...]] */
    public const TAXONOMIES = [
        ['research_er_status', 'Entity resolution status', 'research', [['proposed', 'Proposed'], ['accepted', 'Accepted'], ['rejected', 'Rejected']]],
        ['research_er_relationship_type', 'Entity resolution relationship', 'research', [['sameAs', 'sameAs (identical entities)'], ['relatedTo', 'relatedTo (associated entities)'], ['partOf', 'partOf (hierarchical)'], ['memberOf', 'memberOf (group membership)']]],
        ['research_er_match_method', 'Entity resolution match method', 'research', [['manual', 'Manual'], ['name_similarity', 'Name Similarity'], ['identifier_match', 'Identifier Match'], ['authority_record', 'Authority Record']]],
        ['research_reproduction_purpose', 'Reproduction purpose', 'research', [['Academic Research', 'Academic Research'], ['Publication', 'Publication'], ['Exhibition', 'Exhibition'], ['Documentary/Film', 'Documentary/Film'], ['Personal Use', 'Personal Use'], ['Commercial Use', 'Commercial Use'], ['Other', 'Other']]],
        ['research_reproduction_delivery', 'Reproduction delivery method', 'research', [['digital', 'Digital Download'], ['email', 'Email'], ['physical', 'Physical Copy (Post)'], ['collect', 'Collect in Person']]],
        ['research_reproduction_urgency', 'Reproduction urgency', 'research', [['normal', 'Normal (10-15 working days)'], ['high', 'High Priority (5-7 working days)'], ['rush', 'Rush (2-3 working days) - additional fee']]],
        ['workflow_step_type', 'Workflow Step Type', 'workflow', [['review', 'Review'], ['approve', 'Approve'], ['quality_check', 'Quality Check'], ['final_review', 'Final Review'], ['publish', 'Publish']]],
        ['workflow_step_action_required', 'Workflow step action required', 'workflow', [['approve_reject', 'Approve / Reject'], ['acknowledge', 'Acknowledge'], ['review_only', 'Review Only']]],
        ['person_title', 'Personal title', 'research', [['Mr', 'Mr'], ['Mrs', 'Mrs'], ['Ms', 'Ms'], ['Dr', 'Dr'], ['Prof', 'Prof']]],
        ['research_affiliation_type', 'Researcher affiliation type', 'research', [['academic', 'Academic'], ['government', 'Government'], ['independent', 'Independent'], ['corporate', 'Corporate'], ['private', 'Private Organization'], ['student', 'Student'], ['school', 'School (learner or educator)'], ['other', 'Other']]],
        ['storage_capacity_unit', 'Storage capacity unit', 'storage', [['boxes', 'Boxes'], ['files', 'Files'], ['folders', 'Folders'], ['items', 'Items'], ['volumes', 'Volumes'], ['metres', 'Linear metres']]],
        ['storage_status', 'Storage location status', 'storage', [['active', 'Active'], ['full', 'Full'], ['maintenance', 'Under Maintenance'], ['decommissioned', 'Decommissioned']]],
        ['storage_security_level', 'Storage security level', 'storage', [['public', 'Public'], ['restricted', 'Restricted'], ['confidential', 'Confidential'], ['secure', 'Secure'], ['vault', 'Vault']]],
        ['heritage_contribution_relationship', 'Contribution relationship to image', 'heritage', [['subject', 'Subject (pictured)'], ['photographer', 'Photographer'], ['owner', 'Owner/Donor']]],
        ['heritage_contribution_confidence', 'Contribution confidence', 'heritage', [['certain', 'Certain'], ['likely', 'Likely'], ['possible', 'Possible']]],
        ['heritage_contribution_context_type', 'Contribution context type', 'heritage', [['historical', 'Historical Background'], ['personal', 'Personal Memory'], ['location', 'Location Information'], ['event', 'Event Details']]],
        ['report_category', 'Custom report category', 'reports', [['Archives', 'Archives'], ['Collections', 'Collections'], ['Heritage', 'Heritage'], ['Compliance', 'Compliance'], ['General', 'General']]],
        ['accession_appraisal_type', 'Accession appraisal type', 'accession', [['archival', 'Archival'], ['monetary', 'Monetary'], ['insurance', 'Insurance'], ['historical', 'Historical'], ['research', 'Research']]],
        ['accession_significance', 'Accession significance', 'accession', [['low', 'Low'], ['medium', 'Medium'], ['high', 'High'], ['exceptional', 'Exceptional']]],
        ['accession_appraisal_recommendation', 'Accession appraisal recommendation', 'accession', [['pending', 'Pending'], ['accept', 'Accept'], ['reject', 'Reject'], ['partial', 'Partial'], ['defer', 'Defer']]],
        ['privacy_breach_type', 'Privacy breach type', 'privacy_compliance', [['unauthorized_access', 'Unauthorized Access'], ['data_theft', 'Data Theft'], ['accidental_disclosure', 'Accidental Disclosure'], ['loss_of_equipment', 'Loss of Equipment'], ['cyber_attack', 'Cyber Attack'], ['ransomware', 'Ransomware'], ['phishing', 'Phishing'], ['other', 'Other']]],
        ['breach_severity', 'Breach severity', 'privacy_compliance', [['low', 'Low - Minor impact'], ['medium', 'Medium - Moderate impact'], ['high', 'High - Significant impact'], ['critical', 'Critical - Severe impact']]],
        ['privacy_dsar_request_type', 'Data subject request type', 'privacy_compliance', [['access', 'Access (POPIA S23 / GDPR Art.15)'], ['rectification', 'Rectification (POPIA S24 / GDPR Art.16)'], ['erasure', 'Erasure (POPIA S24 / GDPR Art.17)'], ['restriction', 'Restriction (GDPR Art.18)'], ['portability', 'Portability (GDPR Art.20)'], ['objection', 'Objection (POPIA S11(3) / GDPR Art.21)']]],
        ['privacy_subject_id_type', 'Data subject ID type', 'privacy_compliance', [['id_document', 'ID Document'], ['passport', 'Passport'], ['drivers_license', 'Driver\'s License'], ['other', 'Other']]],
        ['privacy_ropa_status', 'Processing activity status', 'privacy_compliance', [['active', 'Active'], ['inactive', 'Inactive'], ['under_review', 'Under Review']]],
        ['privacy_template_category', 'Privacy template category', 'privacy_compliance', [['paia_manual', 'PAIA Manual'], ['privacy_notice', 'Privacy Notice'], ['dsar_response', 'DSAR Response'], ['breach_notification', 'Breach Notification'], ['consent_form', 'Consent Form'], ['retention_schedule', 'Retention Schedule']]],
        ['cdpa_breach_type', 'CDPA breach type', 'privacy_compliance', [['unauthorized_access', 'Unauthorized Access'], ['data_theft', 'Data Theft'], ['accidental_disclosure', 'Accidental Disclosure'], ['loss', 'Loss of Data/Equipment'], ['ransomware', 'Ransomware/Malware'], ['phishing', 'Phishing Attack'], ['system_failure', 'System Failure'], ['other', 'Other']]],
        ['cdpa_request_type', 'CDPA data subject request type', 'privacy_compliance', [['access', 'Access - Obtain copy of personal data'], ['rectification', 'Rectification - Correct inaccurate data'], ['erasure', 'Erasure - Delete personal data'], ['restriction', 'Restriction - Limit processing'], ['portability', 'Portability - Data transfer'], ['objection', 'Objection - Object to processing']]],
        ['cdpa_verification_method', 'CDPA identity verification method', 'privacy_compliance', [['id_document', 'ID Document'], ['email_verification', 'Email Verification'], ['in_person', 'In Person'], ['other', 'Other']]],
        ['rm_fileplan_status', 'File plan node status', 'records_management', [['active', 'Active'], ['closed', 'Closed'], ['deprecated', 'Deprecated']]],
        ['rm_fileplan_disposal_action', 'File plan disposal action', 'records_management', [['destroy', 'Destroy'], ['transfer', 'Transfer'], ['archive', 'Archive'], ['review', 'Review']]],
        ['rm_class_retention_trigger', 'Disposal class retention trigger', 'records_management', [['creation_date', 'Creation Date'], ['last_modified', 'Last Modified'], ['closure_date', 'Closure Date'], ['event_date', 'Event Date'], ['cutoff_date', 'Cutoff Date']]],
        ['rm_class_disposal_action', 'Disposal class disposal action', 'records_management', [['destroy', 'Destroy'], ['transfer', 'Transfer'], ['review', 'Review'], ['retain', 'Retain Permanently'], ['archive', 'Archive']]],
        ['naz_closure_type', 'NAZ closure type', 'naz', [['standard', 'Standard (25 years)'], ['extended', 'Extended'], ['indefinite', 'Indefinite'], ['ministerial', 'Ministerial Order']]],
        ['naz_closure_status', 'NAZ closure status', 'naz', [['active', 'Active'], ['expired', 'Expired'], ['extended', 'Extended'], ['released', 'Released']]],
        ['naz_disposal_action', 'NAZ schedule disposal action', 'naz', [['destroy', 'Destroy'], ['transfer', 'Transfer to NAZ'], ['review', 'Review'], ['permanent', 'Permanent Retention']]],
        ['naz_record_classification', 'NAZ records classification', 'naz', [['vital', 'Vital'], ['important', 'Important'], ['useful', 'Useful'], ['non-essential', 'Non-essential']]],
        ['naz_access_restriction', 'NAZ access restriction', 'naz', [['open', 'Open'], ['restricted', 'Restricted'], ['confidential', 'Confidential'], ['secret', 'Secret']]],
        ['research_project_resource_type', 'Project resource type', 'research', [['external_link', 'External Link'], ['archive_record', 'Archive Record'], ['document', 'Document'], ['reference', 'Reference']]],
        ['research_document_template_type', 'Document template type', 'research', [['research_report', 'Research Report'], ['finding_aid', 'Finding Aid'], ['accession_form', 'Accession Form'], ['condition_report', 'Condition Report'], ['other', 'Other']]],
        ['contact_method', 'Preferred contact method', 'actor', [['email', 'Email'], ['phone', 'Phone'], ['cell', 'Cell/Mobile'], ['fax', 'Fax'], ['mail', 'Post/Mail']]],
        ['loan_document_type', 'Loan document type', 'exhibition_loan', [['agreement', 'Loan Agreement'], ['insurance', 'Insurance Certificate'], ['condition_report', 'Condition Report'], ['facility_report', 'Facility Report'], ['correspondence', 'Correspondence'], ['invoice', 'Invoice'], ['receipt', 'Receipt'], ['customs', 'Customs Document'], ['other', 'Other']]],
        ['access_request_type', 'Access request type', 'access', [['view', 'View restricted material'], ['copy', 'Request copies'], ['publish', 'Permission to publish'], ['research', 'Research access'], ['other', 'Other']]],
        ['access_request_urgency', 'Access request urgency', 'access', [['low', 'Low - no fixed deadline'], ['normal', 'Normal - within standard turnaround'], ['high', 'High - needed soon'], ['urgent', 'Urgent - needed ASAP']]],
        ['privacy_breach_cause', 'Privacy breach cause', 'privacy_compliance', [['cyber_attack', 'Cyber Attack / Hacking'], ['malware', 'Malware / Ransomware'], ['phishing', 'Phishing'], ['human_error', 'Human Error'], ['system_failure', 'System Failure'], ['theft', 'Theft of Device/Media'], ['unauthorized_access', 'Unauthorized Access'], ['other', 'Other']]],
        ['destruction_method', 'Destruction method', 'integrity', [['secure_delete', 'Secure Delete (Digital)'], ['overwrite', 'Overwrite (Digital)'], ['degaussing', 'Degaussing'], ['shredding', 'Shredding (Physical)'], ['incineration', 'Incineration (Physical)'], ['pulping', 'Pulping (Physical)'], ['chemical', 'Chemical Destruction'], ['other', 'Other']]],
        ['statistics_bot_category', 'Bot category', 'statistics', [['search_engine', 'Search Engine'], ['social', 'Social Media'], ['monitoring', 'Monitoring'], ['crawler', 'Crawler'], ['spam', 'Spam'], ['other', 'Other']]],
        ['research_visit_purpose', 'Walk-in visit purpose', 'research', [['research', 'Research'], ['genealogy', 'Genealogy'], ['academic', 'Academic'], ['personal', 'Personal Interest'], ['professional', 'Professional'], ['other', 'Other']]],
        ['research_annotation_type', 'Annotation type', 'research', [['comment', 'Comment'], ['transcription', 'Transcription'], ['translation', 'Translation'], ['description', 'Description'], ['question', 'Question'], ['correction', 'Correction']]],
        ['research_journal_entry_type', 'Journal entry type', 'research', [['manual', 'Manual'], ['observation', 'Observation'], ['finding', 'Finding'], ['reflection', 'Reflection']]],
        ['custody_return_condition', 'Custody return condition', 'research', [['good', 'Good'], ['fair', 'Fair'], ['damaged', 'Damaged'], ['missing_pages', 'Missing Pages']]],
        ['gallery_venue_type', 'Gallery venue type', 'forms_metadata', [['gallery', 'Gallery'], ['museum', 'Museum'], ['university', 'University'], ['private', 'Private'], ['other', 'Other']]],
        ['cart_planned_use', 'Reproduction planned use', 'commerce', [['Publication', 'Publication'], ['Research', 'Research'], ['Exhibition', 'Exhibition'], ['Personal', 'Personal'], ['Other', 'Other']]],
        ['quality_metric_type', 'Quality metric type', 'research', [['accuracy', 'Accuracy'], ['completeness', 'Completeness'], ['consistency', 'Consistency'], ['timeliness', 'Timeliness'], ['relevance', 'Relevance'], ['readability', 'Readability'], ['ocr_confidence', 'OCR Confidence'], ['ner_confidence', 'NER Confidence'], ['other', 'Other']]],
        ['accession_attachment_category', 'Accession attachment category', 'accession', [['general', 'General'], ['deed_of_gift', 'Deed of Gift'], ['photo', 'Photo'], ['correspondence', 'Correspondence'], ['inventory', 'Inventory'], ['other', 'Other']]],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach (self::TAXONOMIES as [$taxonomy, $taxonomyLabel, $section, $values]) {
            $base = in_array($taxonomy, self::EXTENDED, true) ? 100 : 0;
            $rows = [];
            foreach ($values as $i => [$code, $label]) {
                $rows[] = [
                    'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => $section,
                    'code' => $code, 'label' => $label, 'sort_order' => $base + ($i + 1) * 10, 'is_default' => 0, 'is_active' => 1,
                    'metadata' => null, 'created_at' => now(), 'updated_at' => now(),
                ];
            }
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        // Additive only.
    }
};

-- ahgRecordsManagePlugin - dropdown seed
--
-- Adds the controlled-vocabulary entries the RM module reads from ahg_dropdown.
-- Idempotent (INSERT IGNORE on the unique (taxonomy, code) pair).
--
-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
-- License: AGPL-3.0-or-later

-- Disposal action codes - what happens at end of retention.
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`) VALUES
  ('rm_disposal_action', 'Disposal Action', 'records', 'destroy',          'Destroy',                       10, 1),
  ('rm_disposal_action', 'Disposal Action', 'records', 'transfer_archives','Transfer to archives',          20, 1),
  ('rm_disposal_action', 'Disposal Action', 'records', 'permanent',        'Retain permanently',            30, 1),
  ('rm_disposal_action', 'Disposal Action', 'records', 'review',           'Review at end of retention',    40, 1),
  ('rm_disposal_action', 'Disposal Action', 'records', 'transfer_external','Transfer to external custodian',50, 1);

-- Disposal action types - what a disposal action does (rm_disposal_action.action_type).
-- Also seeded by migration 2026_11_20_200100 for existing installs.
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`, `metadata`) VALUES
  ('rm_disposal_action_type', 'Disposal action type', 'records', 'destroy',           'Destroy',              10, 1, '{"description": "Permanently delete all digital objects and generate destruction certificate.", "badge": "danger"}'),
  ('rm_disposal_action_type', 'Disposal action type', 'records', 'transfer_archives', 'Transfer to Archives', 20, 1, '{"description": "Transfer records to an archival institution.", "badge": "info"}'),
  ('rm_disposal_action_type', 'Disposal action type', 'records', 'transfer_external', 'Transfer External',    30, 1, '{"description": "Transfer records to an external organization.", "badge": "info"}'),
  ('rm_disposal_action_type', 'Disposal action type', 'records', 'retain_permanent',  'Retain Permanently',   40, 1, '{"description": "Mark records for permanent retention.", "badge": "success"}'),
  ('rm_disposal_action_type', 'Disposal action type', 'records', 'review',            'Review',               50, 1, '{"description": "Flag for review before determining disposal action.", "badge": "warning"}');

-- Retention trigger codes - when the retention clock starts.
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`) VALUES
  ('rm_retention_trigger', 'Retention Trigger', 'records', 'creation_date',     'Date of creation',                10, 1),
  ('rm_retention_trigger', 'Retention Trigger', 'records', 'closure_date',      'Date the file is closed',         20, 1),
  ('rm_retention_trigger', 'Retention Trigger', 'records', 'last_action_date',  'Date of last action on the file', 30, 1),
  ('rm_retention_trigger', 'Retention Trigger', 'records', 'project_end_date',  'Project end date',                40, 1),
  ('rm_retention_trigger', 'Retention Trigger', 'records', 'employment_end',    'End of employment',               50, 1),
  ('rm_retention_trigger', 'Retention Trigger', 'records', 'event_specific',    'Specific event (manual)',         60, 1);

-- Retention schedule status codes.
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`) VALUES
  ('rm_schedule_status', 'Retention Schedule Status', 'records', 'draft',     'Draft',     10, 1),
  ('rm_schedule_status', 'Retention Schedule Status', 'records', 'approved',  'Approved',  20, 1),
  ('rm_schedule_status', 'Retention Schedule Status', 'records', 'effective', 'In force',  30, 1),
  ('rm_schedule_status', 'Retention Schedule Status', 'records', 'superseded','Superseded',40, 1),
  ('rm_schedule_status', 'Retention Schedule Status', 'records', 'withdrawn', 'Withdrawn', 50, 1),
  ('rm_schedule_status', 'Retention Schedule Status', 'records', 'active',    'Active',    25, 1),
  ('rm_schedule_status', 'Retention Schedule Status', 'records', 'expired',   'Expired',   60, 1);

-- Disposal action workflow status codes.
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`) VALUES
  ('rm_disposal_status', 'Disposal Status', 'records', 'pending',     'Pending review',           10, 1),
  ('rm_disposal_status', 'Disposal Status', 'records', 'recommended', 'Recommended',              20, 1),
  ('rm_disposal_status', 'Disposal Status', 'records', 'approved',    'Approved',                 30, 1),
  ('rm_disposal_status', 'Disposal Status', 'records', 'legal_hold',  'On legal hold',            40, 1),
  ('rm_disposal_status', 'Disposal Status', 'records', 'rejected',    'Rejected',                 50, 1),
  ('rm_disposal_status', 'Disposal Status', 'records', 'executed',    'Executed',                 60, 1),
  ('rm_disposal_status', 'Disposal Status', 'records', 'verified',    'Verified',                 70, 1),
  ('rm_disposal_status', 'Disposal Status', 'records', 'cancelled',   'Cancelled',                80, 1);

-- File plan node types.
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`) VALUES
  ('rm_node_type', 'File Plan Node Type', 'records', 'function',   'Function',   10, 1),
  ('rm_node_type', 'File Plan Node Type', 'records', 'activity',   'Activity',   20, 1),
  ('rm_node_type', 'File Plan Node Type', 'records', 'series',     'Series',     30, 1),
  ('rm_node_type', 'File Plan Node Type', 'records', 'subseries',  'Sub-series', 40, 1),
  ('rm_node_type', 'File Plan Node Type', 'records', 'class',      'Class',      50, 1);

-- Review schedule decision codes (P2.4).
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`) VALUES
  ('rm_review_decision', 'Review Decision', 'records', 'retain_extend', 'Retain - extend retention', 10, 1),
  ('rm_review_decision', 'Review Decision', 'records', 'retain_review', 'Retain - schedule next review', 20, 1),
  ('rm_review_decision', 'Review Decision', 'records', 'dispose',       'Trigger disposal action',    30, 1),
  ('rm_review_decision', 'Review Decision', 'records', 'transfer',      'Transfer to archives',       40, 1),
  ('rm_review_decision', 'Review Decision', 'records', 'no_change',     'No change',                  50, 1);

-- Compliance frameworks (P2.8).
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`) VALUES
  ('rm_compliance_framework', 'Compliance Framework', 'records', 'iso_15489',      'ISO 15489 (Records management)',   10, 1),
  ('rm_compliance_framework', 'Compliance Framework', 'records', 'iso_16175',      'ISO 16175 (ERM principles)',       20, 1),
  ('rm_compliance_framework', 'Compliance Framework', 'records', 'moreq2010',      'MoReq2010',                        30, 1),
  ('rm_compliance_framework', 'Compliance Framework', 'records', 'dod_5015_2',     'DoD 5015.2',                       40, 1),
  ('rm_compliance_framework', 'Compliance Framework', 'records', 'iso_30300',      'ISO 30300 (MSR)',                  50, 1),
  ('rm_compliance_framework', 'Compliance Framework', 'records', 'iso_23081',      'ISO 23081 (Metadata for records)', 60, 1);

-- Classification rule types (P4.2).
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`) VALUES
  ('rm_classification_rule_type', 'Classification Rule Type', 'records', 'folder_path', 'Folder path match',  10, 1),
  ('rm_classification_rule_type', 'Classification Rule Type', 'records', 'workspace',   'Workspace match',    20, 1),
  ('rm_classification_rule_type', 'Classification Rule Type', 'records', 'tag',         'Tag match',          30, 1),
  ('rm_classification_rule_type', 'Classification Rule Type', 'records', 'mime_type',   'MIME type match',    40, 1),
  ('rm_classification_rule_type', 'Classification Rule Type', 'records', 'metadata',    'Metadata match',     50, 1),
  ('rm_classification_rule_type', 'Classification Rule Type', 'records', 'department',  'Department fallback',60, 1);

-- Email capture sources (P2.6).
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`) VALUES
  ('rm_email_capture_source', 'Email Capture Source', 'records', 'imap',     'IMAP polling',     10, 1),
  ('rm_email_capture_source', 'Email Capture Source', 'records', 'smtp_drop','SMTP dropbox',     20, 1),
  ('rm_email_capture_source', 'Email Capture Source', 'records', 'eml_upload','EML file upload', 30, 1),
  ('rm_email_capture_source', 'Email Capture Source', 'records', 'msg_upload','MSG file upload', 40, 1);

-- Disposal manifests (list sent to the approving authority). Also seeded by migration 2026_12_01_150000.
INSERT IGNORE INTO `ahg_dropdown` (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_active`) VALUES
  ('rm_manifest_status', 'Disposal manifest status', 'records', 'draft', 'Draft', 10, 1),
  ('rm_manifest_status', 'Disposal manifest status', 'records', 'submitted', 'Sent to the authority', 20, 1),
  ('rm_manifest_status', 'Disposal manifest status', 'records', 'decided', 'Decided', 30, 1),
  ('rm_manifest_status', 'Disposal manifest status', 'records', 'completed', 'Completed', 40, 1),
  ('rm_manifest_status', 'Disposal manifest status', 'records', 'cancelled', 'Cancelled', 50, 1),
  ('rm_manifest_decision', 'Disposal manifest decision', 'records', 'pending', 'Waiting', 10, 1),
  ('rm_manifest_decision', 'Disposal manifest decision', 'records', 'approved', 'Approved', 20, 1),
  ('rm_manifest_decision', 'Disposal manifest decision', 'records', 'refused', 'Refused', 30, 1),
  ('rm_manifest_decision', 'Disposal manifest decision', 'records', 'held', 'Held back', 40, 1);

-- Form vocabularies moved out of hard-coded <option> lists, second pass (Dec 2026).
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('rm_fileplan_status', 'File plan node status', 'records_management', 'active', 'Active', 10, 0, 1, NULL, NOW(), NOW()),
  ('rm_fileplan_status', 'File plan node status', 'records_management', 'closed', 'Closed', 20, 0, 1, NULL, NOW(), NOW()),
  ('rm_fileplan_status', 'File plan node status', 'records_management', 'deprecated', 'Deprecated', 30, 0, 1, NULL, NOW(), NOW()),
  ('rm_fileplan_disposal_action', 'File plan disposal action', 'records_management', 'destroy', 'Destroy', 10, 0, 1, NULL, NOW(), NOW()),
  ('rm_fileplan_disposal_action', 'File plan disposal action', 'records_management', 'transfer', 'Transfer', 20, 0, 1, NULL, NOW(), NOW()),
  ('rm_fileplan_disposal_action', 'File plan disposal action', 'records_management', 'archive', 'Archive', 30, 0, 1, NULL, NOW(), NOW()),
  ('rm_fileplan_disposal_action', 'File plan disposal action', 'records_management', 'review', 'Review', 40, 0, 1, NULL, NOW(), NOW()),
  ('rm_class_retention_trigger', 'Disposal class retention trigger', 'records_management', 'creation_date', 'Creation Date', 10, 0, 1, NULL, NOW(), NOW()),
  ('rm_class_retention_trigger', 'Disposal class retention trigger', 'records_management', 'last_modified', 'Last Modified', 20, 0, 1, NULL, NOW(), NOW()),
  ('rm_class_retention_trigger', 'Disposal class retention trigger', 'records_management', 'closure_date', 'Closure Date', 30, 0, 1, NULL, NOW(), NOW()),
  ('rm_class_retention_trigger', 'Disposal class retention trigger', 'records_management', 'event_date', 'Event Date', 40, 0, 1, NULL, NOW(), NOW()),
  ('rm_class_retention_trigger', 'Disposal class retention trigger', 'records_management', 'cutoff_date', 'Cutoff Date', 50, 0, 1, NULL, NOW(), NOW()),
  ('rm_class_disposal_action', 'Disposal class disposal action', 'records_management', 'destroy', 'Destroy', 10, 0, 1, NULL, NOW(), NOW()),
  ('rm_class_disposal_action', 'Disposal class disposal action', 'records_management', 'transfer', 'Transfer', 20, 0, 1, NULL, NOW(), NOW()),
  ('rm_class_disposal_action', 'Disposal class disposal action', 'records_management', 'review', 'Review', 30, 0, 1, NULL, NOW(), NOW()),
  ('rm_class_disposal_action', 'Disposal class disposal action', 'records_management', 'retain', 'Retain Permanently', 40, 0, 1, NULL, NOW(), NOW()),
  ('rm_class_disposal_action', 'Disposal class disposal action', 'records_management', 'archive', 'Archive', 50, 0, 1, NULL, NOW(), NOW());

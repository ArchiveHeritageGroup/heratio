-- ahg-cdpa dropdown seed. Loaded on fresh installs; the values are managed in the
-- Dropdown Manager (/admin/dropdowns) afterwards.

-- Form vocabularies moved out of hard-coded <option> lists (Dropdown Manager rule, Dec 2026).
-- Stored values are unchanged; INSERT IGNORE on (taxonomy, code) leaves edited rows alone.
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('cdpa_processing_category', 'Processing activity category', 'privacy_compliance', 'hr', 'HR/Employment', 10, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_processing_category', 'Processing activity category', 'privacy_compliance', 'customer', 'Customer Data', 20, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_processing_category', 'Processing activity category', 'privacy_compliance', 'marketing', 'Marketing', 30, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_processing_category', 'Processing activity category', 'privacy_compliance', 'research', 'Research', 40, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_processing_category', 'Processing activity category', 'privacy_compliance', 'operations', 'Operations', 50, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_processing_category', 'Processing activity category', 'privacy_compliance', 'archive', 'Archives', 60, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_processing_category', 'Processing activity category', 'privacy_compliance', 'other', 'Other', 70, 0, 1, NULL, NOW(), NOW()),
  ('legal_basis', 'Legal basis', 'provenance_rights', 'consent', 'Consent', 10, 0, 1, NULL, NOW(), NOW()),
  ('legal_basis', 'Legal basis', 'provenance_rights', 'contract', 'Contractual Necessity', 20, 0, 1, NULL, NOW(), NOW()),
  ('legal_basis', 'Legal basis', 'provenance_rights', 'legal_obligation', 'Legal Obligation', 30, 0, 1, NULL, NOW(), NOW()),
  ('legal_basis', 'Legal basis', 'provenance_rights', 'vital_interest', 'Vital Interest', 40, 0, 1, NULL, NOW(), NOW()),
  ('legal_basis', 'Legal basis', 'provenance_rights', 'public_interest', 'Public Interest', 50, 0, 1, NULL, NOW(), NOW()),
  ('legal_basis', 'Legal basis', 'provenance_rights', 'legitimate_interest', 'Legitimate Interest', 60, 0, 1, NULL, NOW(), NOW());

-- Form vocabularies moved out of hard-coded <option> lists, second pass (Dec 2026).
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('cdpa_breach_type', 'CDPA breach type', 'privacy_compliance', 'unauthorized_access', 'Unauthorized Access', 10, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_breach_type', 'CDPA breach type', 'privacy_compliance', 'data_theft', 'Data Theft', 20, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_breach_type', 'CDPA breach type', 'privacy_compliance', 'accidental_disclosure', 'Accidental Disclosure', 30, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_breach_type', 'CDPA breach type', 'privacy_compliance', 'loss', 'Loss of Data/Equipment', 40, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_breach_type', 'CDPA breach type', 'privacy_compliance', 'ransomware', 'Ransomware/Malware', 50, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_breach_type', 'CDPA breach type', 'privacy_compliance', 'phishing', 'Phishing Attack', 60, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_breach_type', 'CDPA breach type', 'privacy_compliance', 'system_failure', 'System Failure', 70, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_breach_type', 'CDPA breach type', 'privacy_compliance', 'other', 'Other', 80, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_request_type', 'CDPA data subject request type', 'privacy_compliance', 'access', 'Access - Obtain copy of personal data', 10, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_request_type', 'CDPA data subject request type', 'privacy_compliance', 'rectification', 'Rectification - Correct inaccurate data', 20, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_request_type', 'CDPA data subject request type', 'privacy_compliance', 'erasure', 'Erasure - Delete personal data', 30, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_request_type', 'CDPA data subject request type', 'privacy_compliance', 'restriction', 'Restriction - Limit processing', 40, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_request_type', 'CDPA data subject request type', 'privacy_compliance', 'portability', 'Portability - Data transfer', 50, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_request_type', 'CDPA data subject request type', 'privacy_compliance', 'objection', 'Objection - Object to processing', 60, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_verification_method', 'CDPA identity verification method', 'privacy_compliance', 'id_document', 'ID Document', 10, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_verification_method', 'CDPA identity verification method', 'privacy_compliance', 'email_verification', 'Email Verification', 20, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_verification_method', 'CDPA identity verification method', 'privacy_compliance', 'in_person', 'In Person', 30, 0, 1, NULL, NOW(), NOW()),
  ('cdpa_verification_method', 'CDPA identity verification method', 'privacy_compliance', 'other', 'Other', 40, 0, 1, NULL, NOW(), NOW());

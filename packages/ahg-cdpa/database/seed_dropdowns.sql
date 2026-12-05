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

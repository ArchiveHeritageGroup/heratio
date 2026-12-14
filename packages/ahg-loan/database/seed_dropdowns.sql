-- ahg-loan dropdown seed. Loaded on fresh installs; the values are managed in the
-- Dropdown Manager (/admin/dropdowns) afterwards.

-- Form vocabularies moved out of hard-coded <option> lists (Dropdown Manager rule, Dec 2026).
-- Stored values are unchanged; INSERT IGNORE on (taxonomy, code) leaves edited rows alone.
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('loan_sector', 'Loan sector', 'exhibition_loan', 'museum', 'Museum', 10, 0, 1, NULL, NOW(), NOW()),
  ('loan_sector', 'Loan sector', 'exhibition_loan', 'archive', 'Archive', 20, 0, 1, NULL, NOW(), NOW()),
  ('loan_sector', 'Loan sector', 'exhibition_loan', 'library', 'Library', 30, 0, 1, NULL, NOW(), NOW()),
  ('loan_sector', 'Loan sector', 'exhibition_loan', 'gallery', 'Gallery', 40, 0, 1, NULL, NOW(), NOW()),
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'exhibition', 'Exhibition', 10, 0, 1, NULL, NOW(), NOW()),
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'research', 'Research', 20, 0, 1, NULL, NOW(), NOW()),
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'conservation', 'Conservation', 30, 0, 1, NULL, NOW(), NOW()),
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'photography', 'Photography', 40, 0, 1, NULL, NOW(), NOW()),
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'education', 'Education', 50, 0, 1, NULL, NOW(), NOW()),
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'display', 'Display', 60, 0, 1, NULL, NOW(), NOW()),
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'other', 'Other', 70, 0, 1, NULL, NOW(), NOW()),
  -- Purposes of loans created from artwork placement requests (ahg-artwork-request).
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'office', 'Office placement', 80, 0, 1, NULL, NOW(), NOW()),
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'boardroom', 'Boardroom placement', 90, 0, 1, NULL, NOW(), NOW()),
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'shared workspace', 'Shared workspace placement', 100, 0, 1, NULL, NOW(), NOW()),
  ('loan_purpose', 'Loan purpose', 'exhibition_loan', 'event', 'Event placement', 110, 0, 1, NULL, NOW(), NOW()),
  ('loan_agreement_insurance_type', 'Loan insurance responsibility', 'exhibition_loan', 'borrower', 'Borrower', 10, 0, 1, NULL, NOW(), NOW()),
  ('loan_agreement_insurance_type', 'Loan insurance responsibility', 'exhibition_loan', 'lender', 'Lender', 20, 0, 1, NULL, NOW(), NOW()),
  ('loan_agreement_insurance_type', 'Loan insurance responsibility', 'exhibition_loan', 'shared', 'Shared', 30, 0, 1, NULL, NOW(), NOW()),
  ('loan_agreement_insurance_type', 'Loan insurance responsibility', 'exhibition_loan', 'waived', 'Waived', 40, 0, 1, NULL, NOW(), NOW()),
  ('loan_agreement_insurance_type', 'Loan insurance responsibility', 'exhibition_loan', 'government_indemnity', 'Government Indemnity', 50, 0, 1, NULL, NOW(), NOW()),
  ('loan_currency', 'Loan currency', 'exhibition_loan', 'ZAR', 'ZAR', 10, 0, 1, NULL, NOW(), NOW()),
  ('loan_currency', 'Loan currency', 'exhibition_loan', 'USD', 'USD', 20, 0, 1, NULL, NOW(), NOW()),
  ('loan_currency', 'Loan currency', 'exhibition_loan', 'EUR', 'EUR', 30, 0, 1, NULL, NOW(), NOW()),
  ('loan_currency', 'Loan currency', 'exhibition_loan', 'GBP', 'GBP', 40, 0, 1, NULL, NOW(), NOW());

-- Form vocabularies moved out of hard-coded <option> lists, second pass (Dec 2026).
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('loan_document_type', 'Loan document type', 'exhibition_loan', 'agreement', 'Loan Agreement', 10, 0, 1, NULL, NOW(), NOW()),
  ('loan_document_type', 'Loan document type', 'exhibition_loan', 'insurance', 'Insurance Certificate', 20, 0, 1, NULL, NOW(), NOW()),
  ('loan_document_type', 'Loan document type', 'exhibition_loan', 'condition_report', 'Condition Report', 30, 0, 1, NULL, NOW(), NOW()),
  ('loan_document_type', 'Loan document type', 'exhibition_loan', 'facility_report', 'Facility Report', 40, 0, 1, NULL, NOW(), NOW()),
  ('loan_document_type', 'Loan document type', 'exhibition_loan', 'correspondence', 'Correspondence', 50, 0, 1, NULL, NOW(), NOW()),
  ('loan_document_type', 'Loan document type', 'exhibition_loan', 'invoice', 'Invoice', 60, 0, 1, NULL, NOW(), NOW()),
  ('loan_document_type', 'Loan document type', 'exhibition_loan', 'receipt', 'Receipt', 70, 0, 1, NULL, NOW(), NOW()),
  ('loan_document_type', 'Loan document type', 'exhibition_loan', 'customs', 'Customs Document', 80, 0, 1, NULL, NOW(), NOW()),
  ('loan_document_type', 'Loan document type', 'exhibition_loan', 'other', 'Other', 90, 0, 1, NULL, NOW(), NOW());

-- Values the loan code acts on (type, workflow status, tour commitment), Dec 2026.
-- Same rows as database/migrations/2026_12_08_000001_seed_loan_workflow_dropdowns.php.
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('loan_type', 'Loan Type', 'exhibition_loan', 'out', 'Outgoing (lending)', 10, 0, 1, NULL, NOW(), NOW()),
  ('loan_type', 'Loan Type', 'exhibition_loan', 'in', 'Incoming (borrowing)', 20, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'draft', 'Draft', 10, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'submitted', 'Submitted', 12, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'under_review', 'Under Review', 14, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'approved', 'Approved', 30, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'preparing', 'Preparing', 32, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'dispatched', 'Dispatched', 34, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'in_transit', 'In Transit', 50, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'received', 'Received', 52, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'on_loan', 'On Loan', 54, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'return_requested', 'Return Requested', 56, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'returned', 'Returned', 70, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'closed', 'Closed', 72, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'rejected', 'Rejected', 76, 0, 1, NULL, NOW(), NOW()),
  ('loan_status', 'Loan Status', 'exhibition_loan', 'cancelled', 'Cancelled', 80, 0, 1, NULL, NOW(), NOW()),
  ('loan_tour_status', 'Tour booking commitment', 'exhibition_loan', 'committed', 'Committed (firm)', 10, 0, 1, NULL, NOW(), NOW()),
  ('loan_tour_status', 'Tour booking commitment', 'exhibition_loan', 'tentative', 'Tentative (pencilled in)', 20, 0, 1, NULL, NOW(), NOW());

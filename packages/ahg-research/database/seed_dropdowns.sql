-- ============================================================================
-- Research Plugin - Dropdown Seed
-- Run on fresh install: mysql -u root heratio < packages/ahg-research/database/seed_dropdowns.sql
-- Or via artisan: php artisan ahg:seed-research-dropdowns
--
-- Uses INSERT IGNORE - safe to run multiple times.
-- ============================================================================

INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('assertion_type', 'Assertion Type', 'research', 'biographical', 'Biographical', NULL, NULL, 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('assertion_type', 'Assertion Type', 'research', 'chronological', 'Chronological', NULL, NULL, 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('assertion_type', 'Assertion Type', 'research', 'spatial', 'Spatial', NULL, NULL, 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('assertion_type', 'Assertion Type', 'research', 'relational', 'Relational', NULL, NULL, 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('assertion_type', 'Assertion Type', 'research', 'attributive', 'Attributive', NULL, NULL, 50, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('booking_status', 'Booking Status', 'access_research', 'pending', 'Pending', '#ffc107', NULL, 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('booking_status', 'Booking Status', 'access_research', 'confirmed', 'Confirmed', '#28a745', NULL, 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('booking_status', 'Booking Status', 'access_research', 'cancelled', 'Cancelled', '#dc3545', NULL, 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('booking_status', 'Booking Status', 'access_research', 'completed', 'Completed', '#6c757d', NULL, 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('booking_status', 'Booking Status', 'access_research', 'no_show', 'No Show', '#343a40', NULL, 50, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('completeness_level', 'Completeness Level', 'research', 'stub', 'Stub', NULL, NULL, 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('completeness_level', 'Completeness Level', 'research', 'minimal', 'Minimal', NULL, NULL, 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('completeness_level', 'Completeness Level', 'research', 'partial', 'Partial', NULL, NULL, 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('completeness_level', 'Completeness Level', 'research', 'full', 'Full', NULL, NULL, 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('correspondence_sender_type', 'Correspondence Sender', 'research', 'staff', 'Staff', '#0d6efd', 'user-tie', 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('correspondence_sender_type', 'Correspondence Sender', 'research', 'researcher', 'Researcher', '#198754', 'user', 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('correspondence_sender_type', 'Correspondence Sender', 'research', 'system', 'System', '#6c757d', 'robot', 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('custody_condition', 'Custody Condition', 'research', 'excellent', 'Excellent', '#28a745', 'star', 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('custody_condition', 'Custody Condition', 'research', 'good', 'Good', '#20c997', 'thumbs-up', 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('custody_condition', 'Custody Condition', 'research', 'fair', 'Fair', '#ffc107', 'minus-circle', 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('custody_condition', 'Custody Condition', 'research', 'poor', 'Poor', '#fd7e14', 'exclamation-triangle', 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('custody_condition', 'Custody Condition', 'research', 'critical', 'Critical', '#dc3545', 'skull-crossbones', 50, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('custody_handoff_type', 'Custody Handoff Type', 'research', 'checkout', 'Checkout', '#fd7e14', 'arrow-right-from-bracket', 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('custody_handoff_type', 'Custody Handoff Type', 'research', 'checkin', 'Check-in', '#28a745', 'arrow-right-to-bracket', 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('custody_handoff_type', 'Custody Handoff Type', 'research', 'transfer', 'Transfer', '#6f42c1', 'right-left', 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('custody_handoff_type', 'Custody Handoff Type', 'research', 'return_to_storage', 'Return to Storage', '#0dcaf0', 'warehouse', 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('custody_handoff_type', 'Custody Handoff Type', 'research', 'condition_check', 'Condition Check', '#ffc107', 'stethoscope', 50, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('domain', 'Domain', 'research', 'archival', 'Archival', NULL, NULL, 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('domain', 'Domain', 'research', 'library', 'Library', NULL, NULL, 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('domain', 'Domain', 'research', 'museum', 'Museum', NULL, NULL, 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('domain', 'Domain', 'research', 'general', 'General', NULL, NULL, 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('reproduction_type', 'Reproduction Type', 'reproduction', 'photocopy', 'Photocopy', '#007bff', NULL, 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('reproduction_type', 'Reproduction Type', 'reproduction', 'scan', 'Scan', '#28a745', NULL, 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('reproduction_type', 'Reproduction Type', 'reproduction', 'photograph', 'Photograph', '#6f42c1', NULL, 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('reproduction_type', 'Reproduction Type', 'reproduction', 'digital_copy', 'Digital Copy', '#fd7e14', NULL, 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('reproduction_type', 'Reproduction Type', 'reproduction', 'transcription', 'Transcription', '#17a2b8', NULL, 50, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('reproduction_type', 'Reproduction Type', 'reproduction', 'certification', 'Certification', '#ffc107', NULL, 60, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('reproduction_type', 'Reproduction Type', 'reproduction', 'other', 'Other', '#6c757d', NULL, 70, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('reproduction_type', 'Reproduction Type', 'reproduction', 'digital_scan', 'Digital Scan', NULL, NULL, 80, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('reproduction_type', 'Reproduction Type', 'reproduction', 'certified_copy', 'Certified Copy', NULL, NULL, 90, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('reproduction_type', 'Reproduction Type', 'reproduction', 'microfilm', 'Microfilm', NULL, NULL, 100, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_closure_reason', 'Closure Reason', 'research', 'fulfilled', 'Fulfilled', '#28a745', 'check-circle', 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_closure_reason', 'Closure Reason', 'research', 'cancelled_by_user', 'Cancelled by User', '#6c757d', 'user-slash', 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_closure_reason', 'Closure Reason', 'research', 'denied', 'Denied', '#dc3545', 'ban', 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_closure_reason', 'Closure Reason', 'research', 'no_response', 'No Response', '#fd7e14', 'clock', 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_closure_reason', 'Closure Reason', 'research', 'duplicate', 'Duplicate', '#6c757d', 'clone', 50, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_lifecycle_status', 'Request Lifecycle Status', 'research', 'submitted', 'Submitted', '#3498db', 'paper-plane', 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_lifecycle_status', 'Request Lifecycle Status', 'research', 'pending_triage', 'Pending Triage', '#f39c12', 'clipboard-question', 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_lifecycle_status', 'Request Lifecycle Status', 'research', 'triage_approved', 'Triage Approved', '#27ae60', 'clipboard-check', 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_lifecycle_status', 'Request Lifecycle Status', 'research', 'triage_denied', 'Triage Denied', '#e74c3c', 'ban', 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_lifecycle_status', 'Request Lifecycle Status', 'research', 'needs_information', 'Needs Information', '#9b59b6', 'circle-question', 50, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_lifecycle_status', 'Request Lifecycle Status', 'research', 'in_fulfilment', 'In Fulfilment', '#2980b9', 'gears', 60, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_lifecycle_status', 'Request Lifecycle Status', 'research', 'delivered', 'Delivered', '#27ae60', 'check-circle', 70, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_lifecycle_status', 'Request Lifecycle Status', 'research', 'closed', 'Closed', '#6c757d', 'lock', 80, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_triage_decision', 'Triage Decision', 'research', 'approved', 'Approved', '#28a745', 'check', 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_triage_decision', 'Triage Decision', 'research', 'denied', 'Denied', '#dc3545', 'times', 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_triage_decision', 'Triage Decision', 'research', 'needs_info', 'Needs Information', '#ffc107', 'question', 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'reference_inquiry', 'Reference Inquiry', '#17a2b8', 'magnifying-glass', 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'reproduction_copy', 'Reproduction Copy', '#6f42c1', 'copy', 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'certified_copy', 'Certified Copy', '#e83e8c', 'certificate', 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'reading_room_access', 'Reading Room Access', '#20c997', 'book-open', 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'remote_access', 'Remote Access', '#fd7e14', 'globe', 50, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'clearance', 'Clearance', NULL, NULL, 60, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'access', 'Access', NULL, NULL, 60, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'reading_room', 'Reading Room', NULL, NULL, 60, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'material', 'Material', NULL, NULL, 60, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'view', 'View', NULL, NULL, 60, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'object', 'Object', NULL, NULL, 70, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'rectification', 'Rectification', NULL, NULL, 70, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'reproduction', 'Reproduction', NULL, NULL, 70, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'download', 'Download', NULL, NULL, 70, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'repository', 'Repository', NULL, NULL, 80, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'erasure', 'Erasure', NULL, NULL, 80, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'loan', 'Loan', NULL, NULL, 80, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'print', 'Print', NULL, NULL, 80, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'authority', 'Authority', NULL, NULL, 90, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'clearance_upgrade', 'Clearance Upgrade', NULL, NULL, 90, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'researcher', 'Researcher', NULL, NULL, 100, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'portability', 'Portability', NULL, NULL, 100, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'compartment_access', 'Compartment Access', NULL, NULL, 100, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'restriction', 'Restriction', NULL, NULL, 110, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'objection', 'Objection', NULL, NULL, 110, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'renewal', 'Renewal', NULL, NULL, 110, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('request_type', 'Request Type', 'research', 'withdraw_consent', 'Withdraw Consent', NULL, NULL, 120, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('research_status', 'Research Status', 'access_research', 'not_started', 'Not Started', '#6c757d', NULL, 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('research_status', 'Research Status', 'access_research', 'in_progress', 'In Progress', '#007bff', NULL, 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('research_status', 'Research Status', 'access_research', 'complete', 'Complete', '#28a745', NULL, 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('research_status', 'Research Status', 'access_research', 'inconclusive', 'Inconclusive', '#ffc107', NULL, 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('resource_type', 'Resource Type', 'research', 'collection', 'Collection', NULL, NULL, 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('resource_type', 'Resource Type', 'research', 'saved_search', 'Saved Search', NULL, NULL, 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('resource_type', 'Resource Type', 'research', 'annotation', 'Annotation', NULL, NULL, 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('resource_type', 'Resource Type', 'research', 'bibliography', 'Bibliography', NULL, NULL, 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('resource_type', 'Resource Type', 'research', 'object', 'Object', NULL, NULL, 50, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('resource_type', 'Resource Type', 'research', 'external_link', 'External Link', NULL, NULL, 60, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('resource_type', 'Resource Type', 'research', 'document', 'Document', NULL, NULL, 70, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('resource_type', 'Resource Type', 'research', 'note', 'Note', NULL, NULL, 80, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('seat_type', 'Seat Type', 'access_research', 'standard', 'Standard', '#007bff', NULL, 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('seat_type', 'Seat Type', 'access_research', 'accessible', 'Accessible', '#28a745', NULL, 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('seat_type', 'Seat Type', 'access_research', 'computer', 'Computer', '#6f42c1', NULL, 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('seat_type', 'Seat Type', 'access_research', 'microfilm', 'Microfilm', '#fd7e14', NULL, 40, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('seat_type', 'Seat Type', 'access_research', 'oversize', 'Oversize', '#17a2b8', NULL, 50, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('seat_type', 'Seat Type', 'access_research', 'quiet', 'Quiet', '#ffc107', NULL, 60, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('seat_type', 'Seat Type', 'access_research', 'group', 'Group', '#e83e8c', NULL, 70, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('share_type', 'Share Type', 'research', 'view', 'View', NULL, NULL, 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('share_type', 'Share Type', 'research', 'contribute', 'Contribute', NULL, NULL, 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('share_type', 'Share Type', 'research', 'full', 'Full', NULL, NULL, 30, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('shared_via', 'Shared Via', 'research', 'link', 'Link', NULL, NULL, 10, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('shared_via', 'Shared Via', 'research', 'email', 'Email', NULL, NULL, 20, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_active, created_at) VALUES ('shared_via', 'Shared Via', 'research', 'direct', 'Direct', NULL, NULL, 30, 1, NOW());

-- Form vocabularies moved out of hard-coded <option> lists (Dropdown Manager rule, Dec 2026).
-- Stored values are unchanged; INSERT IGNORE on (taxonomy, code) leaves edited rows alone.
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('research_odrl_target_type', 'ODRL policy target type', 'research', 'archival_description', 'Archival Description', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_target_type', 'ODRL policy target type', 'research', 'collection', 'Collection', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_target_type', 'ODRL policy target type', 'research', 'project', 'Project', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_target_type', 'ODRL policy target type', 'research', 'snapshot', 'Snapshot', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_target_type', 'ODRL policy target type', 'research', 'annotation', 'Annotation', 50, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_target_type', 'ODRL policy target type', 'research', 'assertion', 'Assertion', 60, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_policy_type', 'ODRL policy type', 'research', 'permission', 'Permission', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_policy_type', 'ODRL policy type', 'research', 'prohibition', 'Prohibition', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_policy_type', 'ODRL policy type', 'research', 'obligation', 'Obligation', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_action_type', 'ODRL action type', 'research', 'use', 'Use', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_action_type', 'ODRL action type', 'research', 'reproduce', 'Reproduce', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_action_type', 'ODRL action type', 'research', 'distribute', 'Distribute', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_action_type', 'ODRL action type', 'research', 'modify', 'Modify', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_action_type', 'ODRL action type', 'research', 'archive', 'Archive', 50, 0, 1, NULL, NOW(), NOW()),
  ('research_odrl_action_type', 'ODRL action type', 'research', 'display', 'Display', 60, 0, 1, NULL, NOW(), NOW());

-- Form vocabularies moved out of hard-coded <option> lists, second pass (Dec 2026).
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('research_er_status', 'Entity resolution status', 'research', 'proposed', 'Proposed', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_er_status', 'Entity resolution status', 'research', 'accepted', 'Accepted', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_er_status', 'Entity resolution status', 'research', 'rejected', 'Rejected', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_er_relationship_type', 'Entity resolution relationship', 'research', 'sameAs', 'sameAs (identical entities)', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_er_relationship_type', 'Entity resolution relationship', 'research', 'relatedTo', 'relatedTo (associated entities)', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_er_relationship_type', 'Entity resolution relationship', 'research', 'partOf', 'partOf (hierarchical)', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_er_relationship_type', 'Entity resolution relationship', 'research', 'memberOf', 'memberOf (group membership)', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_er_match_method', 'Entity resolution match method', 'research', 'manual', 'Manual', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_er_match_method', 'Entity resolution match method', 'research', 'name_similarity', 'Name Similarity', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_er_match_method', 'Entity resolution match method', 'research', 'identifier_match', 'Identifier Match', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_er_match_method', 'Entity resolution match method', 'research', 'authority_record', 'Authority Record', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_purpose', 'Reproduction purpose', 'research', 'Academic Research', 'Academic Research', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_purpose', 'Reproduction purpose', 'research', 'Publication', 'Publication', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_purpose', 'Reproduction purpose', 'research', 'Exhibition', 'Exhibition', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_purpose', 'Reproduction purpose', 'research', 'Documentary/Film', 'Documentary/Film', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_purpose', 'Reproduction purpose', 'research', 'Personal Use', 'Personal Use', 50, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_purpose', 'Reproduction purpose', 'research', 'Commercial Use', 'Commercial Use', 60, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_purpose', 'Reproduction purpose', 'research', 'Other', 'Other', 70, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_delivery', 'Reproduction delivery method', 'research', 'digital', 'Digital Download', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_delivery', 'Reproduction delivery method', 'research', 'email', 'Email', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_delivery', 'Reproduction delivery method', 'research', 'physical', 'Physical Copy (Post)', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_delivery', 'Reproduction delivery method', 'research', 'collect', 'Collect in Person', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_urgency', 'Reproduction urgency', 'research', 'normal', 'Normal (10-15 working days)', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_urgency', 'Reproduction urgency', 'research', 'high', 'High Priority (5-7 working days)', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_reproduction_urgency', 'Reproduction urgency', 'research', 'rush', 'Rush (2-3 working days) - additional fee', 30, 0, 1, NULL, NOW(), NOW()),
  ('person_title', 'Personal title', 'research', 'Mr', 'Mr', 10, 0, 1, NULL, NOW(), NOW()),
  ('person_title', 'Personal title', 'research', 'Mrs', 'Mrs', 20, 0, 1, NULL, NOW(), NOW()),
  ('person_title', 'Personal title', 'research', 'Ms', 'Ms', 30, 0, 1, NULL, NOW(), NOW()),
  ('person_title', 'Personal title', 'research', 'Dr', 'Dr', 40, 0, 1, NULL, NOW(), NOW()),
  ('person_title', 'Personal title', 'research', 'Prof', 'Prof', 50, 0, 1, NULL, NOW(), NOW()),
  ('research_affiliation_type', 'Researcher affiliation type', 'research', 'academic', 'Academic', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_affiliation_type', 'Researcher affiliation type', 'research', 'government', 'Government', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_affiliation_type', 'Researcher affiliation type', 'research', 'independent', 'Independent', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_affiliation_type', 'Researcher affiliation type', 'research', 'corporate', 'Corporate', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_affiliation_type', 'Researcher affiliation type', 'research', 'private', 'Private Organization', 50, 0, 1, NULL, NOW(), NOW()),
  ('research_affiliation_type', 'Researcher affiliation type', 'research', 'student', 'Student', 60, 0, 1, NULL, NOW(), NOW()),
  ('research_affiliation_type', 'Researcher affiliation type', 'research', 'school', 'School (learner or educator)', 70, 0, 1, NULL, NOW(), NOW()),
  ('research_affiliation_type', 'Researcher affiliation type', 'research', 'other', 'Other', 80, 0, 1, NULL, NOW(), NOW()),
  ('research_project_resource_type', 'Project resource type', 'research', 'external_link', 'External Link', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_project_resource_type', 'Project resource type', 'research', 'archive_record', 'Archive Record', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_project_resource_type', 'Project resource type', 'research', 'document', 'Document', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_project_resource_type', 'Project resource type', 'research', 'reference', 'Reference', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_document_template_type', 'Document template type', 'research', 'research_report', 'Research Report', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_document_template_type', 'Document template type', 'research', 'finding_aid', 'Finding Aid', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_document_template_type', 'Document template type', 'research', 'accession_form', 'Accession Form', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_document_template_type', 'Document template type', 'research', 'condition_report', 'Condition Report', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_document_template_type', 'Document template type', 'research', 'other', 'Other', 50, 0, 1, NULL, NOW(), NOW()),
  ('research_visit_purpose', 'Walk-in visit purpose', 'research', 'research', 'Research', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_visit_purpose', 'Walk-in visit purpose', 'research', 'genealogy', 'Genealogy', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_visit_purpose', 'Walk-in visit purpose', 'research', 'academic', 'Academic', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_visit_purpose', 'Walk-in visit purpose', 'research', 'personal', 'Personal Interest', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_visit_purpose', 'Walk-in visit purpose', 'research', 'professional', 'Professional', 50, 0, 1, NULL, NOW(), NOW()),
  ('research_visit_purpose', 'Walk-in visit purpose', 'research', 'other', 'Other', 60, 0, 1, NULL, NOW(), NOW()),
  ('research_annotation_type', 'Annotation type', 'research', 'comment', 'Comment', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_annotation_type', 'Annotation type', 'research', 'transcription', 'Transcription', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_annotation_type', 'Annotation type', 'research', 'translation', 'Translation', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_annotation_type', 'Annotation type', 'research', 'description', 'Description', 40, 0, 1, NULL, NOW(), NOW()),
  ('research_annotation_type', 'Annotation type', 'research', 'question', 'Question', 50, 0, 1, NULL, NOW(), NOW()),
  ('research_annotation_type', 'Annotation type', 'research', 'correction', 'Correction', 60, 0, 1, NULL, NOW(), NOW()),
  ('research_journal_entry_type', 'Journal entry type', 'research', 'manual', 'Manual', 10, 0, 1, NULL, NOW(), NOW()),
  ('research_journal_entry_type', 'Journal entry type', 'research', 'observation', 'Observation', 20, 0, 1, NULL, NOW(), NOW()),
  ('research_journal_entry_type', 'Journal entry type', 'research', 'finding', 'Finding', 30, 0, 1, NULL, NOW(), NOW()),
  ('research_journal_entry_type', 'Journal entry type', 'research', 'reflection', 'Reflection', 40, 0, 1, NULL, NOW(), NOW()),
  ('custody_return_condition', 'Custody return condition', 'research', 'good', 'Good', 10, 0, 1, NULL, NOW(), NOW()),
  ('custody_return_condition', 'Custody return condition', 'research', 'fair', 'Fair', 20, 0, 1, NULL, NOW(), NOW()),
  ('custody_return_condition', 'Custody return condition', 'research', 'damaged', 'Damaged', 30, 0, 1, NULL, NOW(), NOW()),
  ('custody_return_condition', 'Custody return condition', 'research', 'missing_pages', 'Missing Pages', 40, 0, 1, NULL, NOW(), NOW());

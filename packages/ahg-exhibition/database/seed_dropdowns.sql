-- ============================================================================
-- ahg-exhibition - Dropdown seed
-- Idempotent: INSERT IGNORE. Run: mysql -u root heratio < packages/ahg-exhibition/database/seed_dropdowns.sql
--
-- heratio#1219 - "reconstruction assembly montage": the per-reconstruction
-- montage style. Sourced from ahg_dropdown so the admin select reads the
-- Dropdown Manager (no hardcoded <option> list).
--
-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
-- Licensed under the GNU Affero General Public License v3.0 or later.
-- ============================================================================

-- reconstruction_montage_style
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('reconstruction_montage_style', 'Reconstruction Montage Style', 'exhibition', 'assembly', 'Assembly (fragments accrete into the whole)', '#0d6efd', 'layer-group', 10, 1, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('reconstruction_montage_style', 'Reconstruction Montage Style', 'exhibition', 'timelapse', 'Time-lapse (dated states cross-fade)', '#198754', 'clock-history', 20, 0, 1, NOW());

-- Exhibition events, sections and storylines. Without these the event,
-- section and storyline forms reject every value, so nothing can be added on
-- a fresh install. Codes and labels match the PSIS exhibition plugin and the
-- values existing installs already hold.

-- exhibition_event_type
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'opening', 'Opening', '#28a745', NULL, 10, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'closing', 'Closing', '#dc3545', NULL, 20, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'tour', 'Tour', '#007bff', NULL, 30, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'lecture', 'Lecture', '#6f42c1', NULL, 40, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'workshop', 'Workshop', '#fd7e14', NULL, 50, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'performance', 'Performance', '#e83e8c', NULL, 60, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'family', 'Family Event', '#20c997', NULL, 70, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'school', 'School Event', '#ffc107', NULL, 80, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'vip', 'VIP Event', '#343a40', NULL, 90, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'press', 'Press Event', '#17a2b8', NULL, 100, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_event_type', 'Exhibition Event Type', 'exhibition_loan', 'other', 'Other', '#6c757d', NULL, 110, 0, 1, NOW());

-- exhibition_section_type
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_section_type', 'Exhibition Section Type', 'exhibition_loan', 'gallery', 'Gallery', '#007bff', NULL, 10, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_section_type', 'Exhibition Section Type', 'exhibition_loan', 'room', 'Room', '#28a745', NULL, 20, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_section_type', 'Exhibition Section Type', 'exhibition_loan', 'alcove', 'Alcove', '#6f42c1', NULL, 30, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_section_type', 'Exhibition Section Type', 'exhibition_loan', 'corridor', 'Corridor', '#fd7e14', NULL, 40, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_section_type', 'Exhibition Section Type', 'exhibition_loan', 'outdoor', 'Outdoor', '#28a745', NULL, 50, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_section_type', 'Exhibition Section Type', 'exhibition_loan', 'virtual', 'Virtual', '#17a2b8', NULL, 60, 0, 1, NOW());

-- exhibition_narrative_type
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'thematic', 'Thematic', '#007bff', NULL, 10, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'chronological', 'Chronological', '#28a745', NULL, 20, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'biographical', 'Biographical', '#6f42c1', NULL, 30, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'geographical', 'Geographical', '#fd7e14', NULL, 40, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'technique', 'Technique', '#17a2b8', NULL, 50, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'custom', 'Custom', '#6c757d', NULL, 60, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'general', 'General', '#ffc107', NULL, 70, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'guided_tour', 'Guided Tour', '#e83e8c', NULL, 80, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'self_guided', 'Self-Guided', '#20c997', NULL, 90, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'educational', 'Educational', '#343a40', NULL, 100, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'accessible', 'Accessible', '#28a745', NULL, 110, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_narrative_type', 'Exhibition Narrative Type', 'exhibition_loan', 'highlights', 'Highlights', '#dc3545', NULL, 120, 0, 1, NOW());

-- target_audience
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('target_audience', 'Target Audience', 'people', 'general', 'General', '#007bff', NULL, 10, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('target_audience', 'Target Audience', 'people', 'children', 'Children', '#ffc107', NULL, 20, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('target_audience', 'Target Audience', 'people', 'students', 'Students', '#17a2b8', NULL, 30, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('target_audience', 'Target Audience', 'people', 'specialists', 'Specialists', '#6f42c1', NULL, 40, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('target_audience', 'Target Audience', 'people', 'all', 'All', '#28a745', NULL, 50, 0, 1, NOW());

-- exhibition_media_usage - what an exhibition image is for (installation view,
-- poster, press shot ...). Codes match the exhibition_media.usage_type column.
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_media_usage', 'Exhibition Media Usage', 'exhibition_loan', 'installation', 'Installation view', '#198754', NULL, 10, 1, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_media_usage', 'Exhibition Media Usage', 'exhibition_loan', 'documentation', 'Documentation', '#6c757d', NULL, 20, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_media_usage', 'Exhibition Media Usage', 'exhibition_loan', 'promotional', 'Promotional', '#0d6efd', NULL, 30, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_media_usage', 'Exhibition Media Usage', 'exhibition_loan', 'press', 'Press', '#17a2b8', NULL, 40, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_media_usage', 'Exhibition Media Usage', 'exhibition_loan', 'catalog', 'Catalogue', '#6f42c1', NULL, 50, 0, 1, NOW());
INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, color, icon, sort_order, is_default, is_active, created_at) VALUES ('exhibition_media_usage', 'Exhibition Media Usage', 'exhibition_loan', 'internal', 'Internal only', '#343a40', NULL, 60, 0, 1, NOW());

-- ahg-museum dropdown seed. Loaded on fresh installs; the values are managed in the
-- Dropdown Manager (/admin/dropdowns) afterwards.

-- Form vocabularies moved out of hard-coded <option> lists (Dropdown Manager rule, Dec 2026).
-- Stored values are unchanged; INSERT IGNORE on (taxonomy, code) leaves edited rows alone.
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('cco_title_type', 'CCO title type', 'forms_metadata', 'repository', 'Repository (assigned by institution)', 10, 0, 1, NULL, NOW(), NOW()),
  ('cco_title_type', 'CCO title type', 'forms_metadata', 'creator', 'Creator (given by artist)', 20, 0, 1, NULL, NOW(), NOW()),
  ('cco_title_type', 'CCO title type', 'forms_metadata', 'inscribed', 'Inscribed (found on work)', 30, 0, 1, NULL, NOW(), NOW()),
  ('cco_title_type', 'CCO title type', 'forms_metadata', 'popular', 'Popular (commonly known)', 40, 0, 1, NULL, NOW(), NOW()),
  ('cco_title_type', 'CCO title type', 'forms_metadata', 'descriptive', 'Descriptive (based on subject)', 50, 0, 1, NULL, NOW(), NOW()),
  ('cco_title_type', 'CCO title type', 'forms_metadata', 'former', 'Former (previously used)', 60, 0, 1, NULL, NOW(), NOW()),
  ('cco_title_type', 'CCO title type', 'forms_metadata', 'translated', 'Translated', 70, 0, 1, NULL, NOW(), NOW()),
  ('cco_title_type', 'CCO title type', 'forms_metadata', 'series', 'Series title', 80, 0, 1, NULL, NOW(), NOW()),
  ('cco_attribution_qualifier', 'CCO attribution qualifier', 'forms_metadata', 'attributed_to', 'Attributed to', 10, 0, 1, NULL, NOW(), NOW()),
  ('cco_attribution_qualifier', 'CCO attribution qualifier', 'forms_metadata', 'workshop_of', 'Workshop of', 20, 0, 1, NULL, NOW(), NOW()),
  ('cco_attribution_qualifier', 'CCO attribution qualifier', 'forms_metadata', 'studio_of', 'Studio of', 30, 0, 1, NULL, NOW(), NOW()),
  ('cco_attribution_qualifier', 'CCO attribution qualifier', 'forms_metadata', 'circle_of', 'Circle of', 40, 0, 1, NULL, NOW(), NOW()),
  ('cco_attribution_qualifier', 'CCO attribution qualifier', 'forms_metadata', 'school_of', 'School of', 50, 0, 1, NULL, NOW(), NOW()),
  ('cco_attribution_qualifier', 'CCO attribution qualifier', 'forms_metadata', 'follower_of', 'Follower of', 60, 0, 1, NULL, NOW(), NOW()),
  ('cco_attribution_qualifier', 'CCO attribution qualifier', 'forms_metadata', 'manner_of', 'Manner of', 70, 0, 1, NULL, NOW(), NOW()),
  ('cco_attribution_qualifier', 'CCO attribution qualifier', 'forms_metadata', 'after', 'After', 80, 0, 1, NULL, NOW(), NOW()),
  ('cco_attribution_qualifier', 'CCO attribution qualifier', 'forms_metadata', 'copy_after', 'Copy after', 90, 0, 1, NULL, NOW(), NOW()),
  ('museum_condition_summary', 'Museum condition summary', 'forms_metadata', 'excellent', 'Excellent', 10, 0, 1, NULL, NOW(), NOW()),
  ('museum_condition_summary', 'Museum condition summary', 'forms_metadata', 'good', 'Good', 20, 0, 1, NULL, NOW(), NOW()),
  ('museum_condition_summary', 'Museum condition summary', 'forms_metadata', 'fair', 'Fair', 30, 0, 1, NULL, NOW(), NOW()),
  ('museum_condition_summary', 'Museum condition summary', 'forms_metadata', 'poor', 'Poor', 40, 0, 1, NULL, NOW(), NOW()),
  ('museum_condition_summary', 'Museum condition summary', 'forms_metadata', 'needs conservation', 'Needs conservation', 50, 0, 1, NULL, NOW(), NOW()),
  ('physical_extent_unit', 'Item extent unit', 'forms_metadata', 'items', 'Items', 10, 0, 1, NULL, NOW(), NOW()),
  ('physical_extent_unit', 'Item extent unit', 'forms_metadata', 'pages', 'Pages', 20, 0, 1, NULL, NOW(), NOW()),
  ('physical_extent_unit', 'Item extent unit', 'forms_metadata', 'folders', 'Folders', 30, 0, 1, NULL, NOW(), NOW()),
  ('physical_extent_unit', 'Item extent unit', 'forms_metadata', 'boxes', 'Boxes', 40, 0, 1, NULL, NOW(), NOW()),
  ('physical_extent_unit', 'Item extent unit', 'forms_metadata', 'cm', 'cm', 50, 0, 1, NULL, NOW(), NOW()),
  ('physical_extent_unit', 'Item extent unit', 'forms_metadata', 'm', 'metres', 60, 0, 1, NULL, NOW(), NOW()),
  ('physical_extent_unit', 'Item extent unit', 'forms_metadata', 'cubic_m', 'cubic metres', 70, 0, 1, NULL, NOW(), NOW()),
  ('condition_rating', 'Condition rating', 'condition', 'excellent', 'Excellent', 10, 0, 1, NULL, NOW(), NOW()),
  ('condition_rating', 'Condition rating', 'condition', 'good', 'Good', 20, 0, 1, NULL, NOW(), NOW()),
  ('condition_rating', 'Condition rating', 'condition', 'fair', 'Fair', 30, 0, 1, NULL, NOW(), NOW()),
  ('condition_rating', 'Condition rating', 'condition', 'poor', 'Poor', 40, 0, 1, NULL, NOW(), NOW()),
  ('condition_rating', 'Condition rating', 'condition', 'critical', 'Critical', 50, 0, 1, NULL, NOW(), NOW()),
  ('physical_access_status', 'Physical access status', 'vendor', 'available', 'Available', 10, 0, 1, NULL, NOW(), NOW()),
  ('physical_access_status', 'Physical access status', 'vendor', 'in_use', 'In Use', 20, 0, 1, NULL, NOW(), NOW()),
  ('physical_access_status', 'Physical access status', 'vendor', 'restricted', 'Restricted', 30, 0, 1, NULL, NOW(), NOW()),
  ('physical_access_status', 'Physical access status', 'vendor', 'offsite', 'Offsite', 40, 0, 1, NULL, NOW(), NOW()),
  ('physical_access_status', 'Physical access status', 'vendor', 'missing', 'Missing', 50, 0, 1, NULL, NOW(), NOW());

-- Museum form's own lists for Object Template fields (work type qualifier, CCO 2.1.1;
-- impression quality, CCO 10.4; related work relationship, CCO 14). Same starting
-- values as the gallery lists; each sector's list is then edited on its own.
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('museum_work_type_qualifier', 'Museum work type qualifier', 'forms_metadata', 'possibly', 'Possibly', 10, 0, 1, NULL, NOW(), NOW()),
  ('museum_work_type_qualifier', 'Museum work type qualifier', 'forms_metadata', 'probably', 'Probably', 20, 0, 1, NULL, NOW(), NOW()),
  ('museum_work_type_qualifier', 'Museum work type qualifier', 'forms_metadata', 'formerly classified as', 'Formerly classified as', 30, 0, 1, NULL, NOW(), NOW()),
  ('museum_impression_quality', 'Museum print impression quality', 'forms_metadata', 'excellent', 'Excellent', 10, 0, 1, NULL, NOW(), NOW()),
  ('museum_impression_quality', 'Museum print impression quality', 'forms_metadata', 'very_good', 'Very good', 20, 0, 1, NULL, NOW(), NOW()),
  ('museum_impression_quality', 'Museum print impression quality', 'forms_metadata', 'good', 'Good', 30, 0, 1, NULL, NOW(), NOW()),
  ('museum_impression_quality', 'Museum print impression quality', 'forms_metadata', 'fair', 'Fair', 40, 0, 1, NULL, NOW(), NOW()),
  ('museum_impression_quality', 'Museum print impression quality', 'forms_metadata', 'poor', 'Poor', 50, 0, 1, NULL, NOW(), NOW()),
  ('museum_relationship_type', 'Museum related work relationship', 'forms_metadata', 'study_for', 'Study for', 10, 0, 1, NULL, NOW(), NOW()),
  ('museum_relationship_type', 'Museum related work relationship', 'forms_metadata', 'copy_of', 'Copy of', 20, 0, 1, NULL, NOW(), NOW()),
  ('museum_relationship_type', 'Museum related work relationship', 'forms_metadata', 'copy_after', 'Copy after', 30, 0, 1, NULL, NOW(), NOW()),
  ('museum_relationship_type', 'Museum related work relationship', 'forms_metadata', 'pendant_to', 'Pendant to', 40, 0, 1, NULL, NOW(), NOW()),
  ('museum_relationship_type', 'Museum related work relationship', 'forms_metadata', 'part_of', 'Part of (series)', 50, 0, 1, NULL, NOW(), NOW()),
  ('museum_relationship_type', 'Museum related work relationship', 'forms_metadata', 'variant_of', 'Variant of', 60, 0, 1, NULL, NOW(), NOW()),
  ('museum_relationship_type', 'Museum related work relationship', 'forms_metadata', 'model_for', 'Model for', 70, 0, 1, NULL, NOW(), NOW()),
  ('museum_relationship_type', 'Museum related work relationship', 'forms_metadata', 'related_to', 'Related to', 80, 0, 1, NULL, NOW(), NOW());

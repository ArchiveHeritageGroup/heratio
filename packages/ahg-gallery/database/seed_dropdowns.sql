-- ahg-gallery dropdown seed. Loaded on fresh installs; the values are managed in the
-- Dropdown Manager (/admin/dropdowns) afterwards.

-- Form vocabularies moved out of hard-coded <option> lists (Dropdown Manager rule, Dec 2026).
-- Stored values are unchanged; INSERT IGNORE on (taxonomy, code) leaves edited rows alone.
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('gallery_work_type_qualifier', 'Work type qualifier', 'forms_metadata', 'possibly', 'Possibly', 10, 0, 1, NULL, NOW(), NOW()),
  ('gallery_work_type_qualifier', 'Work type qualifier', 'forms_metadata', 'probably', 'Probably', 20, 0, 1, NULL, NOW(), NOW()),
  ('gallery_work_type_qualifier', 'Work type qualifier', 'forms_metadata', 'formerly classified as', 'Formerly classified as', 30, 0, 1, NULL, NOW(), NOW()),
  ('gallery_impression_quality', 'Print impression quality', 'forms_metadata', 'excellent', 'Excellent', 10, 0, 1, NULL, NOW(), NOW()),
  ('gallery_impression_quality', 'Print impression quality', 'forms_metadata', 'very_good', 'Very good', 20, 0, 1, NULL, NOW(), NOW()),
  ('gallery_impression_quality', 'Print impression quality', 'forms_metadata', 'good', 'Good', 30, 0, 1, NULL, NOW(), NOW()),
  ('gallery_impression_quality', 'Print impression quality', 'forms_metadata', 'fair', 'Fair', 40, 0, 1, NULL, NOW(), NOW()),
  ('gallery_impression_quality', 'Print impression quality', 'forms_metadata', 'poor', 'Poor', 50, 0, 1, NULL, NOW(), NOW()),
  ('gallery_relationship_type', 'Related work relationship', 'forms_metadata', 'study_for', 'Study for', 10, 0, 1, NULL, NOW(), NOW()),
  ('gallery_relationship_type', 'Related work relationship', 'forms_metadata', 'copy_of', 'Copy of', 20, 0, 1, NULL, NOW(), NOW()),
  ('gallery_relationship_type', 'Related work relationship', 'forms_metadata', 'copy_after', 'Copy after', 30, 0, 1, NULL, NOW(), NOW()),
  ('gallery_relationship_type', 'Related work relationship', 'forms_metadata', 'pendant_to', 'Pendant to', 40, 0, 1, NULL, NOW(), NOW()),
  ('gallery_relationship_type', 'Related work relationship', 'forms_metadata', 'part_of', 'Part of (series)', 50, 0, 1, NULL, NOW(), NOW()),
  ('gallery_relationship_type', 'Related work relationship', 'forms_metadata', 'variant_of', 'Variant of', 60, 0, 1, NULL, NOW(), NOW()),
  ('gallery_relationship_type', 'Related work relationship', 'forms_metadata', 'model_for', 'Model for', 70, 0, 1, NULL, NOW(), NOW()),
  ('gallery_relationship_type', 'Related work relationship', 'forms_metadata', 'related_to', 'Related to', 80, 0, 1, NULL, NOW(), NOW());

-- Form vocabularies moved out of hard-coded <option> lists, second pass (Dec 2026).
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('gallery_venue_type', 'Gallery venue type', 'forms_metadata', 'gallery', 'Gallery', 10, 0, 1, NULL, NOW(), NOW()),
  ('gallery_venue_type', 'Gallery venue type', 'forms_metadata', 'museum', 'Museum', 20, 0, 1, NULL, NOW(), NOW()),
  ('gallery_venue_type', 'Gallery venue type', 'forms_metadata', 'university', 'University', 30, 0, 1, NULL, NOW(), NOW()),
  ('gallery_venue_type', 'Gallery venue type', 'forms_metadata', 'private', 'Private', 40, 0, 1, NULL, NOW(), NOW()),
  ('gallery_venue_type', 'Gallery venue type', 'forms_metadata', 'other', 'Other', 50, 0, 1, NULL, NOW(), NOW());

-- Gallery valuations (Dec 2026): valuation type and currency. Codes match gallery_valuation.valuation_type / currency.
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('gallery_valuation_type', 'Gallery valuation type', 'forms_metadata', 'insurance', 'Insurance', 10, 1, 1, NULL, NOW(), NOW()),
  ('gallery_valuation_type', 'Gallery valuation type', 'forms_metadata', 'market', 'Market', 20, 0, 1, NULL, NOW(), NOW()),
  ('gallery_valuation_type', 'Gallery valuation type', 'forms_metadata', 'replacement', 'Replacement', 30, 0, 1, NULL, NOW(), NOW()),
  ('gallery_valuation_type', 'Gallery valuation type', 'forms_metadata', 'fair_market', 'Fair market', 40, 0, 1, NULL, NOW(), NOW()),
  ('gallery_valuation_type', 'Gallery valuation type', 'forms_metadata', 'auction_estimate', 'Auction estimate', 50, 0, 1, NULL, NOW(), NOW()),
  ('gallery_valuation_type', 'Gallery valuation type', 'forms_metadata', 'probate', 'Probate', 60, 0, 1, NULL, NOW(), NOW()),
  ('gallery_valuation_type', 'Gallery valuation type', 'forms_metadata', 'donation', 'Donation', 70, 0, 1, NULL, NOW(), NOW()),
  ('gallery_valuation_currency', 'Gallery valuation currency', 'forms_metadata', 'ZAR', 'ZAR', 10, 1, 1, NULL, NOW(), NOW()),
  ('gallery_valuation_currency', 'Gallery valuation currency', 'forms_metadata', 'USD', 'USD', 20, 0, 1, NULL, NOW(), NOW()),
  ('gallery_valuation_currency', 'Gallery valuation currency', 'forms_metadata', 'EUR', 'EUR', 30, 0, 1, NULL, NOW(), NOW()),
  ('gallery_valuation_currency', 'Gallery valuation currency', 'forms_metadata', 'GBP', 'GBP', 40, 0, 1, NULL, NOW(), NOW());

-- Gallery venue security level (Dec 2026). Codes are stored in gallery_venue.security_level.
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('gallery_venue_security_level', 'Gallery venue security level', 'forms_metadata', 'basic', 'Basic', 10, 0, 1, NULL, NOW(), NOW()),
  ('gallery_venue_security_level', 'Gallery venue security level', 'forms_metadata', 'standard', 'Standard', 20, 1, 1, NULL, NOW(), NOW()),
  ('gallery_venue_security_level', 'Gallery venue security level', 'forms_metadata', 'high', 'High', 30, 0, 1, NULL, NOW(), NOW()),
  ('gallery_venue_security_level', 'Gallery venue security level', 'forms_metadata', 'maximum', 'Maximum', 40, 0, 1, NULL, NOW(), NOW());

-- Gallery artist type (gallery_artist.artist_type). The artist form offered a
-- hard-coded list of practices here; the column holds these four codes (Dec 2026).
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('artist_type', 'Artist Type', 'people', 'individual', 'Individual', 10, 1, 1, NULL, NOW(), NOW()),
  ('artist_type', 'Artist Type', 'people', 'collective', 'Collective', 20, 0, 1, NULL, NOW(), NOW()),
  ('artist_type', 'Artist Type', 'people', 'studio', 'Studio', 30, 0, 1, NULL, NOW(), NOW()),
  ('artist_type', 'Artist Type', 'people', 'anonymous', 'Anonymous', 40, 0, 1, NULL, NOW(), NOW());

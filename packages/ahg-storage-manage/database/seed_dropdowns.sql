-- ahg-storage-manage dropdown seed: storage location types, managed in the
-- Dropdown Manager (/admin/dropdowns) so institutions add their own levels.
-- Capacity units: taxonomy storage_capacity_unit (StorageLocationService::UNIT_TAXONOMY).
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `created_at`, `updated_at`) VALUES
  ('storage_location_type', 'Storage Location Type', 'core', 'building',     'Building',     10, 0, 1, NOW(), NOW()),
  ('storage_location_type', 'Storage Location Type', 'core', 'floor',        'Floor',        20, 0, 1, NOW(), NOW()),
  ('storage_location_type', 'Storage Location Type', 'core', 'room',         'Room',         30, 1, 1, NOW(), NOW()),
  ('storage_location_type', 'Storage Location Type', 'core', 'aisle',        'Aisle',        40, 0, 1, NOW(), NOW()),
  ('storage_location_type', 'Storage Location Type', 'core', 'bay',          'Bay',          50, 0, 1, NOW(), NOW()),
  ('storage_location_type', 'Storage Location Type', 'core', 'rack',         'Rack',         60, 0, 1, NOW(), NOW()),
  ('storage_location_type', 'Storage Location Type', 'core', 'shelf',        'Shelf',        70, 0, 1, NOW(), NOW()),
  ('storage_location_type', 'Storage Location Type', 'core', 'container',    'Container',    80, 0, 1, NOW(), NOW()),
  ('storage_location_type', 'Storage Location Type', 'core', 'storage_unit', 'Storage Unit', 90, 0, 1, NOW(), NOW());

-- Form vocabularies moved out of hard-coded <option> lists, second pass (Dec 2026).
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('storage_capacity_unit', 'Storage capacity unit', 'storage', 'boxes', 'Boxes', 10, 0, 1, NULL, NOW(), NOW()),
  ('storage_capacity_unit', 'Storage capacity unit', 'storage', 'files', 'Files', 20, 0, 1, NULL, NOW(), NOW()),
  ('storage_capacity_unit', 'Storage capacity unit', 'storage', 'folders', 'Folders', 30, 0, 1, NULL, NOW(), NOW()),
  ('storage_capacity_unit', 'Storage capacity unit', 'storage', 'items', 'Items', 40, 0, 1, NULL, NOW(), NOW()),
  ('storage_capacity_unit', 'Storage capacity unit', 'storage', 'volumes', 'Volumes', 50, 0, 1, NULL, NOW(), NOW()),
  ('storage_capacity_unit', 'Storage capacity unit', 'storage', 'metres', 'Linear metres', 60, 0, 1, NULL, NOW(), NOW()),
  ('storage_capacity_unit', 'Storage capacity unit', 'storage', 'shelves', 'Shelves', 70, 0, 1, NULL, NOW(), NOW()),
  ('storage_capacity_unit', 'Storage capacity unit', 'storage', 'cubic_meters', 'Cubic meters', 80, 0, 1, NULL, NOW(), NOW()),
  ('storage_status', 'Storage location status', 'storage', 'active', 'Active', 10, 0, 1, NULL, NOW(), NOW()),
  ('storage_status', 'Storage location status', 'storage', 'full', 'Full', 20, 0, 1, NULL, NOW(), NOW()),
  ('storage_status', 'Storage location status', 'storage', 'maintenance', 'Under Maintenance', 30, 0, 1, NULL, NOW(), NOW()),
  ('storage_status', 'Storage location status', 'storage', 'decommissioned', 'Decommissioned', 40, 0, 1, NULL, NOW(), NOW()),
  ('storage_security_level', 'Storage security level', 'storage', 'public', 'Public', 10, 0, 1, NULL, NOW(), NOW()),
  ('storage_security_level', 'Storage security level', 'storage', 'restricted', 'Restricted', 20, 0, 1, NULL, NOW(), NOW()),
  ('storage_security_level', 'Storage security level', 'storage', 'confidential', 'Confidential', 30, 0, 1, NULL, NOW(), NOW()),
  ('storage_security_level', 'Storage security level', 'storage', 'secure', 'Secure', 40, 0, 1, NULL, NOW(), NOW()),
  ('storage_security_level', 'Storage security level', 'storage', 'vault', 'Vault', 50, 0, 1, NULL, NOW(), NOW());

-- Strongroom capacity units (StrongroomService::UNIT_TAXONOMY), moved out of a
-- hard-coded class constant (Dec 2026 QA). The codes are the ones strongrooms
-- have always stored.
INSERT IGNORE INTO `ahg_dropdown`
  (`taxonomy`, `taxonomy_label`, `taxonomy_section`, `code`, `label`, `sort_order`, `is_default`, `is_active`, `metadata`, `created_at`, `updated_at`) VALUES
  ('strongroom_capacity_unit', 'Strongroom capacity unit', 'storage', 'linear_meters', 'Linear meters', 10, 1, 1, NULL, NOW(), NOW()),
  ('strongroom_capacity_unit', 'Strongroom capacity unit', 'storage', 'shelves', 'Shelves', 20, 0, 1, NULL, NOW(), NOW()),
  ('strongroom_capacity_unit', 'Strongroom capacity unit', 'storage', 'boxes', 'Boxes', 30, 0, 1, NULL, NOW(), NOW()),
  ('strongroom_capacity_unit', 'Strongroom capacity unit', 'storage', 'cubic_meters', 'Cubic meters', 40, 0, 1, NULL, NOW(), NOW());

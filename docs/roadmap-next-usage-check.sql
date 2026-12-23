-- Heratio stable-line usage check (read-only). Run on each site's own database
-- before a module is marked Preview or Deprecated in docs/roadmap-heratio-2.0.md.
-- Only SELECT statements. A table missing on a site raises an error for that
-- line only when run with mysql --force; a missing table means "not used".
--
--   mysql --force <database> < docs/roadmap-next-usage-check.sql
--
-- A Preview candidate with any non-zero count, or switched on, stays Stable on
-- that site, and the mark is withdrawn.

SELECT 'switches' AS section, name, is_enabled, status
  FROM atom_plugin
 WHERE name IN ('ahgMultiTenantPlugin','ahgFederationPlugin','ahgICIPPlugin',
                'ahgReliabilityCodingPlugin','ahgMetadataExtractionPlugin',
                'sfDrupalPlugin','sfWebBrowserPlugin','sfThumbnailPlugin','sfPropelPlugin',
                'sfHistoryPlugin','sfTranslatePlugin','qtSwordPlugin','arDominionPlugin',
                'arDominionB5Plugin','arArchivesCanadaPlugin','arCasPlugin','arOidcPlugin',
                'arOaiPlugin')
 ORDER BY name;

SELECT 'multi-tenant' AS module, (SELECT COUNT(*) FROM ahg_tenant) tenants, (SELECT COUNT(*) FROM ahg_tenant_user) tenant_users;
SELECT 'federation' AS module, (SELECT COUNT(*) FROM federation_peer) peers, (SELECT COUNT(*) FROM federation_member) members, (SELECT COUNT(*) FROM federation_union_record) union_records, (SELECT COUNT(*) FROM federation_harvest_session) harvests;
SELECT 'icip' AS module, (SELECT COUNT(*) FROM icip_community) communities, (SELECT COUNT(*) FROM icip_consent) consents, (SELECT COUNT(*) FROM icip_cultural_notice) notices, (SELECT COUNT(*) FROM icip_label_assignment_log) label_assignments, (SELECT COUNT(*) FROM icip_hub_project) hub_projects;
SELECT 'reliability-coding' AS module, (SELECT COUNT(*) FROM reliability_project) projects, (SELECT COUNT(*) FROM reliability_coding) codings;
SELECT 'metadata-extraction' AS module, (SELECT COUNT(*) FROM metadata_extraction_log) runs;

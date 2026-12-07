# Upstream PREMIS schema

`premis-v3-0.xsd` is the official PREMIS 3.0 XML schema published by the
Library of Congress, stored here unchanged so PREMIS output can be validated
offline.

- Source: https://www.loc.gov/standards/premis/v3/premis-v3-0.xsd
  (byte-identical to https://www.loc.gov/standards/premis/premis.xsd on the fetch date)
- Fetched: 7 December 2026
- SHA-256: `03b8a77a20b32b882ad799e12262671d07ad18210c60233f4e613a1289491cba`
- Imports: none (the schema is self-contained, so no xlink or other schema is needed)

`PremisXmlSerializer::validate()` and `tests/Feature/PremisExportTest.php`
validate against this file. It replaced the permissive stand-in from issue
#653 Phase 1, which is no longer used.

To refresh, download the file again from the source URL, compare the
checksum, and update the date and checksum above.

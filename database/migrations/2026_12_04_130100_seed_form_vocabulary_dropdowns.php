<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Dropdown Manager rule: enumerated form values come from ahg_dropdown, not
 * from <option> lists written into the views. This seeds the vocabularies the
 * DAM, ODRL policy, loan, museum, gallery, NMMZ and CDPA forms now read, so existing
 * installs get them (fresh installs also load each package's
 * database/seed_dropdowns.sql, which carries the same rows).
 *
 * Codes are exactly the values the forms always stored, so existing records
 * keep matching. insertOrIgnore on (taxonomy, code) never overwrites a row an
 * administrator already edited. For taxonomies that already existed without
 * <optgroup> grouping, metadata.group is filled in only where metadata is
 * still empty.
 */
return new class extends Migration
{
    /** [taxonomy, taxonomy label, section, [[code, label, group?], ...]] */
    public const TAXONOMIES = [
        ['dam_asset_type', 'DAM asset type', 'digital_media', [['photo', 'Photo / Image', 'Image'], ['artwork', 'Artwork / Painting', 'Image'], ['scan', 'Scan / Digitized', 'Image'], ['documentary', 'Documentary', 'Video / Film'], ['feature', 'Feature Film', 'Video / Film'], ['short', 'Short Film', 'Video / Film'], ['news', 'News / Footage', 'Video / Film'], ['interview', 'Interview', 'Video / Film'], ['home_movie', 'Home Movie', 'Video / Film'], ['oral_history', 'Oral History', 'Audio'], ['music', 'Music Recording', 'Audio'], ['podcast', 'Podcast / Radio', 'Audio'], ['speech', 'Speech / Lecture', 'Audio'], ['document', 'Document / PDF', 'Document'], ['manuscript', 'Manuscript', 'Document']]],
        ['dam_color_type', 'DAM colour type', 'digital_media', [['Color', 'Color'], ['Black & White', 'Black & White'], ['Sepia', 'Sepia'], ['Mixed', 'Mixed']]],
        ['dam_iptc_license_type', 'IPTC licence type', 'digital_media', [['All Rights Reserved', 'All Rights Reserved'], ['Creative Commons BY', 'Creative Commons BY'], ['CC BY-SA', 'CC BY-SA'], ['CC BY-NC', 'CC BY-NC'], ['CC BY-NC-SA', 'CC BY-NC-SA'], ['CC BY-ND', 'CC BY-ND'], ['CC BY-NC-ND', 'CC BY-NC-ND'], ['Public Domain', 'Public Domain'], ['Editorial Use Only', 'Editorial Use Only'], ['Rights Managed', 'Rights Managed'], ['Royalty Free', 'Royalty Free']]],
        ['dam_model_release_status', 'IPTC model release status', 'digital_media', [['None', 'None'], ['Not Applicable', 'Not Applicable'], ['Unlimited Model Release', 'Unlimited Model Release'], ['Limited Model Release', 'Limited Model Release']]],
        ['dam_property_release_status', 'IPTC property release status', 'digital_media', [['None', 'None'], ['Not Applicable', 'Not Applicable'], ['Unlimited Property Release', 'Unlimited Property Release'], ['Limited Property Release', 'Limited Property Release']]],
        ['dam_holding_condition', 'DAM holding condition', 'digital_media', [['unknown', 'Unknown'], ['excellent', 'Excellent'], ['good', 'Good'], ['fair', 'Fair'], ['poor', 'Poor'], ['deteriorating', 'Deteriorating']]],
        ['version_type', 'Version type', 'digital_media', [['language', 'Language'], ['format', 'Format'], ['restoration', 'Restoration'], ['directors_cut', 'Director\'s Cut'], ['censored', 'Censored'], ['other', 'Other']]],
        ['dam_access_status', 'DAM access status', 'digital_media', [['unknown', 'Unknown'], ['available', 'Available'], ['restricted', 'Restricted'], ['preservation_only', 'Preservation Only'], ['digitized_available', 'Digitized'], ['on_request', 'On Request'], ['staff_only', 'Staff Only']]],
        ['dam_format_type', 'DAM format type', 'digital_media', [['35mm', '35mm', 'Film'], ['16mm', '16mm', 'Film'], ['8mm', '8mm', 'Film'], ['Super8', 'Super 8', 'Film'], ['Nitrate', 'Nitrate', 'Film'], ['Safety', 'Safety', 'Film'], ['Polyester', 'Polyester', 'Film'], ['VHS', 'VHS', 'Video'], ['Betacam', 'Betacam', 'Video'], ['U-matic', 'U-matic', 'Video'], ['DV', 'DV', 'Video'], ['DVD', 'DVD', 'Digital'], ['Blu-ray', 'Blu-ray', 'Digital'], ['LaserDisc', 'LaserDisc', 'Digital'], ['Digital_File', 'Digital File', 'Digital'], ['DCP', 'DCP', 'Digital'], ['ProRes', 'ProRes', 'Digital'], ['Audio_Reel', 'Audio Reel', 'Audio'], ['Audio_Cassette', 'Audio Cassette', 'Audio'], ['Vinyl', 'Vinyl', 'Audio'], ['CD', 'CD', 'Audio'], ['Other', 'Other']]],
        ['dam_link_type', 'DAM external link type', 'digital_media', [['ESAT', 'ESAT', 'South African'], ['SAFILM', 'SA Film', 'South African'], ['NFVSA', 'NFVSA', 'South African'], ['IMDb', 'IMDb', 'Film Databases'], ['BFI', 'BFI', 'Film Databases'], ['AFI', 'AFI', 'Film Databases'], ['Letterboxd', 'Letterboxd', 'Film Databases'], ['MUBI', 'MUBI', 'Film Databases'], ['Filmography', 'Filmography', 'Film Databases'], ['Wikipedia', 'Wikipedia', 'Knowledge Bases'], ['Wikidata', 'Wikidata', 'Knowledge Bases'], ['VIAF', 'VIAF', 'Knowledge Bases'], ['YouTube', 'YouTube', 'Media Platforms'], ['Vimeo', 'Vimeo', 'Media Platforms'], ['Archive_org', 'Archive.org', 'Media Platforms'], ['Review', 'Review', 'Other'], ['Academic', 'Academic', 'Other'], ['Press', 'Press', 'Other'], ['Other', 'Other', 'Other']]],
        ['research_odrl_target_type', 'ODRL policy target type', 'research', [['archival_description', 'Archival Description'], ['collection', 'Collection'], ['project', 'Project'], ['snapshot', 'Snapshot'], ['annotation', 'Annotation'], ['assertion', 'Assertion']]],
        ['research_odrl_policy_type', 'ODRL policy type', 'research', [['permission', 'Permission'], ['prohibition', 'Prohibition'], ['obligation', 'Obligation']]],
        ['research_odrl_action_type', 'ODRL action type', 'research', [['use', 'Use'], ['reproduce', 'Reproduce'], ['distribute', 'Distribute'], ['modify', 'Modify'], ['archive', 'Archive'], ['display', 'Display']]],
        ['loan_sector', 'Loan sector', 'exhibition_loan', [['museum', 'Museum'], ['archive', 'Archive'], ['library', 'Library'], ['gallery', 'Gallery']]],
        ['loan_purpose', 'Loan purpose', 'exhibition_loan', [['exhibition', 'Exhibition'], ['research', 'Research'], ['conservation', 'Conservation'], ['photography', 'Photography'], ['education', 'Education'], ['display', 'Display'], ['other', 'Other']]],
        ['loan_agreement_insurance_type', 'Loan insurance responsibility', 'exhibition_loan', [['borrower', 'Borrower'], ['lender', 'Lender'], ['shared', 'Shared'], ['waived', 'Waived'], ['government_indemnity', 'Government Indemnity']]],
        ['loan_currency', 'Loan currency', 'exhibition_loan', [['ZAR', 'ZAR'], ['USD', 'USD'], ['EUR', 'EUR'], ['GBP', 'GBP']]],
        ['cco_title_type', 'CCO title type', 'forms_metadata', [['repository', 'Repository (assigned by institution)'], ['creator', 'Creator (given by artist)'], ['inscribed', 'Inscribed (found on work)'], ['popular', 'Popular (commonly known)'], ['descriptive', 'Descriptive (based on subject)'], ['former', 'Former (previously used)'], ['translated', 'Translated'], ['series', 'Series title']]],
        ['cco_attribution_qualifier', 'CCO attribution qualifier', 'forms_metadata', [['attributed_to', 'Attributed to'], ['workshop_of', 'Workshop of'], ['studio_of', 'Studio of'], ['circle_of', 'Circle of'], ['school_of', 'School of'], ['follower_of', 'Follower of'], ['manner_of', 'Manner of'], ['after', 'After'], ['copy_after', 'Copy after']]],
        ['museum_condition_summary', 'Museum condition summary', 'forms_metadata', [['excellent', 'Excellent'], ['good', 'Good'], ['fair', 'Fair'], ['poor', 'Poor'], ['needs conservation', 'Needs conservation']]],
        ['physical_extent_unit', 'Item extent unit', 'forms_metadata', [['items', 'Items'], ['pages', 'Pages'], ['folders', 'Folders'], ['boxes', 'Boxes'], ['cm', 'cm'], ['m', 'metres'], ['cubic_m', 'cubic metres']]],
        ['condition_rating', 'Condition rating', 'condition', [['excellent', 'Excellent'], ['good', 'Good'], ['fair', 'Fair'], ['poor', 'Poor'], ['critical', 'Critical']]],
        ['physical_access_status', 'Physical access status', 'vendor', [['available', 'Available'], ['in_use', 'In Use'], ['restricted', 'Restricted'], ['offsite', 'Offsite'], ['missing', 'Missing']]],
        ['gallery_work_type_qualifier', 'Work type qualifier', 'forms_metadata', [['possibly', 'Possibly'], ['probably', 'Probably'], ['formerly classified as', 'Formerly classified as']]],
        ['gallery_impression_quality', 'Print impression quality', 'forms_metadata', [['excellent', 'Excellent'], ['very_good', 'Very good'], ['good', 'Good'], ['fair', 'Fair'], ['poor', 'Poor']]],
        ['gallery_relationship_type', 'Related work relationship', 'forms_metadata', [['study_for', 'Study for'], ['copy_of', 'Copy of'], ['copy_after', 'Copy after'], ['pendant_to', 'Pendant to'], ['part_of', 'Part of (series)'], ['variant_of', 'Variant of'], ['model_for', 'Model for'], ['related_to', 'Related to']]],
        ['nmmz_province', 'Zimbabwe province', 'heritage_monuments', [['Bulawayo', 'Bulawayo'], ['Harare', 'Harare'], ['Manicaland', 'Manicaland'], ['Mashonaland Central', 'Mashonaland Central'], ['Mashonaland East', 'Mashonaland East'], ['Mashonaland West', 'Mashonaland West'], ['Masvingo', 'Masvingo'], ['Matabeleland North', 'Matabeleland North'], ['Matabeleland South', 'Matabeleland South'], ['Midlands', 'Midlands']]],
        ['nmmz_protection_level', 'Monument protection level', 'heritage_monuments', [['national', 'National'], ['provincial', 'Provincial'], ['local', 'Local'], ['world_heritage', 'World Heritage']]],
        ['nmmz_legal_status', 'Monument legal status', 'heritage_monuments', [['proposed', 'Proposed'], ['provisional', 'Provisional'], ['gazetted', 'Gazetted']]],
        ['nmmz_ownership_type', 'Monument ownership', 'heritage_monuments', [['state', 'State'], ['private', 'Private'], ['communal', 'Communal'], ['church', 'Church/Religious'], ['mixed', 'Mixed']]],
        ['nmmz_condition_rating', 'NMMZ condition rating', 'condition', [['excellent', 'Excellent'], ['good', 'Good'], ['fair', 'Fair'], ['poor', 'Poor'], ['fragmentary', 'Fragmentary'], ['critical', 'Critical'], ['destroyed', 'Destroyed']]],
        ['nmmz_site_type', 'Archaeological site type', 'heritage_monuments', [['rock_art', 'Rock Art'], ['settlement', 'Settlement'], ['burial', 'Burial Site'], ['industrial', 'Industrial'], ['religious', 'Religious/Ceremonial'], ['cave', 'Cave/Shelter'], ['iron_age', 'Iron Age'], ['stone_age', 'Stone Age'], ['other', 'Other']]],
        ['nmmz_research_potential', 'Site research potential', 'heritage_monuments', [['high', 'High'], ['medium', 'Medium'], ['low', 'Low'], ['unknown', 'Unknown']]],
        ['nmmz_site_protection_status', 'Site protection status', 'heritage_monuments', [['proposed', 'Proposed'], ['protected', 'Protected'], ['at_risk', 'At Risk']]],
        ['nmmz_antiquity_object_type', 'Antiquity object type', 'heritage_monuments', [['ceramic', 'Ceramic'], ['stone', 'Stone Tool/Object'], ['metal', 'Metal Work'], ['bone', 'Bone/Ivory'], ['textile', 'Textile'], ['wooden', 'Wooden'], ['document', 'Document'], ['jewelry', 'Jewelry'], ['sculpture', 'Sculpture'], ['painting', 'Painting'], ['other', 'Other']]],
        ['nmmz_hia_project_type', 'HIA project type', 'heritage_monuments', [['construction', 'Construction'], ['mining', 'Mining'], ['infrastructure', 'Infrastructure'], ['agriculture', 'Agriculture'], ['tourism', 'Tourism Development'], ['energy', 'Energy'], ['other', 'Other']]],
        ['nmmz_impact_level', 'HIA impact level', 'heritage_monuments', [['low', 'Low - No significant heritage resources'], ['medium', 'Medium - Some heritage resources present'], ['high', 'High - Significant heritage resources at risk'], ['critical', 'Critical - Major heritage site threatened']]],
        ['nmmz_permit_applicant_type', 'Export permit applicant type', 'heritage_monuments', [['individual', 'Individual'], ['institution', 'Institution/Museum'], ['dealer', 'Art Dealer'], ['researcher', 'Researcher']]],
        ['nmmz_export_purpose', 'Export permit purpose', 'heritage_monuments', [['exhibition', 'Exhibition'], ['research', 'Research/Study'], ['conservation', 'Conservation/Restoration'], ['sale', 'Sale'], ['permanent', 'Permanent Export'], ['loan', 'Temporary Loan']]],
        ['cdpa_processing_category', 'Processing activity category', 'privacy_compliance', [['hr', 'HR/Employment'], ['customer', 'Customer Data'], ['marketing', 'Marketing'], ['research', 'Research'], ['operations', 'Operations'], ['archive', 'Archives'], ['other', 'Other']]],
        ['legal_basis', 'Legal basis', 'provenance_rights', [['consent', 'Consent'], ['contract', 'Contractual Necessity'], ['legal_obligation', 'Legal Obligation'], ['vital_interest', 'Vital Interest'], ['public_interest', 'Public Interest'], ['legitimate_interest', 'Legitimate Interest']]],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach (self::TAXONOMIES as [$taxonomy, $taxonomyLabel, $section, $values]) {
            $rows = [];
            foreach ($values as $i => $v) {
                $group = $v[2] ?? null;
                $rows[] = [
                    'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => $section,
                    'code' => $v[0], 'label' => $v[1], 'sort_order' => ($i + 1) * 10, 'is_default' => 0, 'is_active' => 1,
                    'metadata' => $group !== null ? json_encode(['group' => $group]) : null,
                    'created_at' => now(), 'updated_at' => now(),
                ];
                if ($group !== null) {
                    DB::table('ahg_dropdown')
                        ->where('taxonomy', $taxonomy)->where('code', $v[0])->whereNull('metadata')
                        ->update(['metadata' => json_encode(['group' => $group])]);
                }
            }
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        // Additive only.
    }
};

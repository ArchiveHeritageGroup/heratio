<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Standard rights statements, Creative Commons licences and Traditional
 * Knowledge labels. Nothing in Heratio ever loaded them, so on a new site the
 * three pickers on the rights forms were empty. A migration rather than a seed
 * file, so that sites already installed with empty lists are filled as well.
 *
 * A list that has any row is left exactly as it is: a site may have edited it.
 * Ids are kept, because records refer to them.
 *
 * The addresses of TK Community Voice and BC Research Use are the pages that
 * exist at Local Contexts; BC Consent Before has no page, so no address.
 * Existing sites still hold the old addresses: the first now leads to a
 * different label (TK Community Use Only), so both are corrected here.
 */
return new class extends Migration
{
    /** [id, code, category, sort_order, name, definition] */
    private const STATEMENTS = [
        [1, 'InC', 'in-copyright', 1, 'In Copyright', 'This Item is protected by copyright.'],
        [2, 'InC-OW-EU', 'in-copyright', 2, 'In Copyright - EU Orphan Work', 'Identified as an orphan work in the EU.'],
        [3, 'InC-EDU', 'in-copyright', 3, 'In Copyright - Educational Use Permitted', 'Educational use permitted.'],
        [4, 'InC-NC', 'in-copyright', 4, 'In Copyright - Non-Commercial Use Permitted', 'Non-commercial use permitted.'],
        [5, 'InC-RUU', 'in-copyright', 5, 'In Copyright - Rights-holder(s) Unlocatable', 'Rights-holder cannot be found.'],
        [6, 'NoC-CR', 'no-copyright', 10, 'No Copyright - Contractual Restrictions', 'Contractual restrictions apply.'],
        [7, 'NoC-NC', 'no-copyright', 11, 'No Copyright - Non-Commercial Use Only', 'Non-commercial use only.'],
        [8, 'NoC-OKLR', 'no-copyright', 12, 'No Copyright - Other Known Legal Restrictions', 'Other legal restrictions apply.'],
        [9, 'NoC-US', 'no-copyright', 13, 'No Copyright - United States', 'Not protected in the US.'],
        [10, 'CNE', 'other', 20, 'Copyright Not Evaluated', 'Status not evaluated.'],
        [11, 'UND', 'other', 21, 'Copyright Undetermined', 'Status could not be determined.'],
        [12, 'NKC', 'other', 22, 'No Known Copyright', 'No restrictions believed to apply.'],
    ];

    /** [id, code, version, uri, commercial, derivatives, share alike, attribution, icon, badge, name, description] */
    private const LICENCES = [
        [1, 'CC0-1.0', '1.0', 'https://creativecommons.org/publicdomain/zero/1.0/', 1, 1, 0, 0, 'cc-zero.png', 'https://licensebuttons.net/l/zero/1.0/88x31.png', 'CC0 1.0 Universal (Public Domain)', 'No rights reserved.'],
        [2, 'CC-BY-4.0', '4.0', 'https://creativecommons.org/licenses/by/4.0/', 1, 1, 0, 1, 'cc-by.png', 'https://licensebuttons.net/l/by/4.0/88x31.png', 'Attribution 4.0 International', 'Credit must be given to the creator.'],
        [3, 'CC-BY-SA-4.0', '4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 1, 1, 1, 1, 'cc-by-sa.png', 'https://licensebuttons.net/l/by-sa/4.0/88x31.png', 'Attribution-ShareAlike 4.0 International', 'Credit must be given. Derivatives shared under same license.'],
        [4, 'CC-BY-NC-4.0', '4.0', 'https://creativecommons.org/licenses/by-nc/4.0/', 0, 1, 0, 1, 'cc-by-nc.png', 'https://licensebuttons.net/l/by-nc/4.0/88x31.png', 'Attribution-NonCommercial 4.0 International', 'Credit required. Only noncommercial uses permitted.'],
        [5, 'CC-BY-NC-SA-4.0', '4.0', 'https://creativecommons.org/licenses/by-nc-sa/4.0/', 0, 1, 1, 1, 'cc-by-nc-sa.png', 'https://licensebuttons.net/l/by-nc-sa/4.0/88x31.png', 'Attribution-NonCommercial-ShareAlike 4.0', 'Credit required. Noncommercial. Same license for derivatives.'],
        [6, 'CC-BY-ND-4.0', '4.0', 'https://creativecommons.org/licenses/by-nd/4.0/', 1, 0, 0, 1, 'cc-by-nd.png', 'https://licensebuttons.net/l/by-nd/4.0/88x31.png', 'Attribution-NoDerivatives 4.0 International', 'Credit required. No derivatives or adaptations permitted.'],
        [7, 'CC-BY-NC-ND-4.0', '4.0', 'https://creativecommons.org/licenses/by-nc-nd/4.0/', 0, 0, 0, 1, 'cc-by-nc-nd.png', 'https://licensebuttons.net/l/by-nc-nd/4.0/88x31.png', 'Attribution-NonCommercial-NoDerivatives 4.0', 'Credit required. Noncommercial. No derivatives allowed.'],
        [8, 'PDM-1.0', '1.0', 'https://creativecommons.org/publicdomain/mark/1.0/', 1, 1, 0, 0, 'publicdomain.png', null, 'Public Domain Mark 1.0', 'Free of known copyright restrictions.'],
    ];

    /** [id, code, category, uri, color, name, description, usage_protocol] */
    private const LABELS = [
        [1, 'TK-A', 'attribution', 'https://localcontexts.org/label/tk-attribution/', '#4A90D9', 'TK Attribution', 'Attribution is required. This label asks users to respect traditional citation practices.', 'Include attribution to the community when using this material.'],
        [2, 'TK-NC', 'tk', 'https://localcontexts.org/label/tk-non-commercial/', '#7B8D42', 'TK Non-Commercial', 'This material should only be used for non-commercial purposes.', 'Do not use this material for commercial gain without community permission.'],
        [3, 'TK-C', 'tk', 'https://localcontexts.org/label/tk-community-voice/', '#D35400', 'TK Community Voice', 'This material should only be used with the consent of the community.', 'Contact the community before any use.'],
        [4, 'TK-CV', 'tk', 'https://localcontexts.org/label/tk-culturally-sensitive/', '#8E44AD', 'TK Culturally Sensitive', 'This material contains culturally sensitive content.', 'Treat this material with cultural respect and sensitivity.'],
        [5, 'TK-SS', 'tk', 'https://localcontexts.org/label/tk-secret-sacred/', '#C0392B', 'TK Secret/Sacred', 'This material contains secret or sacred content with restricted access.', 'Access is restricted. Do not share without explicit permission.'],
        [6, 'TK-MC', 'tk', 'https://localcontexts.org/label/tk-multiple-communities/', '#16A085', 'TK Multiple Communities', 'Multiple communities have interests in this material.', 'Consult with all relevant communities before use.'],
        [7, 'TK-MR', 'tk', 'https://localcontexts.org/label/tk-men-restricted/', '#2C3E50', 'TK Men Restricted', 'Access to this material is restricted to men only within the community.', 'Respect gender-specific cultural protocols.'],
        [8, 'TK-WR', 'tk', 'https://localcontexts.org/label/tk-women-restricted/', '#E74C3C', 'TK Women Restricted', 'Access to this material is restricted to women only within the community.', 'Respect gender-specific cultural protocols.'],
        [9, 'TK-SR', 'tk', 'https://localcontexts.org/label/tk-seasonal/', '#F39C12', 'TK Seasonal', 'Access to this material may be seasonally or ceremonially restricted.', 'Check with the community about appropriate times for access.'],
        [10, 'TK-F', 'tk', 'https://localcontexts.org/label/tk-family/', '#27AE60', 'TK Family', 'This material belongs to a specific family within the community.', 'Contact the specific family for permissions.'],
        [11, 'TK-O', 'tk', 'https://localcontexts.org/label/tk-outreach/', '#3498DB', 'TK Outreach', 'The community has designated this material for educational outreach.', 'May be used for educational purposes with attribution.'],
        [12, 'TK-V', 'tk', 'https://localcontexts.org/label/tk-verified/', '#1ABC9C', 'TK Verified', 'Community protocols for this material have been verified.', 'Follow the verified community protocols.'],
        [13, 'TK-NV', 'tk', 'https://localcontexts.org/label/tk-non-verified/', '#95A5A6', 'TK Non-Verified', 'Community protocols for this material have not yet been verified.', 'Exercise additional caution; protocols may change.'],
        [14, 'BC-R', 'bc', 'https://localcontexts.org/label/bc-research-use/', '#9B59B6', 'BC Research Use', 'This material has been collected with consent for research purposes.', 'Use is limited to approved research activities.'],
        [15, 'BC-CB', 'bc', null, '#E67E22', 'BC Consent Before', 'Consent was obtained prior to collection of this material.', 'Original consent terms apply to subsequent use.'],
        [16, 'BC-P', 'bc', 'https://localcontexts.org/label/bc-provenance/', '#1ABC9C', 'BC Provenance', 'The provenance and history of this material is documented.', 'Review provenance information before use.'],
        [17, 'BC-MC', 'bc', 'https://localcontexts.org/label/bc-multiple-communities/', '#3498DB', 'BC Multiple Communities', 'Multiple communities contributed to this collection.', 'Acknowledge all contributing communities.'],
        [18, 'BC-CL', 'bc', 'https://localcontexts.org/label/bc-clan/', '#9B59B6', 'BC Clan', 'This material relates to a specific clan within the community.', 'Contact the relevant clan for permissions.'],
        [19, 'BC-O', 'bc', 'https://localcontexts.org/label/bc-outreach/', '#2ECC71', 'BC Outreach', 'This material is designated for educational outreach by the community.', 'May be used for education with community acknowledgment.'],
    ];

    /** Old address => the label's own page. */
    private const MOVED = [
        'https://localcontexts.org/label/tk-community/' => 'https://localcontexts.org/label/tk-community-voice/',
        'https://localcontexts.org/label/bc-research/' => 'https://localcontexts.org/label/bc-research-use/',
    ];

    public function up(): void
    {
        if (Schema::hasTable('rights_tk_label')) {
            foreach (self::MOVED as $old => $new) {
                DB::table('rights_tk_label')->where('uri', $old)->update(['uri' => $new]);
            }
        }

        $this->fill('rights_statement', self::STATEMENTS, fn ($r) => [
            'id' => $r[0], 'uri' => "http://rightsstatements.org/vocab/{$r[1]}/1.0/", 'code' => $r[1],
            'category' => $r[2], 'icon_filename' => "{$r[1]}.png", 'is_active' => 1, 'sort_order' => $r[3],
        ], fn ($r) => [
            'rights_statement_id' => $r[0], 'culture' => 'en', 'name' => $r[4], 'definition' => $r[5],
        ]);

        $this->fill('rights_cc_license', self::LICENCES, fn ($r) => [
            'id' => $r[0], 'code' => $r[1], 'version' => $r[2], 'uri' => $r[3], 'allows_commercial' => $r[4],
            'allows_derivatives' => $r[5], 'requires_share_alike' => $r[6], 'requires_attribution' => $r[7],
            'icon' => $r[8], 'badge_url' => $r[9], 'sort_order' => $r[0], 'is_active' => 1,
        ], fn ($r) => [
            'id' => $r[0], 'culture' => 'en', 'name' => $r[10], 'description' => $r[11],
        ]);

        $this->fill('rights_tk_label', self::LABELS, fn ($r) => [
            'id' => $r[0], 'code' => $r[1], 'category' => $r[2], 'uri' => $r[3], 'color' => $r[4],
            'sort_order' => $r[0], 'is_active' => 1,
        ], fn ($r) => [
            'id' => $r[0], 'culture' => 'en', 'name' => $r[5], 'description' => $r[6], 'usage_protocol' => $r[7],
        ]);
    }

    public function down(): void
    {
        // Not reverted: records may already refer to these rows.
    }

    private function fill(string $table, array $rows, callable $row, callable $text): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable("{$table}_i18n") || DB::table($table)->exists()) {
            return;
        }
        DB::transaction(function () use ($table, $rows, $row, $text) {
            DB::table($table)->insert(array_map($row, $rows));
            DB::table("{$table}_i18n")->insertOrIgnore(array_map($text, $rows));
        });
    }
};

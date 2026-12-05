<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Dropdown Manager rule: no MySQL ENUM columns. Every ENUM column that older
 * installs created is turned into a VARCHAR(20) that keeps its nullability,
 * default, comment and stored values, and the values it allowed are seeded
 * into ahg_dropdown so forms and validation read them from there.
 *
 * Guarded: a missing table or column, or a column that is already not an
 * ENUM, is skipped, so the migration is a no-op on fresh installs (whose
 * source definitions now create VARCHAR) and safe to run twice.
 */
return new class extends Migration
{
    /** table => [column => [taxonomy, taxonomy label, section, [code => label]]] */
    public const COLUMNS = [
        'ahg_ai_chatbot_message' => [
            'role' => ['ai_chatbot_message_role', 'AI chatbot message role', 'ai', ['user' => 'User', 'assistant' => 'Assistant', 'system' => 'System']],
        ],
        'information_object_privacy' => [
            'redaction_status' => ['privacy_description_redaction_status', 'Description redaction status', 'privacy', ['none' => 'None', 'partial' => 'Partial', 'full' => 'Full', 'pending' => 'Pending']],
        ],
        'information_object_privacy_field' => [
            'redaction_type' => ['privacy_field_redaction_type', 'Field redaction type', 'privacy', ['full' => 'Full', 'partial' => 'Partial', 'pseudonymised' => 'Pseudonymised']],
        ],
        'library_trading_partner' => [
            'edi_type' => ['library_edi_type', 'EDI standard', 'library', ['EANCOM' => 'EANCOM', 'X12' => 'X12', 'UN/EDIFACT' => 'UN/EDIFACT', 'CUSTOM' => 'CUSTOM']],
            'message_profile' => ['library_edi_message_profile', 'EDI message profile', 'library', ['EANCOM_S93' => 'EANCOM S93', 'EANCOM_S94' => 'EANCOM S94', 'X12_850' => 'X12 850', 'CUSTOM' => 'Custom']],
            'endpoint_type' => ['library_edi_endpoint_type', 'EDI endpoint type', 'library', ['SFTP' => 'SFTP', 'AS2' => 'AS2', 'HTTP_HTTPS' => 'HTTP_HTTPS', 'EMAIL' => 'EMAIL', 'MANUAL' => 'MANUAL']],
        ],
        'library_work_override' => [
            'mode' => ['library_work_override_mode', 'Work grouping override mode', 'library', ['force_group' => 'Force-group (pin to another work)', 'force_split' => 'Force-split (pull onto its own work)']],
        ],
        'library_budget' => [
            'status' => ['library_budget_status', 'Library budget status', 'library', ['active' => 'Active', 'closed' => 'Closed', 'frozen' => 'Frozen']],
        ],
        'media_caption_track' => [
            'track_type' => ['media_caption_track_type', 'Caption track type', 'digital_media', ['subtitle' => 'Subtitle', 'caption' => 'Caption', 'description' => 'Audio Description', 'chapters' => 'Chapters']],
        ],
        'openric_audit_log' => [
            'action' => ['ric_audit_action', 'RiC audit action', 'ric', ['create' => 'Create', 'update' => 'Update', 'delete' => 'Delete']],
        ],
        'openric_key_request' => [
            'status' => ['ric_key_request_status', 'RiC API key request status', 'ric', ['pending' => 'Pending', 'approved' => 'Approved', 'denied' => 'Denied', 'revoked' => 'Revoked']],
        ],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column => $spec) {
                $this->toVarchar($table, $column);
                $this->seed(...$spec);
            }
        }
    }

    private function toVarchar(string $table, string $column): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        $col = DB::selectOne(
            'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_COMMENT FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );
        if (! $col || stripos((string) $col->COLUMN_TYPE, 'enum(') !== 0) {
            return;
        }
        $pdo = DB::getPdo();
        $sql = sprintf('ALTER TABLE `%s` MODIFY `%s` VARCHAR(20)', $table, $column);
        $sql .= $col->IS_NULLABLE === 'YES' ? ' NULL' : ' NOT NULL';
        if ($col->COLUMN_DEFAULT !== null) {
            $sql .= ' DEFAULT '.$pdo->quote(trim((string) $col->COLUMN_DEFAULT, "'"));
        }
        if ((string) $col->COLUMN_COMMENT !== '') {
            $sql .= ' COMMENT '.$pdo->quote((string) $col->COLUMN_COMMENT);
        }
        DB::statement($sql);
    }

    /** @param array<string,string> $values */
    private function seed(string $taxonomy, string $taxonomyLabel, string $section, array $values): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        $order = 10;
        $rows = [];
        foreach ($values as $code => $label) {
            $rows[] = [
                'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => $section,
                'code' => $code, 'label' => $label, 'sort_order' => $order, 'is_default' => 0,
                'is_active' => 1, 'created_at' => now(),
            ];
            $order += 10;
        }
        DB::table('ahg_dropdown')->insertOrIgnore($rows);
    }

    public function down(): void
    {
        // One-way: ENUM columns are not restored.
    }
};

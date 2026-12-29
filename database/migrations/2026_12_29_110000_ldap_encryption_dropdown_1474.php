<?php
/**
 * heratio#1474 item 3 / heratio#1531 - LDAP sign-in: Dropdown taxonomy
 * ldap_encryption (StartTLS, LDAPS, none) for the LDAP settings page.
 */
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        $i = 10;
        $rows = [];
        foreach (['starttls' => 'StartTLS', 'ldaps' => 'LDAPS (port 636)', 'none' => 'None (test directories only)'] as $code => $label) {
            $rows[] = ['taxonomy' => 'ldap_encryption', 'taxonomy_label' => 'LDAP Encryption', 'taxonomy_section' => 'security',
                'code' => $code, 'label' => $label, 'sort_order' => $i, 'is_default' => $code === 'starttls' ? 1 : 0, 'is_active' => 1, 'created_at' => now()];
            $i += 10;
        }
        DB::table('ahg_dropdown')->insertOrIgnore($rows);
    }

    public function down(): void
    {
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->where('taxonomy', 'ldap_encryption')->delete();
        }
    }
};

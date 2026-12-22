<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * RiC relation names that RiC-O 1.1 does not have, renamed to the RiC-O 1.1
 * names in the relation types list and in the relations already stored.
 * The import still accepts the old names.
 */
return new class extends Migration
{
    public const RENAMES = [
        'rico:hasProvenance' => 'rico:hasOrganicProvenance',
        'rico:isProvenanceOf' => 'rico:isOrganicProvenanceOf',
        'rico:heldBy' => 'rico:hasOrHadHolder',
        'rico:holds' => 'rico:isOrWasHolderOf',
        'rico:managedBy' => 'rico:hasOrHadManager',
        'rico:manages' => 'rico:isOrWasManagerOf',
        'rico:includes' => 'rico:includesOrIncluded',
        'rico:isIncludedIn' => 'rico:isOrWasIncludedIn',
        'rico:hasPart' => 'rico:hasOrHadPart',
        'rico:isPartOf' => 'rico:isOrWasPartOf',
        'rico:isSuperiorOf' => 'rico:hasOrHadSubordinate',
        'rico:isSubordinateTo' => 'rico:isOrWasSubordinateTo',
        'rico:isPredecessorOf' => 'rico:hasSuccessor',
        'rico:follows' => 'rico:followsInTime',
        'rico:precedes' => 'rico:precedesInTime',
        'rico:isAssociatedWith' => 'rico:isRelatedTo',
        'rico:hasInstantiation' => 'rico:hasOrHadInstantiation',
        'rico:isInstantiationOf' => 'rico:isOrWasInstantiationOf',
        'rico:hasDerivedInstantiation' => 'rico:hasOrHadDerivedInstantiation',
        'rico:isDerivedFromInstantiation' => 'rico:isOrWasDerivedFromInstantiation',
        'rico:hasFamilyMember' => 'rico:hasOrHadMember',
        'rico:isFamilyMemberOf' => 'rico:isOrWasMemberOf',
        'rico:isParentOf' => 'rico:hasChild',
        'rico:isSiblingOf' => 'rico:hasSibling',
        'rico:isDocumentedBy' => 'rico:documentedBy',
    ];

    public function up(): void
    {
        $this->rename(self::RENAMES);
    }

    public function down(): void
    {
        // rico:isRelatedTo, rico:hasSuccessor and the rest may already have been
        // chosen by hand, so the reverse rename is not safe; the old names stay
        // readable by the import.
    }

    private function rename(array $map): void
    {
        if (Schema::hasTable('ric_relation_meta')) {
            foreach (['rico_predicate', 'inverse_predicate'] as $col) {
                foreach ($map as $old => $new) {
                    DB::table('ric_relation_meta')->where($col, $old)->update([$col => $new]);
                }
            }
        }
        if (Schema::hasTable('ahg_dropdown')) {
            foreach (DB::table('ahg_dropdown')->where('taxonomy', 'ric_relation_type')->get(['id', 'metadata']) as $row) {
                $meta = json_decode((string) $row->metadata, true);
                if (! is_array($meta)) {
                    continue;
                }
                $changed = false;
                foreach (['predicate', 'inverse'] as $key) {
                    if (isset($meta[$key], $map[$meta[$key]])) {
                        $meta[$key] = $map[$meta[$key]];
                        $changed = true;
                    }
                }
                if ($changed) {
                    DB::table('ahg_dropdown')->where('id', $row->id)->update(['metadata' => json_encode($meta, JSON_UNESCAPED_SLASHES)]);
                }
            }
        }
    }
};

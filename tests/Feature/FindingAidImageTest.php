<?php

/**
 * Heratio - the record's own image is in its finding aid whatever the model.
 *
 * The finding aid of an artwork had no picture unless the site was set to
 * "Full details"; the default "Inventory summary" left it out. The described
 * unit's image is now always included; Full details adds the components' images.
 *
 * @copyright  Plain Sailing Information Systems
 * @license    AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Services\DigitalObjectService;
use App\Jobs\FindingAidJob;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FindingAidImageTest extends TestCase
{
    use DatabaseTransactions;

    private function obj(string $class): int
    {
        return DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function ead(int $id, string $model): string
    {
        $io = (object) array_fill_keys(['access_conditions', 'accruals', 'acquisition', 'appraisal', 'archival_history',
            'arrangement', 'extent_and_medium', 'finding_aids', 'level_of_description_id', 'location_of_copies',
            'location_of_originals', 'physical_characteristics', 'related_units_of_description', 'repository_id',
            'reproduction_conditions', 'revision_history', 'scope_and_content'], null);
        $io->id = $id; $io->identifier = 'FA-IMG-'.$id; $io->title = 'Finding aid image test'; $io->slug = 'fa-img-'.$id;
        $io->lft = 1; $io->rgt = 2; $io->parent_id = 1;

        $job = new FindingAidJob($id);
        $m = new \ReflectionMethod($job, 'buildEadXml');
        $m->setAccessible(true);

        return $m->invoke($job, $io, null, collect(), collect(), collect(), collect(), collect(), collect(), 'Item', collect(), 'en', $model);
    }

    public function test_the_record_image_is_in_both_models(): void
    {
        $id = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en']);
        $master = $this->obj('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $master, 'object_id' => $id, 'usage_id' => DigitalObjectService::USAGE_MASTER,
            'name' => 'art_master.jpg', 'path' => "/uploads/r/fa{$id}/", 'mime_type' => 'image/jpeg']);

        foreach (['inventory-summary', 'full-details'] as $model) {
            $this->assertStringContainsString('<dao href="/uploads/r/fa'.$id.'/art_master.jpg"', $this->ead($id, $model), $model.' finding aid has the record image');
        }
    }
}

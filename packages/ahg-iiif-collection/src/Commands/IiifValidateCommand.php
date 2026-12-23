<?php

namespace AhgIiifCollection\Commands;

use AhgIiifCollection\Services\IiifValidationService;
use Illuminate\Console\Command;

/** Validates IIIF manifests for records with image files not checked yet (heratio#1810). */
class IiifValidateCommand extends Command
{
    protected $signature = 'ahg:iiif-validate {--limit=500 : most records to check in this run} {--object= : check this object ID only}';

    protected $description = 'Check IIIF manifests, image files and the image server for records not checked yet';

    public function handle(IiifValidationService $validator): int
    {
        if ($id = (int) $this->option('object')) {
            $r = $validator->validate($id);
            foreach ($r['checks'] as $c => $res) {
                $this->line(str_pad($res['status'], 8).' '.str_pad($c, 20).' '.$res['details']);
            }
            $this->info('Record '.$id.': '.$r['status']);

            return $r['status'] === 'failed' ? self::FAILURE : self::SUCCESS;
        }
        $r = $validator->validateUnchecked(max(1, (int) $this->option('limit')));
        $this->info("{$r['checked']} checked: {$r['passed']} passed, {$r['warning']} with warnings, {$r['failed']} failed.");

        return self::SUCCESS;
    }
}

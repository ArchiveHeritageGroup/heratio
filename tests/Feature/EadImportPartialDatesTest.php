<?php

/**
 * EadImportPartialDatesTest - an EAD 2002 file exported from another system
 * may give year-only normal dates (unitdate normal="2003/2026"). The import
 * job used to pass "2003" straight into the event DATE column and the record
 * failed with "Incorrect date value". Year (and year-month) dates are now
 * expanded; an unreadable normal date is dropped and the display date kept.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace Tests\Feature;

use App\Jobs\ImportJob;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EadImportPartialDatesTest extends TestCase
{
    use DatabaseTransactions;

    private function importComponent(string $unitdate): array
    {
        $xml = simplexml_load_string('<c level="file"><did><unittitle>zzEadDates</unittitle><unitid>zz-ead-dates-'.uniqid().'</unitid>'.$unitdate.'</did></c>');
        $job = new ImportJob('none.xml', 'xml', 'informationObject', 'import-as-new');
        $method = new \ReflectionMethod($job, 'importEadComponent');
        $id = $method->invoke($job, $xml, 1, 'en');
        $errors = (new \ReflectionProperty($job, 'errors'))->getValue($job);

        $this->assertNotNull($id, implode("\n", $errors));

        $event = DB::table('event as e')->join('event_i18n as ei', 'ei.id', '=', 'e.id')
            ->where('e.object_id', $id)->select('e.start_date', 'e.end_date', 'ei.date')->first();

        return (array) $event;
    }

    public function test_year_only_range_is_expanded(): void
    {
        $event = $this->importComponent('<unitdate normal="2003/2026">2003-2026</unitdate>');

        $this->assertSame('2003-01-01', $event['start_date']);
        $this->assertSame('2026-12-31', $event['end_date']);
        $this->assertSame('2003-2026', $event['date']);
    }

    public function test_year_month_and_full_dates(): void
    {
        $event = $this->importComponent('<unitdate normal="1999-02/2001-03-15">Feb 1999 - 15 Mar 2001</unitdate>');

        $this->assertSame('1999-02-01', $event['start_date']);
        $this->assertSame('2001-03-15', $event['end_date']);
    }

    public function test_single_year_and_unreadable_dates(): void
    {
        $single = $this->importComponent('<unitdate normal="1950">1950</unitdate>');
        $this->assertSame('1950-01-01', $single['start_date']);
        $this->assertNull($single['end_date']);

        $odd = $this->importComponent('<unitdate normal="195u">1950s</unitdate>');
        $this->assertNull($odd['start_date']);
        $this->assertSame('1950s', $odd['date']);
    }
}

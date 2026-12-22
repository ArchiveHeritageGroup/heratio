<?php

namespace AhgCore\Tests\Unit;

use AhgCore\Services\DigitalObjectService;
use PHPUnit\Framework\TestCase;

/** The grey placeholders written for files that are not pictures are recognised, real pictures are not. */
class GenericPlaceholderTest extends TestCase
{
    public function test_placeholders_and_pictures(): void
    {
        foreach (['thumbnail_desk_file.png', 'reference_desk-glb_file.png', 'thumbnail_talk_audio.png', 'reference_report_pdf.png'] as $n) {
            $this->assertTrue(DigitalObjectService::isGenericPlaceholder($n), $n);
        }
        foreach (['thumbnail_desk.jpg', 'thumbnail_desk.png', 'desk_file.png', 'photo.jpg', null, ''] as $n) {
            $this->assertFalse(DigitalObjectService::isGenericPlaceholder($n), (string) $n);
        }
    }
}

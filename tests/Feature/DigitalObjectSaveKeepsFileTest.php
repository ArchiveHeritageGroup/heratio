<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Browsers drop a form opened inside another form but keep its fields. On the
 * digital object page the nested delete form made Save send _method=DELETE,
 * which removed the object. No screen may open a form inside a form.
 */
class DigitalObjectSaveKeepsFileTest extends TestCase
{
    public function test_no_view_opens_a_form_inside_a_form(): void
    {
        $nested = [];
        $files = collect(File::glob(base_path('packages/*/resources/views')))->push(resource_path('views'))
            ->flatMap(fn ($d) => File::allFiles($d))->filter(fn ($f) => str_ends_with($f->getFilename(), '.blade.php'));
        $this->assertGreaterThan(500, $files->count());
        foreach ($files as $f) {
            $html = preg_replace(['/\{\{--.*?--\}\}/s', '/<!--.*?-->/s', '#<script\b.*?</script>#s'], '', File::get($f->getPathname()));
            // Either/or opening tags (@if ... <form> @else ... <form> @endif) are one form.
            $html = preg_replace('/<form\b.*\n(\s*@method.*\n)?\s*@else\s*\n\s*(?=<form)/', '', (string) $html);
            preg_match_all('#<form\b|</form>#', (string) $html, $m);
            $open = false;
            foreach ($m[0] as $tag) {
                if ($tag !== '</form>' && $open) {
                    $nested[] = str_replace(base_path().'/', '', $f->getPathname());
                }
                $open = $tag !== '</form>';
            }
        }
        $this->assertSame([], array_values(array_unique($nested)));
    }

    /** @json writes double quotes, which end a double-quoted attribute: the confirmation never ran. */
    public function test_no_handler_attribute_holds_raw_json(): void
    {
        $bad = [];
        foreach (File::glob(base_path('packages/*/resources/views')) as $dir) {
            foreach (File::allFiles($dir) as $f) {
                if (preg_match('/ on[a-z]+="[^"\n]*@json\(/', File::get($f->getPathname()))) {
                    $bad[] = str_replace(base_path().'/', '', $f->getPathname());
                }
            }
        }
        $this->assertSame([], $bad);
    }
}

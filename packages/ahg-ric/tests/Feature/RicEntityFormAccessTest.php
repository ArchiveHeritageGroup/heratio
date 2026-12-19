<?php

namespace AhgRic\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * The RiC entity create and edit forms are for signed-in administrators,
 * like the save, update and delete actions they post to. They used to open
 * for anonymous visitors.
 */
class RicEntityFormAccessTest extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    public function test_entity_forms_need_an_administrator(): void
    {
        $this->get(route('ric.entities.create', ['type' => 'places']))->assertRedirect(route('login'));
        $this->get(route('ric.entities.edit', ['type' => 'places', 'slug' => 'any-place']))->assertRedirect(route('login'));

        $this->signInAsAdmin();
        $this->get(route('ric.entities.create', ['type' => 'places']))->assertOk();
    }
}

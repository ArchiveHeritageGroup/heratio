<?php

/**
 * HomeHeritageRedirectTest - visitors who are not signed in go from the home page
 * to the heritage landing page when the site has one set up, as the heritage help
 * describes. Staff keep the operational home.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeHeritageRedirectTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Pin the address: CI's .env.testing uses a marketing host, which never redirects.
        config(['heratio.homepage_mode' => null, 'app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        if (! DB::table('heritage_landing_config')->exists()) {
            DB::table('heritage_landing_config')->insert(['hero_tagline' => 'Test heritage']);
        }
    }

    public function test_a_visitor_goes_to_the_heritage_landing(): void
    {
        $this->get('/')->assertRedirect(route('heritage.landing'));
    }

    public function test_a_signed_in_user_keeps_the_home_page(): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'home-'.$id, 'email' => 'home-'.$id.'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        $this->actingAs(User::findOrFail($id));
        $this->get('/')->assertOk();
    }

    public function test_no_redirect_without_a_heritage_landing(): void
    {
        DB::table('heritage_landing_config')->delete();
        $this->get('/')->assertOk();
    }

    public function test_institutional_mode_turns_the_redirect_off(): void
    {
        config(['heratio.homepage_mode' => 'institutional']);
        $this->get('/')->assertOk();
    }

    public function test_the_marketing_home_is_not_redirected(): void
    {
        config(['heratio.homepage_mode' => 'marketing']);
        $this->get('/')->assertOk();
    }
}

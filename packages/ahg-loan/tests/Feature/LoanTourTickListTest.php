<?php

/**
 * LoanTourTickListTest - the touring schedule screen (docs/qa/tick-lists/
 * 03-ahg-loan.md S4). Before 8 Dec 2026 the city, country and notes of a
 * booking were saved but never shown, and the Commitment list was hard-coded.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoanTourTickListTest extends TestCase
{
    use DatabaseTransactions;

    private function as()
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'qa-tour-'.$id, 'email' => uniqid('qa-tour-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return $this->actingAs(User::findOrFail($id))->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function record(): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'QA-TOUR-'.$id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'QA touring work '.$id]);

        return $id;
    }

    public function test_booking_saves_every_field_and_the_schedule_shows_it(): void
    {
        $obj = $this->record();
        $as = $this->as();
        $html = $as->get(route('loan.tour.object', $obj))->assertOk()->getContent();
        $this->assertStringContainsString('action="'.route('loan.tour.book', $obj).'"', $html);
        $this->assertStringContainsString('href="'.route('loan.index').'"', $html, 'All loans');
        foreach (\AhgLoan\Services\LoanVocabulary::tourStatuses() as $code => $label) {
            $this->assertStringContainsString('<option value="'.$code.'"', $html);
        }

        $as->followingRedirects()->post(route('loan.tour.book', $obj), [
            'venue_name' => 'QA Hall', 'venue_city' => 'QA City', 'venue_country' => 'QA Land',
            'start_date' => '2027-03-01', 'end_date' => '2027-04-01', 'status' => 'tentative', 'notes' => 'QA tour note',
        ])->assertOk()->assertSee('Venue booked')->assertSee('QA Hall')->assertSee('QA City, QA Land')->assertSee('QA tour note')
            ->assertSee('2027-03-01')->assertSee('2027-04-01')->assertSee('Tentative (pencilled in)');

        $b = DB::table('ahg_loan_tour_booking')->where('information_object_id', $obj)->first();
        $this->assertSame(['QA Hall', 'QA City', 'QA Land', '2027-03-01', '2027-04-01', 'tentative', 'QA tour note'],
            [$b->venue_name, $b->venue_city, $b->venue_country, (string) $b->start_date, (string) $b->end_date, $b->status, $b->notes]);

        // An overlapping window is refused with the conflict listed, nothing written.
        $as->followingRedirects()->post(route('loan.tour.book', $obj), ['venue_name' => 'QA Other', 'start_date' => '2027-03-15', 'end_date' => '2027-03-20'])
            ->assertOk()->assertSee('Cannot book');
        $this->assertSame(1, DB::table('ahg_loan_tour_booking')->where('information_object_id', $obj)->count());

        // Required fields and a commitment the code does not know are refused.
        $as->post(route('loan.tour.book', $obj), ['venue_name' => '', 'start_date' => '', 'end_date' => ''])->assertSessionHasErrors(['venue_name', 'start_date', 'end_date']);
        $as->post(route('loan.tour.book', $obj), ['venue_name' => 'x', 'start_date' => '2028-01-01', 'end_date' => '2028-01-02', 'status' => 'maybe'])->assertSessionHasErrors('status');
    }

    public function test_commitment_labels_come_from_the_dropdown_manager(): void
    {
        DB::table('ahg_dropdown')->where('taxonomy', 'loan_tour_status')->where('code', 'committed')->delete();
        DB::table('ahg_dropdown')->insert(['taxonomy' => 'loan_tour_status', 'taxonomy_label' => 'Tour booking commitment', 'code' => 'committed',
            'label' => 'QA Firm booking', 'sort_order' => 10, 'is_active' => 1]);
        $this->as()->get(route('loan.tour.object', $this->record()))->assertOk()->assertSee('QA Firm booking');
    }
}

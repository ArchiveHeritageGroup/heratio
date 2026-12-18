<?php

/**
 * The marketplace collection page and the seller analytics, offers, payouts,
 * reviews and sales pages show their records. They used to be placeholders
 * ("Content for ..." or an empty table) although most handlers already
 * loaded the data. Seller pages show only the signed-in seller's own records.
 */

namespace AhgMarketplace\Tests\Feature;

use AhgMarketplace\Services\MarketplaceLabels;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MarketplacePagesTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    private int $seller;

    private int $listing;

    private int $txn;

    private int $offer;

    private string $collectionSlug;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('marketplace_seller') || ! Schema::hasTable('marketplace_collection_item')) {
            $this->markTestSkipped('Marketplace tables not installed');
        }
        $admin = $this->signInAsAdmin();
        $buyer = $this->makeUser('buyer-kgomotso');
        $now = now();
        $u = uniqid();

        $this->seller = $this->makeSeller((int) $admin->id, 'Studio Lekgotla', 'studio-'.$u);
        $this->listing = $this->makeListing($this->seller, 'Bronze river heron', 'heron-'.$u, 120);
        $this->txn = $this->makeSale($this->seller, $this->listing, $buyer, 'TXN-T-'.$u);
        $this->offer = (int) DB::table('marketplace_offer')->insertGetId(['listing_id' => $this->listing, 'buyer_id' => $buyer, 'status' => 'pending', 'offer_amount' => 950.00, 'currency' => 'ZAR', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('marketplace_payout')->insert(['seller_id' => $this->seller, 'transaction_id' => $this->txn, 'payout_number' => 'PAY-T-'.$u, 'amount' => 400.00, 'currency' => 'ZAR', 'method' => 'bank_transfer', 'status' => 'completed', 'reference' => 'EFT-REF-7781', 'processed_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('marketplace_review')->insert(['transaction_id' => $this->txn, 'reviewer_id' => $buyer, 'reviewed_seller_id' => $this->seller, 'review_type' => 'buyer_to_seller', 'rating' => 4, 'title' => 'Beautifully packed', 'comment' => 'Arrived quickly and well wrapped', 'is_visible' => 1, 'created_at' => $now, 'updated_at' => $now]);

        $this->collectionSlug = 'birds-'.$u;
        $collection = (int) DB::table('marketplace_collection')->insertGetId(['seller_id' => $this->seller, 'title' => 'Birds of the Highveld', 'slug' => $this->collectionSlug, 'description' => 'Works about local birds', 'collection_type' => 'exhibition', 'is_public' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('marketplace_collection_item')->insert(['collection_id' => $collection, 'listing_id' => $this->listing, 'curator_note' => 'Cast in a single pour', 'created_at' => $now]);

        // Another seller's records must never appear on this seller's pages.
        $other = $this->makeSeller($this->makeUser('other-seller'), 'Other Gallery', 'other-'.$u);
        $otherListing = $this->makeListing($other, 'Someone elses vase', 'vase-'.$u, 5);
        $otherTxn = $this->makeSale($other, $otherListing, $buyer, 'TXN-OTHER-'.$u);
        DB::table('marketplace_offer')->insert(['listing_id' => $otherListing, 'buyer_id' => $buyer, 'status' => 'pending', 'offer_amount' => 31.00, 'currency' => 'ZAR', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('marketplace_payout')->insert(['seller_id' => $other, 'payout_number' => 'PAY-OTHER-'.$u, 'amount' => 9.00, 'currency' => 'ZAR', 'method' => 'paypal', 'status' => 'pending', 'reference' => 'OTHER-REF-1', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('marketplace_review')->insert(['transaction_id' => $otherTxn, 'reviewer_id' => $buyer, 'reviewed_seller_id' => $other, 'review_type' => 'buyer_to_seller', 'rating' => 1, 'title' => 'Other sellers review', 'is_visible' => 1, 'created_at' => $now, 'updated_at' => $now]);
    }

    public function test_collection_page_shows_its_items_by_slug_and_by_id(): void
    {
        $this->get(route('ahgmarketplace.collection', ['slug' => $this->collectionSlug]))->assertOk()
            ->assertSee('Birds of the Highveld')->assertSee('Works about local birds')->assertSee('Exhibition')
            ->assertSee('Bronze river heron')->assertSee('Cast in a single pour')->assertSee('Studio Lekgotla')
            ->assertDontSee('Content for');

        $id = (int) DB::table('marketplace_collection')->where('slug', $this->collectionSlug)->value('id');
        $this->get(route('ahgmarketplace.collection', ['id' => $id]))->assertOk()->assertSee('Bronze river heron');
    }

    public function test_sales_and_offers_show_only_this_sellers_records(): void
    {
        $this->get(route('ahgmarketplace.seller-transactions'))->assertOk()
            ->assertSee('Bronze river heron')->assertSee('buyer-kgomotso')->assertSee('1,200.00')->assertSee('120.00')
            ->assertSee('Delivered')->assertSee(route('ahgmarketplace.seller-transaction-detail', ['id' => $this->txn]), false)
            ->assertDontSee('Someone elses vase')->assertDontSee('No records found');

        $this->get(route('ahgmarketplace.seller-offers'))->assertOk()
            ->assertSee('Bronze river heron')->assertSee('buyer-kgomotso')->assertSee('950.00')->assertSee('Pending')
            ->assertSee(route('ahgmarketplace.seller-offer-respond', ['id' => $this->offer]), false)
            ->assertDontSee('Someone elses vase')->assertDontSee('No records found');

        $this->get(route('ahgmarketplace.seller-offers', ['status' => 'countered']))->assertOk()
            ->assertSee('No offers found')->assertDontSee('950.00');
    }

    public function test_payouts_reviews_and_analytics_show_only_this_sellers_records(): void
    {
        // The method label is the Dropdown Manager's when the taxonomy is installed.
        $method = MarketplaceLabels::label(MarketplaceLabels::resolve('payout_method'), 'bank_transfer');

        $this->get(route('ahgmarketplace.seller-payouts'))->assertOk()
            ->assertSee('EFT-REF-7781')->assertSee($method)->assertSee('Completed')
            ->assertSee('ZAR 680.00') // paid 1,080.00 earned less 400.00 paid out
            ->assertDontSee('OTHER-REF-1')->assertDontSee('No records found');

        $this->get(route('ahgmarketplace.seller-reviews'))->assertOk()
            ->assertSee('Beautifully packed')->assertSee('Arrived quickly and well wrapped')->assertSee('4.0')
            ->assertSee(route('ahgmarketplace.seller-transaction-detail', ['id' => $this->txn]), false)
            ->assertDontSee('Other sellers review')->assertDontSee('Content for');

        $this->get(route('ahgmarketplace.seller-analytics'))->assertOk()
            ->assertSee('ZAR 1,200.00')->assertSee('Bronze river heron')->assertSee('1,080.00')
            ->assertSee(now()->format('M Y'))->assertSee('Total Views')
            ->assertDontSee('Someone elses vase')->assertDontSee('No records found');
    }

    private function makeUser(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => $name, 'email' => uniqid($name, true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);

        return $id;
    }

    private function makeSeller(int $userId, string $name, string $slug): int
    {
        return (int) DB::table('marketplace_seller')->insertGetId(['seller_type' => 'artist', 'display_name' => $name, 'slug' => $slug, 'payout_currency' => 'ZAR', 'is_active' => 1, 'created_by' => $userId, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function makeListing(int $seller, string $title, string $slug, int $views): int
    {
        return (int) DB::table('marketplace_listing')->insertGetId(['listing_number' => 'L-'.$slug, 'seller_id' => $seller, 'sector' => 'gallery', 'listing_type' => 'fixed_price', 'status' => 'active', 'title' => $title, 'slug' => $slug, 'price' => 1200.00, 'currency' => 'ZAR', 'view_count' => $views, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function makeSale(int $seller, int $listing, int $buyer, string $number): int
    {
        return (int) DB::table('marketplace_transaction')->insertGetId(['transaction_number' => $number, 'listing_id' => $listing, 'seller_id' => $seller, 'buyer_id' => $buyer, 'source' => 'fixed_price', 'sale_price' => 1200.00, 'currency' => 'ZAR', 'platform_commission_rate' => 10.00, 'platform_commission_amount' => 120.00, 'seller_amount' => 1080.00, 'total_with_vat' => 1200.00, 'grand_total' => 1200.00, 'payment_status' => 'paid', 'paid_at' => now(), 'shipping_status' => 'delivered', 'status' => 'completed', 'created_at' => now(), 'updated_at' => now()]);
    }
}

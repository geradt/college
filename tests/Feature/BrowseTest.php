<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BrowseTest extends TestCase
{
    use RefreshDatabase;

    // RefreshDatabase migrates and seeds once per run, then rolls back each test.
    protected bool $seed = true;

    protected string $seeder = CatalogSeeder::class;

    public function test_home_shares_the_catalog(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('catalog.colleges', 70)
            ->has('catalog.degrees', 1144)
            ->has('catalog.careers', 794)
            ->has('catalog.sectors.state_university')
            ->where('catalog.sectors.private_college_university.control', 'private')
            ->where('account', null));
    }

    public function test_missing_facts_reach_the_page_as_null(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            // Florida Poly's pay score was never published
            ->where('catalog.strengths.scores.flpoly.research', fn ($s) => $s !== null)
            ->missing('catalog.strengths.scores.flpoly.pay')
            // BLS publishes no wage for legislators at all
            ->where('catalog.careers', fn ($careers) => collect($careers)->firstWhere('id', 'legislators')['payMedian'] === null
                && collect($careers)->firstWhere('id', 'legislators')['payArea'] === null)
            // actors are paid by the hour, so their annual pay is an estimate
            ->where('catalog.careers', fn ($careers) => collect($careers)->firstWhere('id', 'actors')['payHourly'] === true
                && collect($careers)->firstWhere('id', 'actors')['payLow'] === 38896));
    }

    public function test_national_pay_is_marked_as_us(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('catalog.careers', function ($careers) {
                $ceo = collect($careers)->firstWhere('id', 'chief-executives');
                $rn = collect($careers)->firstWhere('id', 'rn');

                return $ceo['payArea'] === 'US' && $ceo['payMedian'] > 0 && $rn['payArea'] === 'FL';
            }));
    }

    public function test_a_bucket_without_a_public_url_shows_no_photo(): void
    {
        // a private Laravel Cloud bucket has no public URL; its storage
        // endpoint would only give students broken images
        config(['filesystems.disks.s3.url' => null]);
        $this->get('/colleges/uf')->assertInertia(fn (Assert $page) => $page->where('detail.photos', []));
    }

    public function test_college_page_sends_photos_with_their_credit(): void
    {
        $this->get('/colleges/uf')->assertInertia(fn (Assert $page) => $page
            ->component('College')
            ->where('collegeId', 'uf')
            ->has('detail.photos', 5)
            ->has('detail.photos.0', fn (Assert $p) => $p->hasAll(['url', 'alt', 'credit', 'license', 'licenseUrl', 'sourceUrl', 'width', 'height'])->etc())
            ->has('detail.programs')
            ->has('detail.deadlines'));
    }

    public function test_credits_list_every_photo_by_college(): void
    {
        $this->get('/credits')->assertInertia(fn (Assert $page) => $page
            ->component('Credits')
            ->has('photos', 57)
            ->has('photos.University of Florida', 5)
            ->where('photos.University of Florida.0.license', fn ($l) => $l !== null));
    }

    public function test_detail_pages_render_and_unknown_ids_404(): void
    {
        $this->get('/degrees/nursing-bsn')->assertInertia(fn (Assert $page) => $page
            ->component('Degree')
            ->where('story', null)
            ->has('programs.ucf'));
        $this->get('/careers/rn')->assertInertia(fn (Assert $page) => $page
            ->component('Career')
            ->where('day', fn ($day) => strlen($day) > 20));

        $this->get('/colleges/nope')->assertNotFound();
        $this->get('/degrees/nope')->assertNotFound();
    }

    public function test_map_highlights_a_degrees_campuses(): void
    {
        $this->get('/map?degree=nursing-bsn&campus=ucf')->assertInertia(fn (Assert $page) => $page
            ->component('Map')
            ->where('highlight.label', 'Nursing BSN')
            ->where('selected', 'ucf')
            ->has('highlight.ids', 55));
    }

    public function test_search_matches_across_campuses_degrees_and_careers(): void
    {
        $this->get('/search?q=nurs')->assertInertia(fn (Assert $page) => $page
            ->component('Search')
            ->where('results.colleges', [])
            ->where('results.degrees', fn ($ids) => collect($ids)->contains('nursing-bsn'))
            ->where('results.careers', fn ($ids) => collect($ids)->contains('rn')));

        $this->get('/search?q=Tampa')->assertInertia(fn (Assert $page) => $page
            ->where('results.colleges', fn ($ids) => collect($ids)->contains('usf')));

        // one character is not a search yet
        $this->get('/search?q=a')->assertInertia(fn (Assert $page) => $page->where('results.degrees', []));
    }
}

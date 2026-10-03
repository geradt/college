<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BrowseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_home_shares_the_catalog(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('catalog.colleges', 44)
            ->has('catalog.degrees', 32)
            ->has('catalog.careers', 36)
            ->where('account', null));
    }

    public function test_detail_pages_render_and_unknown_ids_404(): void
    {
        $this->get('/colleges/uf')->assertInertia(fn (Assert $page) => $page->component('College')->where('collegeId', 'uf'));
        $this->get('/degrees/nursing-bsn')->assertInertia(fn (Assert $page) => $page
            ->component('Degree')->has('courses')->where('story.name', 'Jasmine R.'));
        $this->get('/careers/rn')->assertInertia(fn (Assert $page) => $page->component('Career')->has('day'));

        $this->get('/colleges/nope')->assertNotFound();
        $this->get('/degrees/nope')->assertNotFound();
    }

    public function test_map_highlights_a_degrees_campuses(): void
    {
        $this->get('/map?degree=nursing-bsn&campus=ucf')->assertInertia(fn (Assert $page) => $page
            ->component('Map')
            ->where('highlight.label', 'Nursing BSN')
            ->where('selected', 'ucf')
            ->has('highlight.ids', 38));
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

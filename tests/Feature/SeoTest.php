<?php

namespace Tests\Feature;

use App\Support\Seo;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = CatalogSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://floridacareerpaths.com']);
    }

    public function test_each_page_carries_its_own_preview_in_the_first_html(): void
    {
        $this->get('/colleges/uf')
            ->assertSee('<title inertia>University of Florida · '.e(config('app.name')).'</title>', false)
            ->assertSee('content="University of Florida is a public university in Gainesville, Florida.', false)
            ->assertSee('<meta property="og:image" content="https://floridacareerpaths.com/images/share.png">', false)
            ->assertSee('<link rel="canonical" href="https://floridacareerpaths.com/colleges/uf">', false)
            ->assertInertia(fn (Assert $page) => $page->where('meta.description', fn ($d) => str_starts_with($d, 'University of Florida is a public')));

        $why = DB::table('degrees')->where('id', 'nursing-bsn')->value('why');
        $this->get('/degrees/nursing-bsn')->assertSee(e(Seo::clip($why)), false);

        $this->get('/')->assertSee('<title inertia>'.e(config('app.name')).' · Find Your Career, Degree &amp; College</title>', false);
    }

    public function test_descriptions_end_on_a_whole_word(): void
    {
        $long = str_repeat('Nursing students learn to care for patients. ', 10);
        $clipped = Seo::clip($long);
        $this->assertLessThanOrEqual(155, mb_strlen($clipped));
        $this->assertStringEndsWith('…', $clipped);
        $this->assertSame('Short and sweet.', Seo::clip('Short   and sweet.'));
    }

    public function test_the_sitemap_lists_every_public_page(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $doc = simplexml_load_string($xml);

        $expected = 7 + DB::table('colleges')->count() + DB::table('degrees')->count() + DB::table('careers')->count();
        $this->assertCount($expected, $doc->url);
        $this->assertStringContainsString('<loc>https://floridacareerpaths.com/colleges/uf</loc>', $xml);
        $this->assertStringContainsString('<loc>https://floridacareerpaths.com/</loc>', $xml);
    }

    public function test_robots_points_at_the_sitemap_and_skips_account_pages(): void
    {
        $this->get('/robots.txt')->assertOk()
            ->assertSee('Sitemap: https://floridacareerpaths.com/sitemap.xml')
            ->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /settings')
            ->assertDontSee('Disallow: /colleges');
    }
}

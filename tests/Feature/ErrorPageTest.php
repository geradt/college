<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = CatalogSeeder::class;

    public function test_a_missing_page_gets_the_site_404(): void
    {
        foreach (['/no-such-page', '/colleges/no-such-college', '/degrees/nope', '/careers/nope'] as $url) {
            $this->get($url)->assertNotFound()
                ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
        }
    }

    public function test_the_404_knows_who_is_signed_in(): void
    {
        $this->actingAs(User::factory()->create(['first_name' => 'Sam']))
            ->get('/no-such-page')
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('account.firstName', 'Sam'));
    }

    public function test_a_missing_college_still_knows_who_is_signed_in(): void
    {
        $response = $this->actingAs(User::factory()->create(['first_name' => 'Sam']))->get('/colleges/no-such-college');
        $response->assertInertia(fn (Assert $page) => $page->component('Error')->where('account.firstName', 'Sam'));

        // the same asset version as a normal page, so the next click isn't a full reload
        $this->assertSame($this->get('/credits')->viewData('page')['version'], $response->viewData('page')['version']);
    }

    public function test_a_student_at_the_admin_gets_the_403_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403));
    }

    public function test_server_errors_hide_details_unless_debugging(): void
    {
        Route::get('/boom', fn () => throw new \RuntimeException('secret detail'))->middleware('web');

        config(['app.debug' => false]);
        $this->get('/boom')->assertStatus(500)
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 500))
            ->assertDontSee('secret detail');

        config(['app.debug' => true]);
        $this->get('/boom')->assertStatus(500)->assertSee('secret detail');
    }

    public function test_an_expired_form_goes_back_with_a_note(): void
    {
        Route::post('/expire', fn () => abort(419))->middleware('web');
        $this->from('/settings')->post('/expire')->assertRedirect('/settings')
            ->assertSessionHas('status', 'That page sat open too long. Please try again.');
    }
}

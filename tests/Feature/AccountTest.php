<?php

namespace Tests\Feature;

use App\Models\HighSchool;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_register_validates_with_the_design_copy(): void
    {
        $this->post('/register', ['name' => '', 'email' => 'nope', 'password' => 'short'])
            ->assertSessionHasErrors([
                'name' => 'What should we call you?',
                'email' => 'That does not look like an email address.',
                'password' => 'Use at least 8 characters.',
            ]);
    }

    public function test_saving_while_signed_out_keeps_the_pick_through_registration(): void
    {
        $this->post('/saved/colleges/uf')->assertRedirect('/register');
        $this->get('/register')->assertInertia(fn (Assert $page) => $page->where('pending', 'campus'));

        $this->post('/register', [
            'name' => 'Sam Rivera', 'email' => 'sam@example.com', 'password' => 'longenough1',
        ])->assertRedirect('/saved/colleges');

        $sam = User::where('email', 'sam@example.com')->first();
        $this->assertAuthenticatedAs($sam);
        $this->assertSame(['uf'], $sam->savedColleges()->pluck('colleges.id')->all());
    }

    public function test_login_with_a_pending_degree_lands_on_saved_degrees(): void
    {
        $user = User::factory()->create(['email' => 'maya@example.com']);

        $this->post('/saved/degrees/cs');
        $this->post('/login', ['email' => 'maya@example.com', 'password' => 'password'])
            ->assertRedirect('/saved/degrees');

        $this->assertTrue($user->savedDegrees()->whereKey('cs')->exists());
    }

    public function test_bad_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'maya@example.com']);

        $this->post('/login', ['email' => 'maya@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_saves_toggle(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/saved/degrees/cs');
        $this->assertTrue($user->savedDegrees()->whereKey('cs')->exists());

        $this->actingAs($user)->post('/saved/degrees/cs');
        $this->assertFalse($user->savedDegrees()->whereKey('cs')->exists());
    }

    public function test_plan_can_be_set_cleared_and_ticked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/plan', ['degree' => 'cs']);
        $this->assertSame('cs', $user->fresh()->plan_degree_id);

        $this->actingAs($user)->post('/plan/tasks/visit');
        $this->assertTrue($user->fresh()->plan_done['visit']);
        $this->actingAs($user)->post('/plan/tasks/bogus')->assertNotFound();

        $this->actingAs($user)->put('/plan', ['degree' => null]);
        $this->assertNull($user->fresh()->plan_degree_id);

        $this->actingAs($user)->put('/plan', ['degree' => 'not-a-degree'])->assertSessionHasErrors('degree');
    }

    public function test_hometown_follows_the_school_unless_overridden(): void
    {
        $school = HighSchool::where('name', 'Leon High School')->first();
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/settings', ['high_school_id' => $school->id]);
        $this->assertSame('Tallahassee', $user->fresh()->home()['city']);

        $this->actingAs($user)->patch('/settings', ['home_override' => 'Tampa']);
        $this->assertSame('Tampa', $user->fresh()->home()['city']);

        $this->actingAs($user)->patch('/settings', ['home_override' => 'Atlantis'])->assertSessionHasErrors('home_override');
    }

    public function test_notification_toggles_merge(): void
    {
        $user = User::factory()->create(['notify' => ['deadlines' => true, 'openhouse' => true, 'digest' => false]]);

        $this->actingAs($user)->patch('/settings', ['notify' => ['digest' => true, 'junk' => true]]);

        $this->assertSame(['deadlines' => true, 'openhouse' => true, 'digest' => true], $user->fresh()->notify);
    }

    public function test_account_pages_need_a_login(): void
    {
        foreach (['/saved/colleges', '/saved/degrees', '/plan', '/settings'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }
}

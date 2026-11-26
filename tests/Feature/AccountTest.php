<?php

namespace Tests\Feature;

use App\Models\HighSchool;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    // RefreshDatabase migrates and seeds once per run, then rolls back each test.
    protected bool $seed = true;

    protected string $seeder = CatalogSeeder::class;

    public function test_register_validates_with_the_design_copy(): void
    {
        $this->post('/register', ['first_name' => '', 'last_name' => '', 'email' => 'nope', 'password' => 'short'])
            ->assertSessionHasErrors([
                'first_name' => 'What is your first name?',
                'last_name' => 'And your last name?',
                'email' => 'That does not look like an email address.',
                'password' => 'Use at least 8 characters.',
                'high_school_id' => 'Pick your high school. We use it to measure how far each campus is from home.',
                'agree' => 'Tick the box to confirm you are 13 or older and agree to the Terms and Privacy Policy.',
            ]);
        $this->assertGuest();
    }

    public function test_saving_while_signed_out_keeps_the_pick_through_registration(): void
    {
        $this->post('/saved/colleges/uf')->assertRedirect('/register');
        $this->get('/register')->assertInertia(fn (Assert $page) => $page->where('pending', 'campus'));

        $this->post('/register', [
            'first_name' => 'Sam', 'last_name' => 'Rivera', 'email' => 'sam@example.com', 'password' => 'longenough1',
            'high_school_id' => HighSchool::value('id'), 'agree' => true,
        ])->assertRedirect('/saved/colleges');

        $sam = User::where('email', 'sam@example.com')->first();
        $this->assertAuthenticatedAs($sam);
        $this->assertSame(['uf'], $sam->savedColleges()->pluck('colleges.id')->all());
    }

    public function test_registering_sets_the_hometown_from_the_school(): void
    {
        $school = HighSchool::where('name', 'Leon High School')->first();

        $this->post('/register', [
            'first_name' => 'Ana', 'last_name' => 'Ortiz', 'email' => 'ana@example.com', 'password' => 'longenough1',
            'high_school_id' => $school->id, 'grad_year' => (string) date('Y'), 'agree' => true,
        ])->assertRedirect('/');

        $ana = User::where('email', 'ana@example.com')->first();
        $this->assertSame($school->id, $ana->high_school_id);
        $this->assertSame('Tallahassee', $ana->home()['city']);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('account.school.name', 'Leon High School')
            ->where('account.home.city', 'Tallahassee'));
    }

    public function test_registering_rejects_a_school_that_is_not_on_the_list(): void
    {
        $this->post('/register', [
            'first_name' => 'Ana', 'last_name' => 'Ortiz', 'email' => 'ana@example.com', 'password' => 'longenough1',
            'high_school_id' => 999999,
        ])->assertSessionHasErrors(['high_school_id' => 'Pick your high school from the list.']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ana@example.com']);
    }

    public function test_register_page_lists_the_high_schools(): void
    {
        $this->get('/register')->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Register')
            ->has('highSchools', 861)
            ->has('highSchools.0', fn (Assert $h) => $h->hasAll(['id', 'name', 'city'])));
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
        $this->assertSame(['visit'], $user->fresh()->planTasksDone());
        $this->actingAs($user)->post('/plan/tasks/bogus')->assertNotFound();

        // a tick belongs to the plan it was made under
        $this->actingAs($user)->put('/plan', ['degree' => 'nursing-bsn']);
        $this->assertSame([], $user->fresh()->planTasksDone());
        $this->actingAs($user)->put('/plan', ['degree' => 'cs']);
        $this->actingAs($user)->post('/plan/tasks/visit');
        $this->assertSame([], $user->fresh()->planTasksDone());

        $this->actingAs($user)->put('/plan', ['degree' => null]);
        $this->assertNull($user->fresh()->plan_degree_id);

        $this->actingAs($user)->put('/plan', ['degree' => 'not-a-degree'])->assertSessionHasErrors('degree');
    }

    public function test_registration_keeps_first_and_last_name(): void
    {
        $this->post('/register', [
            'first_name' => 'Ana', 'last_name' => 'Ortiz de la Cruz', 'email' => 'ana@example.com', 'password' => 'longenough1',
            'high_school_id' => HighSchool::value('id'), 'agree' => true,
        ]);

        $ana = User::where('email', 'ana@example.com')->sole();
        $this->assertSame('Ana', $ana->first_name);
        $this->assertSame('Ortiz de la Cruz', $ana->last_name);
        $this->assertSame('Ana Ortiz de la Cruz', $ana->name);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('account.firstName', 'Ana')
            ->where('account.lastName', 'Ortiz de la Cruz'));
    }

    public function test_settings_update_each_name_on_its_own(): void
    {
        $user = User::factory()->create(['first_name' => 'Sam', 'last_name' => 'Rivera']);

        $this->actingAs($user)->patch('/settings', ['first_name' => 'Samuel']);
        $this->assertSame('Samuel Rivera', $user->fresh()->name);

        $this->actingAs($user)->patch('/settings', ['last_name' => ''])->assertSessionHasErrors('last_name');
        $this->assertSame('Rivera', $user->fresh()->last_name);
    }

    public function test_hometown_follows_the_school(): void
    {
        $school = HighSchool::where('name', 'Leon High School')->first();
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/settings', ['high_school_id' => $school->id]);
        $this->assertSame('Tallahassee', $user->fresh()->home()['city']);
    }

    public function test_notification_toggles_save_to_their_columns(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/settings', ['notify' => ['digest' => true, 'junk' => true]]);

        $fresh = $user->fresh();
        $this->assertTrue($fresh->notify_deadlines);
        $this->assertTrue($fresh->notify_open_houses);
        $this->assertTrue($fresh->notify_digest);
        $this->assertSame(['deadlines' => true, 'openhouse' => true, 'digest' => true], $fresh->toAccount()['notify']);
    }

    public function test_demo_student_seeds_from_her_file(): void
    {
        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class); // rerunning changes nothing

        $maya = User::where('email', 'maya.delgado@example.com')->sole();
        $this->assertSame('Sarasota', $maya->home()['city']);
        $this->assertSame(['uf', 'usf', 'valencia', 'um'], $maya->toAccount()['savedColleges']->all());
        $this->assertCount(7, $maya->savedDegrees()->get());
        $this->assertSame(['visit'], $maya->planTasksDone());
        $this->assertFalse($maya->notify_digest);
    }

    public function test_account_pages_need_a_login(): void
    {
        foreach (['/saved/colleges', '/saved/degrees', '/plan', '/settings'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_registering_records_when_they_agreed(): void
    {
        $this->post('/register', [
            'first_name' => 'Ana', 'last_name' => 'Lopez', 'email' => 'ana@example.com', 'password' => 'longenough1',
            'high_school_id' => HighSchool::value('id'), 'agree' => true,
        ]);
        $this->assertNotNull(User::where('email', 'ana@example.com')->sole()->terms_accepted_at);
    }

    public function test_privacy_and_terms_pages(): void
    {
        $this->get('/privacy')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Legal/Privacy')
            ->where('legal.operator', 'Trojeforge, LLC')->where('legal.min_age', 13));
        $this->get('/terms')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Legal/Terms'));
    }

    public function test_deleting_your_account_removes_everything(): void
    {
        $user = User::factory()->create();
        $user->savedColleges()->attach('uf');
        $this->actingAs($user);

        $this->delete('/settings', ['delete_password' => 'wrong'])->assertSessionHasErrors('delete_password');
        $this->assertModelExists($user);

        $this->delete('/settings', ['delete_password' => 'password'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('saved_colleges', ['user_id' => $user->id]);
    }

    public function test_the_only_admin_cannot_delete_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->delete('/settings', ['delete_password' => 'password'])->assertSessionHasErrors('delete_password');
        $this->assertModelExists($admin);

        User::factory()->admin()->create();
        $this->actingAs($admin)->delete('/settings', ['delete_password' => 'password'])->assertRedirect('/');
        $this->assertModelMissing($admin);
    }
}

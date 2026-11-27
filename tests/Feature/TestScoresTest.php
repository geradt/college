<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TestScoresTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = CatalogSeeder::class;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_every_college_says_whether_it_needs_a_score(): void
    {
        $policies = DB::table('colleges')->pluck('test_policy', 'id');
        $this->assertSame('required', $policies['uf']);
        $this->assertSame('not_required', $policies['valencia']);
        $this->assertSame('optional', $policies['rollins']);
        // open admission never needs a score to get in
        $this->assertSame(0, DB::table('colleges')->where('open_admission', true)->where('test_policy', '!=', 'not_required')->count());

        $this->get('/colleges/uf')->assertInertia(fn (Assert $page) => $page
            ->where('catalog.colleges', fn ($all) => collect($all)->firstWhere('id', 'uf')['testPolicy'] === 'required'));
    }

    public function test_plan_lists_dates_still_open_and_each_colleges_next_deadline(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-02-20 12:00', 'America/New_York'));
        DB::table('college_deadlines')->delete();
        DB::table('college_deadlines')->insert([
            ['college_id' => 'uf', 'entry_term' => 'fall', 'entry_year' => 2028, 'kind' => 'early_action', 'label' => null, 'due_on' => '2027-11-01'],
            ['college_id' => 'uf', 'entry_term' => 'fall', 'entry_year' => 2028, 'kind' => 'regular', 'label' => null, 'due_on' => '2028-01-15'],
            // another class's deadline is ignored
            ['college_id' => 'fsu', 'entry_term' => 'fall', 'entry_year' => 2027, 'kind' => 'regular', 'label' => null, 'due_on' => '2027-03-01'],
        ]);
        $junior = User::factory()->create(['grad_year' => 2028, 'plan_degree_id' => 'cs']);

        $this->actingAs($junior)->get('/plan')->assertInertia(fn (Assert $page) => $page
            ->component('Plan')
            ->where('deadlines', ['uf' => ['dueOn' => '2027-11-01', 'kind' => 'early_action', 'label' => null]])
            ->where('testDates', function ($dates) {
                $ids = collect($dates)->map(fn ($t) => "{$t['test']} {$t['testOn']}");
                // SAT Mar 6: regular deadline Feb 19 passed, late registration until Feb 23 still open
                $this->assertContains('sat 2027-03-06', $ids);
                // ACT Feb 27: late registration closed Feb 9
                $this->assertNotContains('act 2027-02-27', $ids);
                // announced dates without deadlines yet are listed
                $this->assertContains('sat 2027-10-09', $ids);

                // in date order
                return collect($dates)->pluck('testOn')->all() === collect($dates)->pluck('testOn')->sort()->values()->all();
            }));
    }

    public function test_the_test_task_replaces_bright_futures(): void
    {
        $user = User::factory()->create(['plan_degree_id' => 'cs']);
        $this->actingAs($user)->post('/plan/tasks/bright')->assertNotFound();
        $this->actingAs($user)->post('/plan/tasks/test');
        // about the student, so it stays done under another plan
        $user->update(['plan_degree_id' => 'nursing-bsn']);
        $this->assertSame(['test'], $user->fresh()->planTasksDone());
    }

    public function test_admin_can_add_a_test_date(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/test-dates', ['test' => 'clt', 'test_on' => '2027-09-15', 'register_by' => '2027-09-01'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('test_dates', ['test' => 'clt', 'test_on' => '2027-09-15', 'register_by' => '2027-09-01']);
    }
}

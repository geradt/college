<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\DeadlineReminder;
use App\Notifications\OpenHouseReminder;
use App\Notifications\Reminder;
use App\Reminders\ReminderSender;
use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = CatalogSeeder::class;

    private CarbonImmutable $today;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->today = CarbonImmutable::parse('2027-01-01 08:00', 'America/New_York');
        DB::table('college_deadlines')->delete();
    }

    private function deadline(string $college, int $inDays, string $term = 'fall', int $year = 2027): int
    {
        return DB::table('college_deadlines')->insertGetId([
            'college_id' => $college, 'entry_term' => $term, 'entry_year' => $year, 'kind' => 'regular',
            'label' => null, 'due_on' => $this->today->addDays($inDays)->toDateString(), 'source_url' => null,
        ]);
    }

    private function student(array $saved = ['uf'], ?int $class = 2027, array $attrs = []): User
    {
        $user = User::factory()->create(['grad_year' => $class] + $attrs);
        $user->savedColleges()->attach($saved);

        return $user;
    }

    private function sendDue(?CarbonImmutable $at = null): array
    {
        return app(ReminderSender::class)->run($at ?? $this->today);
    }

    public function test_two_reminders_per_deadline_each_sent_once(): void
    {
        $sam = $this->student();
        $this->deadline('uf', 14);

        $this->assertSame(1, $this->sendDue()['deadlines']);
        $this->assertSame(0, $this->sendDue()['deadlines']); // a rerun sends nothing
        $this->assertSame(0, $this->sendDue($this->today->addDays(5))['deadlines']); // 9 days out: 14-day one already sent
        $this->assertSame(1, $this->sendDue($this->today->addDays(11))['deadlines']); // 3 days out
        $this->assertSame(0, $this->sendDue($this->today->addDays(12))['deadlines']);
        Notification::assertSentToTimes($sam, DeadlineReminder::class, 2);
    }

    public function test_one_email_lists_every_deadline_due(): void
    {
        $sam = $this->student(['uf', 'usf']);
        $this->deadline('uf', 14);
        $this->deadline('usf', 2);
        $this->deadline('fsu', 2); // not saved
        $this->deadline('uf', 30); // too far off

        $this->sendDue();
        Notification::assertSentTo($sam, DeadlineReminder::class, function ($n) use ($sam) {
            $mail = $n->toMail($sam);
            $this->assertCount(2, $n->items);
            $this->assertSame('2 application deadlines coming up', $mail->subject);
            $this->assertStringContainsString('in 2 days', implode(' ', $mail->introLines));

            return true;
        });
    }

    public function test_only_deadlines_for_their_class_and_only_if_switched_on(): void
    {
        $senior = $this->student(class: 2027);
        $junior = $this->student(class: 2028);
        $unsure = $this->student(class: null);
        $off = $this->student(attrs: ['notify_deadlines' => false]);
        $this->deadline('uf', 10, 'fall', 2027);
        $this->deadline('uf', 10, 'spring', 2028);

        $this->sendDue();
        Notification::assertSentTo($senior, DeadlineReminder::class, fn ($n) => $n->items->count() === 2);
        Notification::assertSentTo($unsure, DeadlineReminder::class, fn ($n) => $n->items->count() === 2);
        Notification::assertNotSentTo($junior, DeadlineReminder::class);
        Notification::assertNotSentTo($off, DeadlineReminder::class);
    }

    public function test_open_houses_a_week_ahead(): void
    {
        $sam = $this->student(['uf']);
        $event = fn ($days) => DB::table('college_events')->insertGetId([
            'college_id' => 'uf', 'kind' => 'open_house', 'title' => 'Preview Day',
            'starts_at' => $this->today->addDays($days)->setTime(10, 0)->format('Y-m-d H:i:s'), 'ends_at' => null, 'url' => 'https://example.edu/visit',
        ]);
        $event(6);
        $event(20);

        $this->assertSame(1, $this->sendDue()['openHouses']);
        $this->assertSame(0, $this->sendDue()['openHouses']);
        Notification::assertSentTo($sam, OpenHouseReminder::class, fn ($n) => $n->toMail($sam)->subject === 'Open house at University of Florida');
    }

    public function test_every_email_can_turn_itself_off(): void
    {
        $sam = $this->student();
        $url = Reminder::unsubscribeUrl($sam, 'deadlines');

        $this->deadline('uf', 3);
        $this->sendDue();
        Notification::assertSentTo($sam, DeadlineReminder::class, fn ($n) => str_contains(implode(' ', $n->toMail($sam)->outroLines), $url));

        // opening the link only asks, since mail scanners open links too
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Unsubscribe')->where('on', true));
        $this->assertTrue($sam->fresh()->notify_deadlines);

        $this->post($url, [], ['X-Inertia' => 'true'])->assertOk();
        $this->assertFalse($sam->fresh()->notify_deadlines);
        $this->assertTrue($sam->fresh()->notify_open_houses);

        // a mail app's one-click button: no session, no CSRF token
        $this->post(Reminder::unsubscribeUrl($sam, 'openhouse'), ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->assertFalse($sam->fresh()->notify_open_houses);

        // a link changed to point at another student fails its signature
        $other = $this->student();
        $this->post(str_replace("/{$sam->id}/", "/{$other->id}/", $url))->assertForbidden();
        $this->assertTrue($other->fresh()->notify_deadlines);
        $this->get(Reminder::unsubscribeUrl($sam, 'digest'))->assertNotFound();
    }

    public function test_the_command_runs(): void
    {
        $this->artisan('app:send-reminders')->assertSuccessful();
    }
}

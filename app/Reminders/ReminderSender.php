<?php

namespace App\Reminders;

use App\Models\User;
use App\Notifications\DeadlineReminder;
use App\Notifications\OpenHouseReminder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Finds the reminders due today and emails them, one email per student per
 * kind. Run daily by `php artisan app:send-reminders`. Every reminder sent
 * is written to sent_notifications, so a rerun, or a run after a missed day,
 * never repeats one.
 */
class ReminderSender
{
    /** Deadline reminders go out this many days ahead, latest stage first. */
    public const DEADLINE_DAYS = [14, 3];

    /** Open houses are announced this many days ahead. */
    public const EVENT_DAYS = 7;

    /** @return array{deadlines: int, openHouses: int} emails sent */
    public function run(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now(config('florida.timezone'));

        return [
            'deadlines' => $this->deadlines($now),
            'openHouses' => $this->openHouses($now),
        ];
    }

    /**
     * Deadlines at a student's saved colleges, due within 14 days, for the
     * class they're in. A deadline due in 4 to 14 days gets the 14-day
     * reminder and one due in 3 or fewer gets the 3-day one, each once, so a
     * college saved late still gets a reminder.
     */
    private function deadlines(CarbonImmutable $now): int
    {
        $today = $now->startOfDay();
        $rows = DB::table('college_deadlines as d')
            ->join('saved_colleges as s', 's.college_id', '=', 'd.college_id')
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->join('colleges as c', 'c.id', '=', 'd.college_id')
            ->where('u.notify_deadlines', true)
            ->whereBetween('d.due_on', [$today->toDateString(), $today->addDays(max(self::DEADLINE_DAYS))->toDateString()])
            ->orderBy('d.due_on')->orderBy('c.name')
            ->get(['d.*', 's.user_id', 'u.grad_year', 'c.name as college_name'])
            ->filter(fn ($d) => self::forClassOf($d->grad_year, $d->entry_term, (int) $d->entry_year))
            ->map(function ($d) use ($today) {
                $d->days_left = (int) $today->diffInDays(CarbonImmutable::parse($d->due_on, $today->timezone));
                $stage = collect(self::DEADLINE_DAYS)->last(fn ($days) => $d->days_left <= $days);
                $d->about = "deadline:{$d->id}:{$stage}";

                return $d;
            });

        return $this->send($rows, fn (User $user, Collection $items) => new DeadlineReminder($items));
    }

    /** Open houses and visit days at saved colleges in the next week, announced once. */
    private function openHouses(CarbonImmutable $now): int
    {
        $rows = DB::table('college_events as e')
            ->join('saved_colleges as s', 's.college_id', '=', 'e.college_id')
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->join('colleges as c', 'c.id', '=', 'e.college_id')
            ->where('u.notify_open_houses', true)
            ->whereBetween('e.starts_at', [$now->format('Y-m-d H:i:s'), $now->addDays(self::EVENT_DAYS)->endOfDay()->format('Y-m-d H:i:s')])
            ->orderBy('e.starts_at')
            ->get(['e.*', 's.user_id', 'c.name as college_name'])
            ->map(function ($e) {
                $e->about = "event:{$e->id}";

                return $e;
            });

        return $this->send($rows, fn (User $user, Collection $items) => new OpenHouseReminder($items));
    }

    /**
     * Drops what was already sent, then emails each student their list.
     *
     * @param  Collection<int, object>  $rows  each with user_id and about
     */
    private function send(Collection $rows, callable $make): int
    {
        if ($rows->isEmpty()) {
            return 0;
        }
        $sent = DB::table('sent_notifications')->whereIn('user_id', $rows->pluck('user_id')->unique())
            ->get(['user_id', 'about'])->map(fn ($s) => "{$s->user_id}|{$s->about}")->flip();
        $due = $rows->reject(fn ($r) => isset($sent["{$r->user_id}|{$r->about}"]))->groupBy('user_id');

        $emails = 0;
        foreach (User::whereIn('id', $due->keys())->get() as $user) {
            $items = $due[$user->id]->values();
            try {
                $user->notify($make($user, $items));
            } catch (Throwable $e) {
                // one bad address shouldn't stop everyone else's reminders
                Log::warning('Reminder email failed', ['user' => $user->id, 'error' => $e->getMessage()]);

                continue;
            }
            DB::table('sent_notifications')->insertOrIgnore($items->map(fn ($i) => [
                'user_id' => $user->id, 'about' => $i->about, 'sent_at' => now(),
            ])->all());
            $emails++;
        }

        return $emails;
    }

    /**
     * Whether a deadline is for this student's class. Seniors of the class
     * of 2027 start in summer or fall 2027, or spring 2028. A student who
     * hasn't said their class hears about every deadline.
     */
    public static function forClassOf(?int $gradYear, string $term, int $entryYear): bool
    {
        if ($gradYear === null) {
            return true;
        }

        return $term === 'spring' ? $entryYear === $gradYear + 1 : $entryYear === $gradYear;
    }
}

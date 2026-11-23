<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Profile;
use App\Models\Reminder;
use App\Notifications\ReminderDue;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

/** Runs every minute (routes/console.php). One query per distinct user timezone. */
final class SendDueReminders extends Command
{
    protected $signature = 'fitwizz:send-reminders';

    protected $description = 'Send in-app reminders that are due in each user\'s local time';

    public function handle(): int
    {
        $sent = 0;

        foreach (Profile::query()->distinct()->pluck('timezone') as $timezone) {
            try {
                $local = CarbonImmutable::now((string) $timezone);
            } catch (Throwable) {
                continue;
            }

            Reminder::query()
                ->active()
                ->whereIn('time_of_day', [$local->format('H:i'), $local->format('H:i:00')])
                ->whereJsonContains('days', $local->dayOfWeekIso)
                ->whereHas('user.profile', fn ($q) => $q->where('timezone', $timezone))
                ->with('user')
                ->chunkById(500, function (Collection $reminders) use (&$sent): void {
                    foreach ($reminders as $reminder) {
                        $reminder->user->notify(new ReminderDue($reminder->type));
                        $sent++;
                    }
                });
        }

        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}

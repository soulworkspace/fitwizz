<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('fitwizz:send-reminders')->everyMinute()->withoutOverlapping();

// Close finished memberships and drop expired users back to Free.
Schedule::call(fn () => app(\App\Services\Billing\SubscriptionService::class)->expireDue())
    ->name('fitwizz:expire-subscriptions')->hourly()->withoutOverlapping();

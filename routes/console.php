<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('fitwise:send-reminders')->everyMinute()->withoutOverlapping();

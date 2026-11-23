<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\ReminderType;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** In-app reminder; text is translated at display time in the reader's locale. */
final class ReminderDue extends Notification
{
    use Queueable;

    public function __construct(public readonly ReminderType $type) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['kind' => 'reminder', 'type' => $this->type->value];
    }
}

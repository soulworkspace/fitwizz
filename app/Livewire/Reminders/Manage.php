<?php

declare(strict_types=1);

namespace App\Livewire\Reminders;

use App\Enums\ReminderType;
use App\Livewire\Concerns\InteractsWithUser;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
final class Manage extends Component
{
    use InteractsWithUser;

    public const MAX_REMINDERS = 20;

    public string $type = 'water';

    public string $time = '08:00';

    /** @var list<string> */
    public array $days = ['1', '2', '3', '4', '5', '6', '7'];

    public function add(): void
    {
        $data = $this->validate([
            'type' => ['required', Rule::enum(ReminderType::class)],
            'time' => ['required', 'date_format:H:i'],
            'days' => ['required', 'array', 'min:1', 'max:7'],
            'days.*' => ['distinct', 'integer', 'between:1,7'],
        ]);

        $user = $this->user();
        if ($user->reminders()->count() >= self::MAX_REMINDERS) {
            $this->toast(__('app.reminders.limit', ['max' => self::MAX_REMINDERS]), 'error');

            return;
        }

        $days = array_values(array_unique(array_map('intval', $data['days'])));
        sort($days);

        $user->reminders()->create([
            'type' => $data['type'],
            'time_of_day' => $data['time'] . ':00',
            'days' => $days,
            'channel' => 'in_app',
            'is_active' => true,
        ]);

        $this->toast(__('app.reminders.added'));
    }

    public function toggle(int $id): void
    {
        $reminder = $this->user()->reminders()->findOrFail($id);
        $reminder->update(['is_active' => ! $reminder->is_active]);
    }

    public function delete(int $id): void
    {
        $this->user()->reminders()->whereKey($id)->delete();
    }

    public function render(): View
    {
        return view('livewire.reminders.manage', [
            'reminders' => $this->user()->reminders()->orderBy('time_of_day')->get(),
        ])->title(__('app.nav.reminders'));
    }
}

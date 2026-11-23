<?php

declare(strict_types=1);

namespace App\Livewire\Widgets;

use App\Livewire\Concerns\InteractsWithUser;
use App\Services\Progress\ConsistencyService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
final class Consistency extends Component
{
    use InteractsWithUser;

    public function placeholder(): View
    {
        return view('livewire.widgets.skeleton');
    }

    public function render(): View
    {
        return view('livewire.widgets.consistency', [
            's' => app(ConsistencyService::class)->summary($this->user()),
        ]);
    }
}

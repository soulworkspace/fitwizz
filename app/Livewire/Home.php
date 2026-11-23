<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\MovementPattern;
use App\Models\Exercise;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public')]
class Home extends Component
{
    public function render(): View
    {
        return view('livewire.home', [
            'ui' => Setting::getUiSettings(),
            'exerciseCount' => Exercise::query()->active()->count(),
            'patternCount' => count(MovementPattern::cases()),
        ])->title(__('app.home.meta_title'));
    }
}

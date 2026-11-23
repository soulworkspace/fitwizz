<?php

declare(strict_types=1);

namespace App\Livewire\Learn;

use App\Livewire\Concerns\InteractsWithUser;
use App\Services\Education\NutritionGuideService;
use App\Services\Education\SupplementEducationService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
final class Hub extends Component
{
    use InteractsWithUser;

    public const TABS = ['recovery', 'nutrition', 'hydration', 'supplements'];

    #[Url(except: 'recovery')]
    public string $tab = 'recovery';

    public function render(): View
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'recovery';
        }
        $user = $this->user();

        return view('livewire.learn.hub', [
            'nutrition' => app(NutritionGuideService::class)->forUser($user),
            'supplements' => app(SupplementEducationService::class)->forUser($user),
        ])->title(__('app.nav.learn'));
    }
}

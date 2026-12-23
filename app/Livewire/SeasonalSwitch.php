<?php

namespace App\Livewire;

use App\Support\SeasonalThemes;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The seasonal themes on/off switch on the right of the admin breadcrumb bar (every page), for
 * those who manage the calendar. SeasonalThemes::toggle() keeps the calendar and shows one alert.
 */
class SeasonalSwitch extends Component
{
    public function toggle(): void
    {
        abort_unless((bool) auth()->user()?->can('system.settings.manage'), 403);
        SeasonalThemes::toggle();
    }

    public function render(): View
    {
        return view('livewire.seasonal-switch', ['on' => SeasonalThemes::switchedOn()]);
    }
}

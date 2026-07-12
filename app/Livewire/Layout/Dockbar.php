<?php

namespace App\Livewire\Layout;

use Illuminate\View\View;
use Livewire\Component;

/**
 * Floating bottom dockbar for primary app navigation.
 *
 * Renders auth-aware links inside a glassy pill pinned to the bottom-center
 * of the viewport. The component itself is stateless; it reads the current
 * request to highlight the active item.
 */
class Dockbar extends Component
{
    /**
     * Determine whether the current request matches a given route pattern.
     */
    public function isActive(string $pattern): bool
    {
        if (str_starts_with($pattern, '/')) {
            return request()->is(trim($pattern, '/'));
        }

        return request()->routeIs($pattern);
    }

    public function render(): View
    {
        return view('livewire.layout.dockbar');
    }
}

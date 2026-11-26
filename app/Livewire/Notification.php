<?php

declare(strict_types=1);

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Contracts\View\View;

class Notification extends Component
{
    /**
     * Render the notification component.
     *
     * @return View
     */
    public function render()
    {
        return view('livewire.components.notification');
    }
}

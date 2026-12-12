<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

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

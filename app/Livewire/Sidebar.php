<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Illuminate\View\View;

class Sidebar extends Component
{
    /**
     * @var array<string, string>
     */
    protected $listeners = [
        'refresh' => '$refresh'
    ];

    /**
     * Render a placeholder while the sidebar loads.
     *
     * @return string
     */
    public function placeholder(): string
    {
        return <<<'HTML'
        <aside>
            <!-- Loading spinner... -->
            <h2 style="background: black; height: 100vh">Loading......</h2>
        </aside>
        HTML;
    }

    /**
     * Render the sidebar component.
     *
     * @return View
     */
    public function render()
    {
        return view('livewire.components.sidebar', [
            'my_projects' => Auth::user()->projects
        ]);
    }
}

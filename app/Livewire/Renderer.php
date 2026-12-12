<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class Renderer extends Component
{
    private const ALLOWED_COMPONENTS = [
        'dashboard',
        'project-details',
    ];

    /**
     * @var string
     */
    public string $component = 'dashboard';

    /**
     * @var array
     */
    public array $data = [];

    /**
     * Switch the rendered component and pass it the provided data.
     *
     * @param string $component
     * @param array  $data
     *
     * @return void
     */
    #[On('switch-component')]
    public function switchComponent(string $component, array $data = []): void
    {
        if (! in_array($component, self::ALLOWED_COMPONENTS, true)) {
            $this->dispatch('notify', type: 'error', message: __('The requested page is unavailable.'));

            return;
        }

        $this->component = $component;
        $this->data = $data;
    }

    /**
     * Render the renderer component.
     *
     * @return View
     */
    public function render()
    {
        return view('livewire.components.renderer');
    }
}

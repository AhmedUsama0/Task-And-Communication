<?php

declare(strict_types=1);

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class App extends Component
{
    /**
     * App constructor.
     *
     * @param string $title
     */
    public function __construct(public string $title) {}

    /**
     * Get the view that represent the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('layouts.app');
    }
}

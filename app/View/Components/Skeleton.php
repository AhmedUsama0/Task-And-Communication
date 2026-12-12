<?php

declare(strict_types=1);

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Skeleton extends Component
{
    /**
     * Skeleton constructor.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the view that represent the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.skeleton');
    }
}

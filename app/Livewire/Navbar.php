<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class Navbar extends Component
{
    use WithFileUploads;

    /**
     * @var mixed
     */
    public $photo;

    /**
     * Log out the current user and redirect to the login page.
     *
     * @return mixed
     */
    public function logout()
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return $this->redirect(route('login'), navigate: false);
    }

    /**
     * Change the current locale and update the previous URL.
     *
     * @param string $selectedLocale
     *
     * @return void
     */
    public function changeLocale($selectedLocale): void
    {
        $currentLocale = app()->currentLocale();
        $currentUrl = url()->previous();
        $newUrl = str_replace($currentLocale, $selectedLocale, $currentUrl);

        redirect($newUrl);
    }

    /**
     * Validate and save the user's profile photo.
     *
     * @return void
     */
    public function save(): void
    {
        $this->validate([
            'photo' => 'image|max:1024',
        ]);

        $path = $this->photo->storeAs(path: 'profile-pictures', name: 'user-' . Auth::id() . $this->photo->extension(), options: 's3');

        if (! $path) {
            $this->addError('photo', __('Something wrong when changing the profie picture. Please try again later.'));

            return;
        }

        $isUpdated = Auth::user()->update(['image' => $path]);

        if (! $isUpdated) {
            $this->addError('photo', 'Something wrong. Please contact us.');

            return;
        }

        session()->flash('success', __('Image is changed sucessfully'));
    }

    /**
     * Render the navbar component.
     *
     * @return View
     */
    public function render()
    {
        return view('livewire.components.navbar');
    }
}

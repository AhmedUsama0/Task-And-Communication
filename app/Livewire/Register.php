<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Illuminate\View\View;

class Register extends Component
{
    /**
     * @var string
     */
    public string $username;

    /**
     * @var string
     */
    public string $email;

    /**
     * @var string
     */
    public string $password;

    /**
     * @var string
     */
    public string $first_name;

    /**
     * @var string
     */
    public string $last_name;

    /**
     * Create a user account from the validated registration details.
     *
     * @return void
     */
    public function register(): void
    {
        $credentials = $this->validate([
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:6'],
            'first_name' => ['required'],
            'last_name' => ['required'],
        ]);

        try {
            User::create($credentials);
        } catch (Exception $e) {
            Log::error(sprintf('User registration failed in %s: %s', __CLASS__, $e->getMessage()));
            $this->dispatch('notify', message: __('Unable to create your account. Please try again.'), type: 'error');

            return;
        }

        $message = __('User created successfully. Redirecting you to login page...');

        $this->js(
            "Swal.fire({
                title: 'Success',
                text: '{$message}',
                icon: 'success',
                showConfirmButton: false,
                timer: 3000
             }).then(() => {
                window.location.href = '/login';
            });",
        );
    }

    /**
     * Render the project details component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('livewire.pages.register')->title('Register');
    }
}

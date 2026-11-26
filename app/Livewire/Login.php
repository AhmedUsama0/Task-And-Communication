<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Illuminate\Contracts\View\View;

class Login extends Component
{
    /**
     * @var string
     */
    public string $email;

    /**
     * @var string
     */
    public string $password;

    /**
     * @var bool
     */
    public bool $remember = false;

    /**
     * Authenticate the user and redirect on success.
     *
     * @return mixed
     */
    public function authenticate()
    {
        $credentials = $this->validate();

        if (Auth::attempt($credentials, $this->remember)) {
            session()->regenerate();

            return $this->redirectRoute('home', [
                'locale' => app()->getLocale(),
            ]);
        }

        $this->dispatch('notify', message: __('Invalid credentials'), type: 'error');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required'
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'email.required' => __('Please enter your email address.'),
            'email.email' => __('Please enter a valid email address.'),
            'password.required' => __('Please enter your password.')
        ];
    }

    /**
     * Render the login component.
     * 
     * @return View
     */
    public function render()
    {
        // The layout path defined in livewire.php config file instead of here
        return view('livewire.pages.login')->title('Login');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_renders_the_login_view(): void
    {
        Livewire::test(Login::class)
            ->assertViewIs('livewire.pages.login')
            ->assertSee('Welcome Back');
    }

    public function test_it_starts_with_an_unchecked_remember_flag(): void
    {
        Livewire::test(Login::class)
            ->assertSet('remember', false);
    }

    public function test_it_sets_the_page_title(): void
    {
        $this->get(route('login', ['locale' => config('app.fallback_locale')]))
            ->assertOk()
            ->assertSee('<title>Login</title>', false);
    }

    public function test_it_requires_email_and_password_with_custom_messages(): void
    {
        $login = Livewire::test(Login::class)
            ->set('email', '')
            ->set('password', '')
            ->call('authenticate');

        $login->assertHasErrors(['email' => 'required', 'password' => 'required'])
            ->assertNotDispatched('notify');

        $this->assertSame('Please enter your email address.', $login->errors()->first('email'));
        $this->assertSame('Please enter your password.', $login->errors()->first('password'));
        $this->assertGuest();
    }

    public function test_it_rejects_a_malformed_email(): void
    {
        $login = Livewire::test(Login::class)
            ->set('email', 'not-an-email')
            ->set('password', 'some-password')
            ->call('authenticate');

        $login->assertHasErrors(['email' => 'email'])
            ->assertHasNoErrors(['password'])
            ->assertNotDispatched('notify');

        $this->assertSame('Please enter a valid email address.', $login->errors()->first('email'));
    }

    public function test_it_authenticates_the_user_with_valid_credentials(): void
    {
        $user = User::factory()->create();

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            // Returns JSON payload
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('home', ['locale' => app()->getLocale()]))
            ->assertNotDispatched('notify');

        $this->assertAuthenticatedAs($user);
    }

    // Check them next time in detail
    public function test_it_rejects_invalid_credentials_and_notifies_the_user(): void
    {
        $user = User::factory()->create();

        // Wrong password for an existing account
        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'wrong-password')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertDispatched('notify', message: 'Invalid credentials', type: 'error');

        // Email that does not exist
        Livewire::test(Login::class)
            ->set('email', 'ghost@example.com')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertDispatched('notify', message: 'Invalid credentials', type: 'error');

        $this->assertGuest();
    }

    public function test_it_sets_a_remember_token_only_when_remember_me_is_checked(): void
    {
        $remembered = User::factory()->create(['remember_token' => null]);
        $forgotten = User::factory()->create(['remember_token' => null]);

        Livewire::test(Login::class)
            ->set('email', $remembered->email)
            ->set('password', 'password')
            ->set('remember', true)
            ->call('authenticate');

        $this->assertNotNull($remembered->fresh()->remember_token);

        Livewire::test(Login::class)
            ->set('email', $forgotten->email)
            ->set('password', 'password')
            ->set('remember', false)
            ->call('authenticate');

        $this->assertNull($forgotten->fresh()->remember_token);
    }
}

<div class="bg-canvas col-span-full min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-surface rounded-lg shadow-2xl border border-line p-8">
            <div class="mb-8 text-center">
                <h1 class="text-h2 text-heading mb-2">{{ __('Create an Account') }}</h1>
                <p class="text-content-muted text-sm">{{ __('Sign up to get started') }}</p>
            </div>

            <form wire:submit="register">
                <div class="mb-5">
                    <label for="first_name" class="block mb-2 text-sm font-medium text-content-muted">
                        {{ __('First Name') }}
                    </label>
                    <input type="text"
                           id="first_name"
                           placeholder="{{ __('Enter your first name') }}"
                           wire:model="first_name"
                           class="form-input"
                    />
                    @error('first_name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mb-5">
                    <label for="last_name" class="block mb-2 text-sm font-medium text-content-muted">
                        {{ __('Last Name') }}
                    </label>
                    <input type="text"
                           id="last_name"
                           placeholder="{{ __('Enter your last name') }}"
                           wire:model="last_name"
                           class="form-input"
                    />
                    @error('last_name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mb-5">
                    <label for="email" class="block mb-2 text-sm font-medium text-content-muted">
                        {{ __('Email') }}
                    </label>
                    <input type="email"
                           id="email"
                           placeholder="{{ __('Enter your email') }}"
                           wire:model="email"
                           class="form-input"
                    />
                    @error('email')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mb-6">
                    <label for="password" class="block mb-2 text-sm font-medium text-content-muted">
                        {{ __('Password') }}
                    </label>
                    <input type="password"
                           id="password"
                           placeholder="{{ __('Enter your password') }}"
                           wire:model="password"
                           class="form-input"
                    />
                    @error('password')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary w-full">
                    {{ __('Register') }}
                </button>

                @error('general')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </form>

            <p class="mt-6 text-center text-sm text-content-muted">
                {{ __('Already have an account?') }}
                <a wire:navigate href="{{ route('login', ['locale' => App::currentLocale()]) }}" class="font-medium text-blue-400 hover:text-blue-300 hover:underline">
                    {{ __('Login Now') }}
                </a>
            </p>
        </div>
    </div>
</div>
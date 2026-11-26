<div class="bg-canvas col-span-full min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-surface rounded-lg shadow-2xl border border-line p-8">
            <div class="mb-8 text-center">
                <h1 class="text-h2 text-heading mb-2">{{__('Welcome Back')}}</h1>
                <p class="text-content-muted text-sm">{{__('Sign in to your account to continue')}}</p>
            </div>

            <form wire:submit="authenticate">
                
                <div class="mb-5">
                    <label for="email" class="block mb-2 text-sm font-medium text-content-muted">
                        {{__('Email')}}
                    </label>
                    <input type="email"
                           id="email"
                           placeholder="{{__('Enter your email')}}"
                           wire:model="email"
                           class="form-input"
                    />
                    @error('email')
                        <span class="form-error">{{$message}}</span>
                    @enderror
                </div>

                <div class="mb-5">
                    <label for="password" class="block mb-2 text-sm font-medium text-content-muted">
                        {{__('Password')}}
                    </label>
                    <input type="password"
                           id="password"
                           wire:model="password"
                           placeholder="{{__('Enter your password')}}"
                           class="form-input"
                    />
                    @error('password')
                        <span class="form-error">{{$message}}</span>
                    @enderror
                </div>

                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center">
                        <input id="remember" 
                               type="checkbox" 
                               wire:model="remember"
                               class="w-4 h-4 border border-line rounded bg-surface-raised focus:ring-2 focus:ring-primary text-primary"
                        />
                        <label for="remember" class="ml-2 text-sm text-content-muted cursor-pointer">
                            {{__('Remember me')}}
                        </label>
                    </div>
                </div>

                <button type="submit"
                        class="btn btn-primary w-full">
                   {{__('Login')}}
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-content-muted">
                {{ __('Don\'t have an account?') }}
                <a wire:navigate href="{{ route('register', ['locale' => App::currentLocale()]) }}" class="font-medium text-blue-400 hover:text-blue-300 hover:underline">
                    {{ __('Register Now') }}
                </a>
            </p>
        </div>
    </div>
</div>

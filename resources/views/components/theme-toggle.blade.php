<button x-data="{
            isDark: document.documentElement.classList.contains('dark'),
            toggleTheme() {
                this.isDark = !this.isDark;
                document.documentElement.classList.toggle('dark', this.isDark);

                try {
                    localStorage.setItem('theme', this.isDark ? 'dark' : 'light');
                } catch (error) {
                    // Keep the theme toggle usable when browser storage is unavailable.
                }

                window.dispatchEvent(new CustomEvent('theme-updated', { detail: { isDark: this.isDark } }));
            }
        }"
        @theme-updated.window="isDark = $event.detail.isDark"
        type="button"
        @click="toggleTheme()"
        x-bind:aria-label="isDark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'"
        {{ $attributes->merge(['class' => 'rounded-lg p-2 text-content-muted transition-colors hover:bg-line focus:outline-none focus:ring-2 focus:ring-primary']) }}
>
    <x-heroicon-o-sun class="hidden h-5 w-5" x-bind:class="isDark ? '!block' : ''" />
    <x-heroicon-o-moon class="hidden h-5 w-5" x-bind:class="!isDark ? '!block' : ''" />
</button>

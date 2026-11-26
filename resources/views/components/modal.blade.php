@props(['name'])

<div x-data="{ isModalOpened: false }" 
     @open-modal.window="
        let detail = $event.detail;
        let modalName = typeof detail === 'object' ? detail.name : detail;
        if (modalName === '{{ $name }}') isModalOpened = true;
     "
     @close-modal.window="
        let detail = $event.detail;
        let modalName = typeof detail === 'object' ? (detail.name || detail) : detail;
        if (modalName === '{{ $name }}') isModalOpened = false;
     "
     x-cloak
>
    <div x-show="isModalOpened" class="fixed inset-0 z-20 flex h-full w-full items-center justify-center p-4">
        <!-- Backdrop -->
        <div x-show="isModalOpened"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-50"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-50"
             x-transition:leave-end="opacity-0"
             class="absolute inset-0 bg-black opacity-50"
             @click="isModalOpened = false; $dispatch('close-modal', '{{ $name }}')"
        ></div>

        <!-- Modal Panel -->
        <div x-show="isModalOpened"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:scale-90"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:scale-90"
             class="relative z-20 max-h-modal w-full max-w-3xl overflow-y-auto rounded-lg border border-line bg-surface p-4 text-content shadow-2xl sm:max-h-modal-desktop sm:p-6"
        >
            {{ $slot }}
        </div>
    </div>
</div>
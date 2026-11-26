<div class="row-start-2 min-w-0 overflow-auto bg-canvas p-4">
    @if ($component !== '')
        <livewire:is
            :component="$component"
            :key="$component"
            :data="$data"
            lazy
        />
    @else
        <div class="flex h-full items-center justify-center text-center text-content-muted">
            {{ __('Select a project from the sidebar or create a new project to get started.') }}
        </div>
    @endif
</div>

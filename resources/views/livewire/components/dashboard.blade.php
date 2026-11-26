<div class="w-full min-w-0 max-w-full space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-content">{{ __('Dashboard') }}</h1>
        <p class="mt-1 text-sm text-content-muted">{{ __('A summary of your work across projects.') }}</p>
    </div>

    <section class="min-w-0 space-y-4">
        <h2 class="text-lg font-semibold text-content">{{ __('Upcoming deadlines') }}</h2>

        @if ($this->upcomingDeadlines->isEmpty())
            <div class="rounded-lg border border-line bg-surface px-5 py-6 text-sm text-content-muted shadow-sm">
                {{ __('There are no upcoming project or sprint deadlines.') }}
            </div>
        @else
            <div class="overflow-hidden rounded-lg border border-line bg-surface shadow-sm">
                @foreach ($this->upcomingDeadlines as $deadline)
                    <div wire:key="deadline-{{ $deadline['id'] }}"
                        class="flex flex-col gap-3 border-b border-line p-4 last:border-b-0 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-heroicon-o-calendar class="h-5 w-5 shrink-0 text-content-muted" />
                            <div class="min-w-0">
                                <h3 class="truncate font-medium text-content">{{ $deadline['title'] }}</h3>
                                <p class="truncate text-sm text-content-muted">{{ $deadline['description'] }}</p>
                            </div>
                        </div>

                        <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:items-center sm:justify-end">
                            <span class="whitespace-nowrap text-sm font-medium text-content">
                                {{ \Illuminate\Support\Carbon::parse($deadline['date'])->format('M j, Y') }}
                            </span>
                            <button type="button"
                                wire:click="$dispatch('switch-component', @js(['component' => 'project-details', 'data' => ['project_id' => $deadline['project_id']]]))"
                                class="btn-secondary w-full sm:w-auto">
                                {{ __('Open project') }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="min-w-0 space-y-4">
        <div class="flex min-w-0 flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold text-content">{{ __('My tasks') }}</h2>
            <span class="w-fit shrink-0 rounded-lg border border-line bg-surface px-3 py-2 text-sm text-content-muted">
                {{ trans_choice(':count task assigned|:count tasks assigned', $this->tasks->total(), ['count' => $this->tasks->total()]) }}
            </span>
        </div>

        @if ($this->tasks->isEmpty())
            <div class="rounded-lg border border-line bg-surface px-6 py-12 text-center shadow-sm">
                <x-heroicon-o-clipboard-document-list class="mx-auto h-10 w-10 text-content-muted" />
                <h3 class="mt-3 font-semibold text-content">{{ __('No tasks assigned yet') }}</h3>
                <p class="mt-1 text-sm text-content-muted">{{ __('Tasks assigned to you will appear here.') }}</p>
            </div>
        @else
            <div class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($this->tasks as $task)
                    @php
                        [$priorityBackground, $priorityText] = match ($task->priority->value) {
                            'low' => ['bg-green', 'text-green-darker'],
                            'medium' => ['bg-yellow', 'text-yellow-darker'],
                            'high', 'critical' => ['bg-red', 'text-red-darker'],
                            default => ['bg-green', 'text-green-darker'],
                        };
                    @endphp

                    <article wire:key="my-task-{{ $task->id }}"
                        class="flex min-w-0 max-w-full flex-col justify-between gap-5 rounded-lg border border-line bg-surface p-4 shadow-sm transition-all hover:bg-surface-raised hover:shadow-md">
                        <div class="min-w-0 space-y-3">
                            <div class="flex min-w-0 items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm text-content-muted">
                                        {{ $task->sprint->project->title }} <span aria-hidden="true">&middot;</span> {{ $task->sprint->name }}
                                    </p>
                                    <h3 class="mt-1 break-words font-semibold text-content">{{ $task->title }}</h3>
                                </div>
                                <span class="shrink-0 rounded-lg px-2 py-1 text-xs font-medium {{ $priorityBackground }} {{ $priorityText }}">
                                    {{ $task->priority->label() }}
                                </span>
                            </div>

                            <p class="line-clamp-2 break-words text-sm text-content-muted">{{ $task->description }}</p>

                            <span class="inline-flex max-w-full truncate rounded-lg border border-line bg-surface-raised px-2 py-1 text-xs text-content-muted">
                                {{ $task->status?->status ?? __('No status') }}
                            </span>
                        </div>

                        <button type="button"
                            wire:click="$dispatch('switch-component', @js(['component' => 'project-details', 'data' => ['project_id' => $task->sprint->project_id]]))"
                            class="btn-secondary w-full">
                            {{ __('Open project') }}
                        </button>
                    </article>
                @endforeach
            </div>

            <div class="min-w-0 max-w-full overflow-x-auto">
                {{ $this->tasks->links() }}
            </div>
        @endif
    </section>
</div>

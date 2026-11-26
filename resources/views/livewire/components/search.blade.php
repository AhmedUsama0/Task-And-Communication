<div x-data="{ isOpen: false }" class="relative z-40 max-md:order-3 flex items-center bg-surface w-full md:max-w-[50%] rounded-lg">
    <x-heroicon-o-magnifying-glass class="w-6 h-6 text-content-muted absolute left-2" />
    <input name="search"
        type="text"
        class="form-input pl-10"
        placeholder="Search for tasks or projects"
        @focus="isOpen = true"
        wire:model.live.debounce.500ms="query" 
    />
    @if ($query)
        <div x-show="isOpen" x-cloak class="absolute left-0 top-full z-50 mt-2 w-full bg-surface rounded-lg shadow-xl border border-line overflow-hidden">
            <ul class="divide-y divide-line max-h-96 overflow-y-auto">
                @forelse($this->results as $result)
                    <li>
                        @php($isProject = $result instanceof \App\Models\Project)
                        <a
                            @if ($isProject)
                                wire:click.prevent="$dispatch('switch-component', @js(['component' => 'project-details', 'data' => ['project_id' => $result->id]]))"
                                @click="isOpen = false"
                            @else
                                @click="
                                    isOpen = false;
                                    $dispatch('switch-component', @js(['component' => 'project-details', 'data' => ['project_id' => $result->project->id]]));
                                    $dispatch('open-modal', {
                                        name: 'task-details',
                                        task: @js([
                                            'id' => $result->id,
                                            'title' => $result->title,
                                            'description' => $result->description,
                                            'priority' => $result->priority->value,
                                            'status' => ['status' => $result->status?->status ?? ''],
                                            'created_by' => [
                                                'first_name' => $result->createdBy->first_name,
                                                'last_name' => $result->createdBy->last_name,
                                            ],
                                            'assigned_to' => $result->assignedTo ? [
                                                'first_name' => $result->assignedTo->first_name,
                                                'last_name' => $result->assignedTo->last_name,
                                            ] : null,
                                        ]),
                                        statuses: @js($result->project->statuses->pluck('status', 'id'))
                                    });
                                "
                            @endif
                            class="flex cursor-pointer gap-x-3 items-center px-4 py-3 hover:bg-line transition-colors group">
                            <div class="flex-shrink-0">
                                @if ($isProject)
                                    <div class="w-10 h-10 rounded bg-surface-raised flex items-center justify-center text-content-muted group-hover:bg-line group-hover:text-primary transition-colors">
                                        <x-heroicon-o-folder-minus class="w-6 h-6" />
                                    </div>
                                @else
                                    <div class="w-10 h-10 rounded bg-surface-raised flex items-center justify-center text-content-muted group-hover:bg-line group-hover:text-primary transition-colors">
                                        <x-heroicon-o-clipboard-document-list class="w-6 h-6" />
                                    </div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-semibold text-content truncate group-hover:text-primary">
                                        {{ $result->title }}
                                    </p>
                                    <span class="text-[10px] uppercase tracking-widest px-1.5 py-0.5 rounded border {{ $isProject ? 'bg-blue-50 text-blue-600 border-blue-100' : 'bg-green-50 text-green-600 border-green-100' }}">
                                        {{ $isProject ? __('Project') : __('Task') }}
                                    </span>
                                </div>
                                <div class="mt-1 flex items-center gap-2">
                                    @if ($isProject)
                                        <div class="flex items-center -space-x-3">
                                            @foreach ($result->team->take(3) as $member)
                                                <img
                                                    src="{{ $member->image }}"
                                                    alt="{{ $member->getFullName() }}"
                                                    title="{{ $member->getFullName() }}"
                                                    class="h-7 w-7 rounded-full border-2 border-surface object-cover"
                                                >
                                            @endforeach
                                            @if ($result->team->count() > 3)
                                                <span class="flex h-7 w-7 items-center justify-center rounded-full border-2 border-surface bg-surface-raised text-[10px] font-medium text-content-muted">
                                                    +{{ $result->team->count() - 3 }}
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-content-muted truncate">
                                            <span class="font-medium text-content">{{ $result->project->title }}</span>
                                        </span>
                                        <span class="rounded border border-line bg-surface-raised px-1.5 py-0.5 text-[10px] text-content-muted">
                                            {{ $result->status?->status ?? __('No status') }}
                                        </span>
                                        <div class="flex items-center -space-x-3">
                                            @if ($result->createdBy)
                                                <img
                                                    src="{{ $result->createdBy->image }}"
                                                    alt="{{ $result->createdBy->getFullName() }}"
                                                    title="{{ $result->createdBy->getFullName() }}"
                                                    class="h-7 w-7 rounded-full border-2 border-surface object-cover"
                                                >
                                            @endif
                                            @if ($result->assignedTo && $result->assignedTo->isNot($result->createdBy))
                                                <img
                                                    src="{{ $result->assignedTo->image }}"
                                                    alt="{{ $result->assignedTo->getFullName() }}"
                                                    title="{{ $result->assignedTo->getFullName() }}"
                                                    class="h-7 w-7 rounded-full border-2 border-surface object-cover"
                                                >
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <x-heroicon-s-chevron-right class="chevron-icon text-content-muted group-hover:text-primary" />
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-content-muted text-sm">
                        {{__('No results found for')}}
                        <span class="font-semibold">"{{ $query }}"</span>
                    </li>
                @endforelse
            </ul>
        </div>
    @endif
</div>

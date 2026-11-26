<div class="h-full bg-surface relative" x-data="{showProjectDetails: true, showActionsMenu: false}">
    <div class="flex items-start justify-between">
        <h1 class="min-w-0 break-words">{{$this->project->title}}</h1>

        <div class="flex shrink-0 items-center gap-1">
            {{-- Actions Menu --}}
            <div @click.away="showActionsMenu = false" class="relative">
                <button type="button"
                        @click="showActionsMenu = !showActionsMenu"
                        :aria-expanded="showActionsMenu"
                        aria-label="{{ __('Project actions') }}"
                        class="rounded p-2 text-content-muted hover:bg-surface-raised hover:text-content focus:outline-none focus:ring-2 focus:ring-primary">
                    <x-heroicon-o-ellipsis-horizontal class="w-5 h-5" />
                </button>

                <div x-show="showActionsMenu"
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="opacity-0 transform scale-95"
                     x-transition:enter-end="opacity-100 transform scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 transform scale-100"
                     x-transition:leave-end="opacity-0 transform scale-95"
                     class="absolute right-0 top-full z-50 mt-2 w-56 rounded-lg border border-line bg-surface shadow-lg">
                    <button type="button"
                            class="w-full cursor-pointer px-4 py-2 text-left text-sm text-content-muted hover:bg-line hover:text-content"
                            @click="$dispatch('open-modal', {name: 'edit-project'}); showActionsMenu = false">
                        {{ __('Edit Project') }}
                    </button>
                </div>
            </div>

            <button type="button"
                    @click="showProjectDetails = !showProjectDetails"
                    :aria-expanded="showProjectDetails"
                    aria-label="{{ __('Toggle Project Details') }}"
                    class="rounded p-2 text-content-muted hover:bg-surface-raised hover:text-content focus:outline-none focus:ring-2 focus:ring-primary">
                <x-heroicon-o-chevron-up class="chevron-icon" x-show="showProjectDetails" />
                <x-heroicon-o-chevron-down class="chevron-icon" x-show="!showProjectDetails" />
            </button>
        </div>
    </div>

    <div class="project-main-details mt-5 flex flex-col gap-y-4 sm:gap-y-5"
         x-show="showProjectDetails"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
    >
        <div class="flex flex-col gap-y-2 sm:flex-row sm:items-center sm:gap-x-10 sm:gap-y-0">
            <div class="flex items-center gap-x-2 text-content-muted sm:min-w-28">
                <x-heroicon-o-eye class="w-5 h-5" />
                <span>{{__('Visibility')}}</span>
            </div>
            <div class="flex max-w-full flex-wrap items-center gap-x-2 rounded-lg p-2 {{ $this->project->is_private ? 'bg-red text-red-500' : 'bg-green text-green-darker' }}">
                @if ($this->project->is_private)
                    <x-heroicon-o-lock-closed class="w-5 h-5 text-red-500" />
                    <span class="font-medium">{{__('Private Board')}}</span>
                @else
                    <x-heroicon-o-globe-alt class="w-5 h-5 text-green-darker" />
                    <span class="font-medium">{{__('Public Board')}}</span>
                @endif
            </div>
        </div>

        @if ($this->canEdit)
            @livewire('edit-project', [
                'project' => $this->project
            ], key('edit-project-' . $this->project->id))
        @endif
        <div class="flex flex-col gap-y-2 sm:flex-row sm:items-center sm:gap-x-10 sm:gap-y-0">
            <div class="flex items-center gap-x-2 text-content-muted sm:min-w-28">
                <x-heroicon-o-user class="w-5 h-5" />
                <span>{{__('Team')}}</span>
            </div>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                @foreach ($this->teamMembers as $member)
                    <x-team-member :member="$member" :canEdit="$this->canEdit" :projectOwnerId="$this->project->created_by" />
                @endforeach

                @if($this->canEdit)
                    <div class="relative" x-data="{ showInvite: false }">
                        <button @click="showInvite = !showInvite" class="w-10 h-10 rounded-full border border-dashed border-line flex items-center justify-center text-content-muted hover:text-primary hover:border-primary">
                            <x-heroicon-o-plus class="w-5 h-5" />
                        </button>
                        <div x-show="showInvite" @click.away="showInvite = false" class="absolute left-0 mt-2 w-64 bg-surface border border-line rounded-lg shadow-lg z-50 p-3" x-cloak>
                            <input type="text" wire:model.live.debounce.300ms="searchQuery" placeholder="Search by name or email..." class="w-full form-input text-sm rounded-md border-line focus:ring-primary focus:border-primary">
                            @if(!empty($this->searchResults))
                                <div class="mt-2 flex flex-col gap-y-1">
                                    @foreach($this->searchResults as $user)
                                        <button wire:click="addTeamMember({{ $user->id }})" @click="showInvite = false" class="flex items-center gap-2 p-2 hover:bg-surface-raised rounded text-left transition-colors">
                                            <img src="{{ $user->image }}" class="w-6 h-6 rounded-full object-cover">
                                            <span class="text-sm font-medium text-content">{{ $user->getFullName() }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
        <div class="flex flex-col gap-y-2 sm:flex-row sm:items-center sm:gap-x-10 sm:gap-y-0">
            <div class="flex items-center gap-x-2 text-content-muted sm:min-w-28">
                <x-heroicon-o-calendar class="w-5 h-5" />
                <span>{{__('Deadline')}}</span>
            </div>
            <span class="break-words text-sm font-medium">{{$this->project->deadline}}</span>
        </div>
    </div>
    <div class="flex flex-col">
        <div class="mt-6 overflow-x-auto overscroll-x-contain">
            <div class="grid gap-x-2" style="grid-template-columns: repeat({{$this->statuses->count()}}, 1fr)">
                @foreach ($this->statuses as $status)
                    <div wire:key="{{$status->id}}" class="min-w-64 break-words px-4 py-3 rounded-lg font-medium text-content bg-surface border border-line shadow-sm">
                        {{ $status->status }}
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex-1 overflow-y-auto mt-6">
            @foreach ($this->sprints as $sprint)
                <div wire:key="{{$sprint->id}}" x-data="{ collapsed: false }" class="mb-6">
                    {{-- Sprint Header --}}
                    <div @click="collapsed = !collapsed" class="mb-4 flex cursor-pointer flex-col items-start gap-y-3 rounded-lg border border-line bg-surface-raised px-3 py-3 font-medium text-content shadow-sm transition-colors hover:bg-line sm:flex-row sm:items-center sm:justify-between sm:px-4">
                        <div class="flex w-full min-w-0 flex-wrap items-center gap-x-4 gap-y-2 sm:w-auto">
                            <span class="min-w-0 break-words">{{ $sprint->name }}</span>

                            {{-- Sprint Meta (Dates & Status Badge) --}}
                            <div class="flex max-w-full flex-wrap items-center gap-x-2 gap-y-1 rounded-md bg-surface-raised px-2.5 py-1 text-xs font-normal text-content-muted" @click.stop>
                                <span>{{ \Carbon\Carbon::parse($sprint->start_date)->format('M d') }}</span>
                                <span>-</span>
                                <span>{{ \Carbon\Carbon::parse($sprint->end_date)->format('M d') }}</span>

                                @if($sprint->is_closed)
                                    <span class="rounded bg-surface-raised px-1.5 py-0.5 text-[10px] font-semibold uppercase text-content-muted">{{ __('Closed') }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex w-full shrink-0 items-center gap-x-3 sm:w-auto md:justify-end" @click.stop>
                            {{-- Edit Sprint Button --}}
                            @if($this->canEdit)
                                <button @click="$dispatch('open-modal', { name: 'edit-sprint', sprint: @js($sprint->only(['id', 'name', 'start_date', 'end_date', 'is_closed'])) })"
                                        class="flex min-h-10 min-w-10 items-center justify-center gap-1 rounded-md bg-surface-raised text-xs text-content transition-colors hover:bg-line"
                                        title="{{ __('Edit Sprint') }}"
                                        aria-label="{{ __('Edit Sprint') }}">
                                    <x-heroicon-o-pencil-square class="w-4 h-4" />
                                </button>

                                {{-- Add Task Button --}}
                                <button @click="$dispatch('open-modal', { name: 'create-task', sprintId: {{ $sprint->id }} })"
                                        class="flex min-h-10 items-center gap-1 whitespace-nowrap rounded-md bg-surface-raised px-2.5 py-1 text-xs text-content transition-colors hover:bg-line">
                                    <x-heroicon-o-plus class="w-4 h-4" />
                                    <span>{{ __('Add Task') }}</span>
                                </button>
                            @endif

                            {{-- Collapse Toggle --}}
                            <button type="button"
                                    @click.stop="collapsed = !collapsed"
                                    :aria-expanded="!collapsed"
                                    aria-label="{{ __('Toggle sprint') }}"
                                    class="flex min-h-10 min-w-10 items-center justify-center rounded-md transition-colors hover:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-primary">
                                <span class="transition-transform duration-200" :class="{ 'rotate-180': collapsed }">
                                    <x-heroicon-o-chevron-down class="chevron-icon h-5 w-5" />
                                </span>
                            </button>
                        </div>
                    </div>

                    {{-- Sprint Content Grid --}}
                    <div x-show="!collapsed"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="overflow-x-auto overscroll-x-contain">
                        <div class="grid gap-x-2" style="grid-template-columns: repeat({{ $this->statuses->count() }}, 1fr)">
                            @foreach ($this->statuses as $status)
                                <div wire:key="{{$sprint->id}}-{{$status->id}}" class="min-w-64 flex flex-col gap-y-3">
                                @php
                                    $tasks = $sprint->tasks[$status->status] ?? [];
                                @endphp

                                @foreach ($tasks as $task)
                                    <div wire:key="{{$status->id}}-{{$task->id}}"
                                        class="cursor-pointer px-4 py-3 rounded-lg border border-line bg-surface hover:bg-surface-raised hover:shadow-md transition-all shadow-sm"
                                        @click="$dispatch('open-modal', {
                                            name: 'task-details',
                                            task: @js([
                                                'id' => $task->id,
                                                'title' => $task->title,
                                                'description' => $task->description,
                                                'priority' => $task->priority->value,
                                                'status' => ['status' => $task->status->status],
                                                'created_by' => [
                                                    'first_name' => $task->createdBy->first_name,
                                                    'last_name' => $task->createdBy->last_name,
                                                ],
                                                'assigned_to' => $task->assignedTo ? [
                                                    'first_name' => $task->assignedTo->first_name,
                                                    'last_name' => $task->assignedTo->last_name,
                                                ] : null,
                                            ]),
                                            statuses: @js($this->statuses->pluck('status', 'id'))
                                        })"
                                    >
                                        <div class="flex justify-between items-center mb-2">
                                            @php
                                                $taskPriority = $task->priority;

                                                [$background,$textIcon] = match ($taskPriority->value) {
                                                    'low' => ['bg-green','text-green-darker'],
                                                    'medium' => ['bg-yellow','text-yellow-darker'],
                                                    'high', 'critical' => ['bg-red','text-red-darker'],
                                                    default =>  ['bg-green','text-green-darker'],
                                                };
                                            @endphp
                                            <div class="flex items-center gap-x-2 p-1.5 rounded-lg {{$background}}">
                                                <x-heroicon-o-cog-6-tooth class="w-5 h-5 {{$textIcon}}"/>
                                                <span class="{{$textIcon}}">{{ $taskPriority->label() }}</span>
                                            </div>
                                        </div>
                                        <h3 class="text-content font-semibold">{{ $task->title }}</h3>
                                        <p class="text-content-muted font-semibold line-clamp-1"> {{ $task->description }}</p>
                                        <div class="flex items-center justify-between mt-3">
                                            <div class="flex items-center gap-x-3">
                                                @if ($task->assignedTo)
                                                    <img
                                                        loading="lazy"
                                                        class="rounded-full w-10 h-10"
                                                        src="{{ $task->assignedTo->image }}"
                                                        alt="{{ $task->assignedTo->getFullName() }}">
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-x-3">
                                                <x-heroicon-o-chat-bubble-oval-left class="w-5 h-5 text-content-muted"/>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @livewire('create-task', ['statuses' => $this->statuses, 'teamMembers' => $this->teamMembers], key('create-task-' . $this->project->id))
    @livewire('edit-sprint')
</div>
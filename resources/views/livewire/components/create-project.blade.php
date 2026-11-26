<div class="w-full order-3 md:order-4 lg:w-auto">
    <button @click="$dispatch('open-modal', 'create-project')" class="btn btn-primary w-full lg:w-auto">
        {{ __('Create new project') }}
    </button>

    <x-modal name="create-project">
        <div x-data="{ selectedMembers: [], isDropdownOpened: false }"
             @close-modal.window="selectedMembers = []"
        >

            <!-- Step Indicator Circles -->
            <div class="mb-6 flex items-center justify-center gap-4 border-b border-line pb-4">
                <div class="flex items-center gap-2">
                    <div :class="$wire.step === 1 ? 'bg-blue-600 text-white' : 'bg-surface-raised text-content-muted'" 
                         class="w-8 h-8 rounded-full flex items-center justify-center font-semibold text-sm transition"
                    >
                        1
                    </div>
                    <span class="text-sm font-medium" :class="$wire.step === 1 ? 'text-white' : 'text-content-muted'">
                        {{ __('Project Details') }}
                    </span>
                </div>

                <div class="w-10 h-0.5 bg-line"></div>

                <div class="flex items-center gap-2">
                    <div :class="$wire.step === 2 ? 'bg-blue-600 text-white' : 'bg-surface-raised text-content-muted'" 
                         class="w-8 h-8 rounded-full flex items-center justify-center font-semibold text-sm transition"
                    >
                        2
                    </div>
                    <span class="text-sm font-medium" :class="$wire.step === 2 ? 'text-white' : 'text-content-muted'">
                        {{ __('Sprints') }}
                    </span>
                </div>
            </div>

            <!-- STEP 1: PROJECT BASIC DATA -->
            <div x-show="$wire.step === 1">
                <form wire:submit.prevent="nextStep">
                    <div class="mb-5">
                        <label for="title" class="form-label">{{__('Title')}}</label>
                        <input type="text" 
                               id="title" 
                               placeholder="{{__('Enter the title')}}" 
                               class="form-input"
                               wire:model="title"
                        />
                        @error('title')
                            <span class="form-error">{{$message}}</span>
                        @enderror
                    </div>

                    <div class="mb-5">
                        <label for="deadline" class="form-label">{{__('Deadline')}}</label>
                        <input type="date" id="deadline" wire:model="deadline" class="form-input w-full"/>
                        @error('deadline')
                            <span class="form-error">{{$message}}</span>
                        @enderror
                    </div>

                    <div class="mb-5">
                        <label for="is_private" class="form-label">{{__('Is Private')}}</label>
                        <select name="is_private" id="is_private" wire:model="is_private" class="form-select w-full">
                            <option value="1">Yes</option>
                            <option value="0" selected>No</option>
                        </select>
                        @error('is_private')
                            <span class="form-error">{{$message}}</span>
                        @enderror
                    </div>
                    <div class="mb-5">
                        <label for="members" class="form-label">{{__('Members')}}</label>
                        <div class="relative">
                            <input type="search"
                                   wire:model.live.debounce.300ms="search"
                                   @focus="isDropdownOpened = true"
                                   @click.outside="isDropdownOpened = false"
                                   placeholder="{{__('Search users...')}}"
                                   class="form-input"
                            >
                            
                            @if($search && count($users) > 0)
                                <ul x-show="isDropdownOpened" 
                                    class="absolute z-30 left-0 right-0 mt-1 max-h-48 overflow-y-auto bg-surface-raised border border-line rounded-lg shadow-lg"
                                >
                                    @foreach($users as $user)
                                        <li wire:key="user-{{ $user->id }}"
                                            @click="
                                                if (!selectedMembers.some(member => member.id === {{ $user->id }})) {
                                                    selectedMembers.push(@js($user));
                                                    $wire.selectedMembersIds.push({{ $user->id }});
                                                    isDropdownOpened = false;
                                                }
                                            "
                                            class="px-4 py-2 text-sm text-content cursor-pointer flex items-center gap-2 border-b border-line last:border-b-0"
                                            :class="{
                                                'opacity-50 cursor-not-allowed bg-surface pointer-events-none': selectedMembers.some(member => member.id === {{ $user->id }}),
                                                'hover:bg-line': !selectedMembers.some(member => member.id === {{ $user->id }})
                                            }">
                                            <img src="{{ $user->image }}" 
                                                 alt="{{ $user->getFullName() }}" 
                                                 class="w-6 h-6 rounded-full object-cover"
                                            >
                                            <span>{{ $user->getFullName() }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @elseif($search && count($users) === 0)
                                <div class="absolute z-30 left-0 right-0 mt-1 bg-surface-raised border border-line rounded-lg shadow-lg p-3 text-sm text-content-muted text-center">
                                    {{ __('No users found.') }}
                                </div>
                            @endif

                            <!-- Selected Members Badges -->
                            <div class="flex flex-wrap gap-2 mt-3" x-show="selectedMembers.length > 0">
                                <template x-for="(member, index) in selectedMembers" :key="member.id">
                                    <div class="flex items-center gap-2 bg-surface-raised border border-line px-3 py-1.5 rounded-full text-sm">
                                        <img :src="member.image" class="w-5 h-5 rounded-full object-cover">
                                        <span x-text="member.first_name + ' ' + member.last_name"></span>
                                        <button type="button" 
                                                @click="
                                                    selectedMembers.splice(index, 1);
                                                    $wire.selectedMembersIds = $wire.selectedMembersIds.filter(id => id !== member.id);
                                                "
                                                class="text-content-muted hover:text-red-400 transition ml-1 focus:outline-none"
                                        >
                                            <x-heroicon-o-x-mark class="w-4 h-4" />
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                        @error('selectedMembersIds')
                            <span class="form-error">{{$message}}</span>
                        @enderror
                    </div>
                    <button type="submit" class="w-full btn btn-primary">
                        {{__('Next')}}
                    </button>
                </form>
            </div>

            <!-- STEP 2: SPRINTS DATA -->
             <!-- Too Look at if we should use x-model and if how to render error message without index (see error message) -->
            <div x-show="$wire.step === 2">
                <form wire:submit="saveProject">
                    <legend class="text-lg font-medium mb-4">{{__('Sprints')}}</legend>
                    @foreach($sprints as $index => $sprint)
                        <div wire:key="sprint-{{ $sprint['id'] }}" class="mb-4 p-4 border border-line rounded-lg bg-surface-raised">
                            <div class="mb-5">
                                <label class="form-label">{{__('Name')}}</label>
                                <input type="text" placeholder="{{__('Enter the sprint name')}}"
                                       x-model="$wire.sprints[{{ $index }}].name"
                                       class="form-input"
                                >
                                @error("sprints.$index.name")
                                    <span class="form-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="mb-5">
                                <label class="form-label">{{__('Start date')}}</label>
                                <input type="date" x-model="$wire.sprints[{{ $index }}].start_date"
                                    class="form-input"
                                >
                                @error("sprints.$index.start_date")
                                    <span class="form-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="mb-5">
                                <label class="form-label">{{__('End date')}}</label>
                                <input type="date" x-model="$wire.sprints[{{ $index }}].end_date"
                                    class="form-input"
                                >
                                @error("sprints.$index.end_date")
                                    <span class="form-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    @endforeach

                    <div class="flex gap-3 mb-5">
                        <button type="button" @click="$wire.addSprint" class="btn btn-secondary">
                            {{__('Add sprint')}}
                        </button>
                    </div>

                    <div class="flex gap-3">
                        <button type="button" wire:click="previousStep" class="w-1/2 btn btn-secondary">
                            {{__('Back')}}
                        </button>
                        <button type="submit" class="w-1/2 btn btn-primary">
                            {{__('Submit')}}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </x-modal>
</div>

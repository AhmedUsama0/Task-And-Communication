<div>
    <x-modal name="edit-project">
        <div
            x-data="{
                activeTab: 'basic'
            }"
            x-cloak>
            <div class="p-6 bg-surface">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-xl font-semibold text-heading">
                            {{ __('Edit Project') }}
                        </h2>
                        <p class="mt-1 text-sm text-content-muted">
                            {{ __('Update your project settings.') }}
                        </p>
                    </div>
                </div>
                <div class="border-b border-line mb-6">
                    <nav class="flex gap-6" aria-label="{{ __('Project settings') }}">
                        <button
                            type="button"
                            @click="activeTab = 'basic'"
                            :class="activeTab === 'basic'
                                ? 'border-blue-500 text-blue-400'
                                : 'border-transparent text-content-muted hover:text-content'"
                            :aria-selected="activeTab === 'basic'"
                            id="tab-basic"
                            class="pb-3 border-b-2 transition-colors">
                            {{ __('Basic Settings') }}
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'sprints'"
                            :class="activeTab === 'sprints'
                                ? 'border-blue-500 text-blue-400'
                                : 'border-transparent text-content-muted hover:text-content'"
                            :aria-selected="activeTab === 'sprints'"
                            id="tab-sprints"
                            class="pb-3 border-b-2 transition-colors">
                            {{ __('Sprints') }}
                        </button>
                    </nav>
                </div>
                <div x-show="activeTab === 'basic'" x-cloak aria-labelledby="tab-basic">
                    <form wire:submit="updateProjectDetails">
                        <div class="space-y-5">
                            <div>
                                <label for="editProjectTitle" class="form-label">
                                    {{ __('Project Title') }}
                                </label>
                                <input
                                    id="editProjectTitle"
                                    type="text"
                                    wire:model="title"
                                    class="form-input">

                                @error('title')
                                <span class="form-error">
                                    {{ $message }}
                                </span>
                                @enderror
                            </div>

                            {{-- Deadline --}}
                            <div>
                                <label
                                    for="editProjectDeadline"
                                    class="form-label">
                                    {{ __('Deadline') }}
                                </label>

                                <input
                                    id="editProjectDeadline"
                                    type="date"
                                    wire:model="deadline"
                                    class="form-input">

                                @error('deadline')
                                <span class="form-error">
                                    {{ $message }}
                                </span>
                                @enderror
                            </div>

                            <div>
                                <label
                                    for="editProjectPrivacy"
                                    class="form-label">
                                    {{ __('Privacy') }}
                                </label>

                                <select
                                    id="editProjectPrivacy"
                                    wire:model="is_private"
                                    class="form-select">
                                    <option value="1">
                                        {{ __('Private') }}
                                    </option>

                                    <option value="0">
                                        {{ __('Public') }}
                                    </option>
                                </select>

                                @error('is_private')
                                <span class="form-error">
                                    {{ $message }}
                                </span>
                                @enderror
                            </div>
                        </div>
                        <div class="mt-6 text-right">
                            <button
                                type="submit"
                                class="btn btn-primary">
                                {{ __('Save Changes') }}
                            </button>
                        </div>
                    </form>
                </div>
                <div x-show="activeTab === 'sprints'" x-cloak aria-labelledby="tab-sprints">
                    <form wire:submit="addSprint" class="mb-8">
                        <h3 class="text-sm font-medium text-content-muted mb-4">
                            {{ __('Add Sprint') }}
                        </h3>
                        <div class="flex flex-col gap-y-4">
                            <div>
                                <label
                                    for="newSprintName"
                                    class="form-label">
                                    {{ __('Name') }}
                                </label>
                                <input
                                    id="newSprintName"
                                    type="text"
                                    wire:model="newSprint.name"
                                    class="w-full rounded-lg bg-surface border-line text-content focus:border-blue-500 focus:ring-blue-500"
                                >
                                @error('newSprint.name')
                                <span class="form-error">
                                    {{ $message }}
                                </span>
                                @enderror
                            </div>
                            <div>
                                <label
                                    for="newSprintStartDate"
                                    class="form-label">
                                    {{ __('Start Date') }}
                                </label>
                                <input
                                    id="newSprintStartDate"
                                    type="date"
                                    wire:model="newSprint.start_date"
                                    class="w-full rounded-lg bg-surface border-line text-content focus:border-blue-500 focus:ring-blue-500"
                                >
                                @error('newSprint.start_date')
                                <span class="form-error">
                                    {{ $message }}
                                </span>
                                @enderror
                            </div>
                            <div>
                                <label
                                    for="newSprintEndDate"
                                    class="form-label">
                                    {{ __('End Date') }}
                                </label>
                                <input
                                    id="newSprintEndDate"
                                    type="date"
                                    wire:model="newSprint.end_date"
                                    class="w-full rounded-lg bg-surface border-line text-content focus:border-blue-500 focus:ring-blue-500"
                                >
                                @error('newSprint.end_date')
                                <span class="form-error">
                                    {{ $message }}
                                </span>
                                @enderror
                            </div>
                            <div>
                                <label for="newSprintIsClosed" class="form-label">
                                    {{ __('Is Closed') }}
                                </label>
                                <select id="newSprintIsClosed" wire:model="newSprint.is_closed" class="form-select">
                                    <option value="0">{{ __('No') }}</option>
                                    <option value="1">{{ __('Yes') }}</option>
                                </select>
                            </div>
                            @error('newSprint.is_closed') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="mt-4 text-right">
                            <button
                                type="submit"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
                                {{ __('Add Sprint') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </x-modal>
</div>

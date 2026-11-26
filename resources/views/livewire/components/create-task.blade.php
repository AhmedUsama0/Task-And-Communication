<x-modal name="create-task">
    <div x-data 
        @open-modal.window="
            if ($event.detail?.name === 'create-task') {
                $wire.sprintId = $event.detail.sprintId;
            }
         "
    >
        <form wire:submit.prevent="createTask" class="space-y-6">
            <div>
                <label for="title" class="form-label">{{ __('Title') }}</label>
                <input type="text" id="title" wire:model="title" placeholder="{{ __('Enter task title') }}" class="form-input">
                @error('title') <span class="form-error">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="description" class="form-label">{{ __('Description') }}</label>
                <textarea id="description" wire:model="description"
                          placeholder="{{ __('Enter task description') }}"
                          class="form-textarea h-24"
                          rows="4"
                >
                </textarea>
                @error('description') <span class="form-error">{{ $message }}</span> @enderror
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="priority" class="form-label">
                        {{ __('Priority') }}
                    </label>
                    <select id="priority" wire:model="priority" class="form-select">
                        <option value="{{ \App\Enums\TaskPriority::Low->value }}">{{ __('Low') }}</option>
                        <option value="{{ \App\Enums\TaskPriority::Medium->value }}">{{ __('Medium') }}</option>
                        <option value="{{ \App\Enums\TaskPriority::High->value }}">{{ __('High') }}</option>
                        <option value="{{ \App\Enums\TaskPriority::Critical->value }}">{{ __('Critical') }}</option>
                    </select>
                    @error('priority') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="status_id" class="form-label">{{ __('Status') }}</label>
                    <select id="status_id" wire:model="status_id" class="form-select">
                        <option value="">{{ __('Select a status') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status['id'] }}" {{ $status_id === $status['id'] ? 'selected' : '' }}>{{ $status['status'] }}</option>
                        @endforeach
                    </select>
                    @error('status_id') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div>
                <label for="assignedTo" class="form-label">
                    {{ __('Assignee (Optional)') }}
                </label>
                <select id="assignedTo" wire:model="assignedTo" class="form-select">
                    <option value="">{{ __('Unassigned') }}</option>
                    @foreach ($teamMembers as $member)
                        <option value="{{ $member['id'] }}" {{ $assignedTo == $member['id'] ? 'selected' : '' }}>
                            {{ $member['first_name'] }} {{ $member['last_name'] }}
                        </option>
                    @endforeach
                </select>
                @error('assignedTo') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="flex justify-end pt-4 gap-2">
                <button type="button" @click="$dispatch('close-modal', { name: 'create-task' })" class="btn btn-secondary">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" class="btn btn-primary">
                    {{ __('Create Task') }}
                </button>
            </div>
        </form>
    </div>
</x-modal>
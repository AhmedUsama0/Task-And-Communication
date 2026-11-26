<x-modal name="edit-sprint">
    <div
        @open-modal.window="
              if ($event.detail?.name === 'edit-sprint') {
                  $wire.sprintId = $event.detail.sprint.id;
                  $wire.name = $event.detail.sprint.name;
                  $wire.startDate = $event.detail.sprint.start_date;
                  $wire.endDate = $event.detail.sprint.end_date;
                  $wire.isClosed = $event.detail.sprint.is_closed;
              }
         "
        @close-modal.window="
              if ($event.detail?.name === 'edit-sprint') {
                  $wire.sprintId = null;
                  $wire.name = '';
                  $wire.startDate = '';
                  $wire.endDate = '';
                  $wire.isClosed = false;
              }
         ">
        <template x-if="$wire.sprintId">
            <div class="p-6 bg-surface">
                <h2 class="text-xl font-bold mb-4 text-heading">{{ __('Edit Sprint') }}</h2>
                <form wire:submit.prevent="updateSprint" class="space-y-4">
                    <div>
                        <label for="editSprintName" class="form-label">
                            {{ __('Sprint Name') }}
                        </label>
                        <input type="text" id="editSprintName" wire:model="name" class="form-input">
                        @error('name') <span class="form-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="editSprintStartDate" class="form-label">
                                {{ __('Start Date') }}
                            </label>
                            <input type="date" id="editSprintStartDate"
                                wire:model="startDate"
                                class="form-input">
                            @error('startDate') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="editSprintEndDate" class="form-label">
                                {{ __('End Date') }}
                            </label>
                            <input type="date" id="editSprintEndDate"
                                wire:model="endDate"
                                class="form-input">
                            @error('endDate') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="flex items-center gap-x-2 pt-2">
                        <label for="editSprintIsClosed" class="text-sm font-medium text-content-muted">
                            {{ __('Is Closed') }}
                        </label>
                        <select id="editSprintIsClosed" wire:model="isClosed" class="form-select">
                            <option value="1">{{ __('Yes') }}</option>
                            <option value="0">{{ __('No') }}</option>
                        </select>
                    </div>
                    @error('isClosed') <span class="form-error">{{ $message }}</span> @enderror
                    <div class="flex justify-end gap-x-3 pt-4 border-t border-line">
                        <button type="button"
                            @click="$dispatch('close-modal', { name: 'edit-sprint' })"
                            class="btn btn-secondary">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit"
                            class="btn btn-primary">
                            {{ __('Update Sprint') }}
                        </button>
                    </div>
                </form>
            </div>
        </template>
    </div>
</x-modal>
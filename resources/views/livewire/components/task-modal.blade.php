<x-modal name="task-details">
    <div x-data="{
            subscribeToTask(taskId) {
                window.Echo.private(`task-${taskId}`)
                    .listen('CommentPosted', ({ comment }) => {
                        if (Number($wire.activeTaskId) !== Number(taskId)
                            || Number(comment.task_id) !== Number(taskId)) {
                            return;
                        }

                        if (!$wire.comments.some(item => Number(item.id) === Number(comment.id))) {
                            $wire.comments.unshift(comment);
                        }
                    });
            }
         }"
        @open-modal.window="
            if ($event.detail?.name === 'task-details') {
                task = $event.detail.task;
                $wire.statuses = $event.detail.statuses;
                $wire.taskTitle = task.title;
                $wire.taskDescription = task.description;
                $wire.taskStatus = task.status.status;
                $wire.taskPriority = task.priority;
                $wire.taskCreatedBy = task.created_by.first_name + ' ' + task.created_by.last_name;
                $wire.taskAssignedTo = task.assigned_to.first_name + ' ' + task.assigned_to.last_name;

                $wire.openTask(task.id).then(() => {
                    if (Number(task?.id) === Number($event.detail.task.id)) {
                        subscribeToTask(task.id);
                    }
                });
            }
         "
        @close-modal.window="
            if ($event.detail === 'task-details' || $event.detail?.name === 'task-details') {
                window.Echo.leave(`task-${$wire.activeTaskId}`);
            }
         ">
        <div class="grid min-h-64 grid-cols-1 gap-5 sm:grid-cols-12 sm:gap-6">
            <div class="sm:col-span-12">
                <label for="taskStatus" class="form-label">{{ __('Status') }}</label>
                <select id="taskStatus"
                    name="status"
                    @change.prevent="$wire.changeTaskStatus($el.value)"
                    class="form-select w-full sm:max-w-xs">
                    <template x-for="(status, id) in $wire.statuses" :key="id">
                        <option
                            :value="id"
                            x-text="status"
                            :selected="status == $wire.taskStatus"></option>
                    </template>
                </select>
            </div>

            <section class="min-w-0 border-b border-line pb-5 sm:col-span-7 sm:border-b-0 sm:border-r sm:pb-0 sm:pr-6">
                <h2 x-text="$wire.taskTitle" class="mt-1 break-words font-semibold"></h2>
                <p x-text="$wire.taskDescription" class="mt-2 whitespace-pre-line break-words text-sm text-content-muted"></p>
            </section>

            <section class="min-w-0 sm:col-span-5">
                <h3 class="mb-3 text-sm font-semibold text-content">{{ __('Task details') }}</h3>
                <dl class="space-y-3 text-sm">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                        <dt class="shrink-0 text-content-muted">{{ __('Reported By') }}</dt>
                        <dd class="break-words font-medium sm:text-right" x-text="$wire.taskCreatedBy"></dd>
                    </div>
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                        <dt class="shrink-0 text-content-muted">{{ __('Assigned To') }}</dt>
                        <dd class="break-words font-medium sm:text-right" x-text="$wire.taskAssignedTo"></dd>
                    </div>
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                        <dt class="shrink-0 text-content-muted">{{ __('Priority') }}</dt>
                        <dd class="break-words font-medium sm:text-right" x-text="$wire.taskPriority"></dd>
                    </div>
                </dl>
            </section>

            <div class="border-t border-line pt-5 sm:col-span-12">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <button type="button"
                            @click="$wire.startEditing()"
                            x-show="$wire.canEdit && !$wire.isEditing"
                            class="btn btn-primary w-full sm:w-auto">
                            {{ __('Edit Task') }}
                        </button>
                        @if ($canEdit)
                            <button type="button"
                                @click="$wire.deleteTask()"
                                class="btn btn-danger w-full sm:w-auto">
                                {{ __('Delete Task') }}
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            @if ($isEditing)
            <div class="border-t border-line pt-5 sm:col-span-12">
                <form wire:submit.prevent="updateTask" class="space-y-4">
                    <div>
                        <label for="editTitle" class="form-label">
                            {{ __('Title') }}
                        </label>
                        <input type="text" id="editTitle"
                            wire:model="editTitle"
                            placeholder="{{ __('Enter task title') }}"
                            class="form-input">
                        @error('editTitle') <span class="form-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="editDescription" class="form-label">
                            {{ __('Description') }}
                        </label>
                        <textarea id="editDescription"
                            wire:model="editDescription"
                            placeholder="{{ __('Enter task description') }}"
                            class="form-textarea h-24"
                            rows="4"></textarea>
                        @error('editDescription') <span class="form-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="editPriority" class="form-label">
                                {{ __('Priority') }}
                            </label>
                            <select id="editPriority"
                                wire:model="editPriority"
                                class="form-select">
                                <option value="low">{{ __('Low') }}</option>
                                <option value="medium">{{ __('Medium') }}</option>
                                <option value="high">{{ __('High') }}</option>
                                <option value="critical">{{ __('Critical') }}</option>
                            </select>
                            @error('editPriority') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="editAssignedTo" class="form-label">
                            {{ __('Assignee (Optional)') }}
                        </label>
                        <select id="editAssignedTo"
                            wire:model="editAssignedTo"
                            class="form-select">
                            <option value="">{{ __('Unassigned') }}</option>
                            @foreach ($editTeamMembers as $member)
                            <option value="{{ $member['id'] }}">{{ $member['first_name'] }} {{ $member['last_name'] }}</option>
                            @endforeach
                        </select>
                        @error('editAssignedTo') <span class="form-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <button type="button"
                            wire:click="cancelEdit"
                            class="btn-secondary w-full sm:w-auto">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit"
                            class="btn btn-primary w-full sm:w-auto">
                            {{ __('Update Task') }}
                        </button>
                    </div>
                </form>
            </div>
            @endif

            <section class="max-h-comments space-y-3 overflow-y-auto border-line pt-5 sm:col-span-12 sm:max-h-96">
                <h3 class="font-semibold text-content">{{ __('Comments') }}</h3>
                <template x-if="$wire.comments.length === 0">
                    <div class="rounded-lg bg-surface-raised py-4 text-center text-sm text-content-muted">{{ __('No comments yet.') }}</div>
                </template>
                <template x-for="comment in $wire.comments" :key="comment.id">
                    <article class="comment rounded-lg border border-line bg-surface-raised p-3">
                        <div class="mb-2 flex min-w-0 items-center gap-x-3">
                            <img class="h-8 w-8 shrink-0 rounded-full object-cover"
                                :src="comment.comment_by.image"
                                :alt="comment.comment_by.first_name + ' ' + comment.comment_by.last_name" />
                            <span class="min-w-0 break-words text-sm font-medium text-content-muted"
                                x-text="comment.comment_by.first_name + ' ' + comment.comment_by.last_name"></span>
                        </div>
                        <p class="whitespace-pre-line break-words text-sm text-content" x-text="comment.content"></p>
                    </article>
                </template>
            </section>

            <div class="min-w-0 sm:col-span-12">
                <label for="taskComment" class="form-label">{{ __('Add a comment') }}</label>
                <textarea wire:model="comment"
                    @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.handleNewComment(); }"
                    class="form-textarea w-full"
                    name="comment"
                    id="taskComment"
                    rows="3"
                    placeholder="{{ __('Your comment here...') }}"></textarea>
                @error('comment') <span class="form-error">{{ $message }}</span> @enderror
                @error('activeTaskId') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>
</x-modal>
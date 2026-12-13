<div x-data="{ collapsed: false, visible: true, typingUser: null, typingTimeout: null, fullscreenImage: null, isPickerShown: false }"
    x-show="visible"
    x-on:emoji-click="$wire.message += $event.detail.unicode; $wire.startedTyping()"
    x-on:show-conversation-{{ $conversationId }}.window="visible = true"
    x-on:typing-indicator.window="
        if ($event.detail.typing) {
            typingUser = $event.detail.user;

            if (typingTimeout) {
                clearTimeout(typingTimeout);
            }

            typingTimeout = setTimeout(() => { typingUser = null;}, 3000);
        } else {
            typingUser = null;
            clearTimeout(typingTimeout);
        }
    "
    class="w-80 rounded-lg flex flex-col-reverse bg-surface"
    :class="collapsed ? '' : 'border border-line shadow-lg'"
>
    <div class="header p-3 bg-primary text-content flex items-center justify-between order-last">
        <div class="flex flex-col flex-1 truncate cursor-pointer" @click="collapsed = !collapsed">
            <p class="font-medium">{{$receiver}}</p>
        </div>
        <div class="flex items-center gap-x-1">
            <button @click="collapsed = !collapsed" class="p-1 hover:bg-blue-600 rounded transition-colors">
                <span class="transition-transform duration-200 block" :class="{ 'rotate-180': !collapsed }">
                    <x-heroicon-o-chevron-up class="chevron-icon h-5 w-5" />
                </span>
            </button>
            <button @click="visible = false" class="p-1 hover:bg-blue-600 rounded transition-colors">
                <x-heroicon-o-x-mark class="w-5 h-5" />
            </button>
        </div>
    </div>
    <div x-show="!collapsed" class="bg-surface">
        <div x-show="typingUser" x-cloak class="px-4 py-2 bg-surface-raised border-b border-line">
            <p class="text-xs text-content-muted italic" x-text="typingUser ? typingUser.first_name + ' {{ __('is typing...') }}' : ''"></p>
        </div>
        <div id="messages-{{ $conversationId }}" 
             x-init="$el.scrollTop = $el.scrollHeight"
             class="messages bg-surface-raised h-75 p-4 overflow-y-auto flex flex-col gap-y-3"
        >
           @if(count($this->messages) >= $messagesCount)
               <div class="flex justify-center pb-2">
                   <button wire:click="loadMoreMessages" class="text-xs text-primary hover:underline">{{ __('Load older messages') }}</button>
               </div>
           @endif
           @foreach ($this->messages as $message)
                @php 
                $isAuthUserMessage =  $message['sender_id'] === Auth::id(); 
                @endphp
               <div wire:key="{{ $message['id'] }}" 
                    class="flex items-start gap-x-3 {{ $isAuthUserMessage ? 'flex-row-reverse' : '' }}">
                   <img class="rounded-full w-10 h-10 flex-shrink-0 border-2 border-line shadow-sm" src="{{ $message['user']['image'] }}">
                   <div class="flex flex-col {{ $isAuthUserMessage ? 'items-end' : 'items-start' }} max-w-[75%]">
                       <p class="text-xs text-content-muted mb-1 px-1">
                           {{ $isAuthUserMessage ? __('You') : $message['user']['first_name'] }}
                       </p>
                       <div class="flex flex-col gap-2">
                            @if($message['content'])
                               <p class="p-3 rounded-lg whitespace-pre-line {{ $isAuthUserMessage ? 'bg-primary-lighter dark:bg-primary text-content dark:text-white' : 'bg-surface dark:bg-surface-raised text-content dark:text-content border border-line dark:border-line' }} shadow-sm">
                                   {{ $message['content'] }}
                                </p>
                           @endif
                           @if(!empty($message['attachments']))
                               <div class="flex flex-wrap gap-1.5 {{ $isAuthUserMessage ? 'justify-end' : 'justify-start' }}">
                                   @foreach($message['attachments'] as $attachment)
                                       @if(isset($attachment['type']) && $attachment['type'] === 'image')
                                           <img src="{{ $attachment['path'] }}" 
                                                alt="attachment" 
                                                loading="lazy"
                                                @click="fullscreenImage = '{{ $attachment['path'] }}'"
                                                class="cursor-pointer w-20 h-20 object-cover rounded-lg border border-line shadow-sm"
                                            >
                                       @else
                                           <a href="{{ $attachment['path'] }}" target="_blank" download="{{ $attachment['original_name'] ?? 'document' }}" class="flex items-center gap-2 p-2 bg-surface border border-line rounded-lg shadow-sm hover:bg-surface-raised transition-colors">
                                                <x-heroicon-o-document class="w-6 h-6 text-content-muted" />
                                                <div class="flex flex-col">
                                                    <span class="text-xs font-medium text-content truncate max-w-[120px]">{{ $attachment['original_name'] ?? 'Document' }}</span>
                                                    <span class="text-[10px] text-content-muted">{{ $attachment['size'] ? round($attachment['size'] / 1024) . ' KB' : '' }}</span>
                                                </div>
                                           </a>
                                       @endif
                                   @endforeach
                                    <img :src="fullscreenImage"
                                        x-show="fullscreenImage"
                                        x-cloak 
                                        alt="attachment" 
                                        loading="lazy"
                                        class="fixed inset-0 w-full h-full object-contain z-20 rounded-none border-0 p-4 pointer-events-none"
                                     >
                                    <div x-show="fullscreenImage"
                                        x-cloak
                                        @click="fullscreenImage = null"
                                        class="fixed inset-0 bg-black bg-opacity-40 z-10">
                                    </div>
                               </div>
                           @endif
                       </div>
                   </div>
               </div>
           @endforeach
        </div>
        <div class="border-t border-line p-2 bg-surface" 
             x-data="{
                uploading: false,
                progress: 0,
                selectedFiles: [],
                handleFileSelection(event) {
                    const files = Array.from(event.target.files);
                    const maxFileSize = {{ config('filesystems.chat.max_file_size') }};
                    const allowedMimeTypes = @js(array_keys(config('filesystems.chat.allowed_mimes')));

                    files.forEach(file => {
                        if (file.size > maxFileSize) {
                            window.dispatchEvent(new CustomEvent('notify', {
                                detail: {
                                    message: `${file.name} (${(file.size / 1024 / 1024).toFixed(1)}MB) exceeds ${(maxFileSize / 1024 / 1024).toFixed(0)}MB limit`,
                                    type: 'error'
                                }
                            }));

                            return;
                        }

                        if (!allowedMimeTypes.includes(file.type)) {
                            window.dispatchEvent(new CustomEvent('notify', {
                                detail: {
                                    message: `${file.name} (${file.type}) is not an allowed file type`,
                                    type: 'error'
                                }
                            }));

                            return;
                        }

                        this.selectedFiles.push(file);
                        const previewUrl = file.type.startsWith('image/') ? URL.createObjectURL(file) : null;

                        $wire.attachments.push({
                            name: file.name,
                            size: file.size,
                            type: file.type,
                            previewUrl: previewUrl
                        });
                    });

                    event.target.value = '';
                },
                removeAttachment(index) {
                    $wire.attachments = $wire.attachments.filter((_, attachmentIndex) => attachmentIndex !== index);
                    this.selectedFiles = this.selectedFiles.filter((_, fileIndex) => fileIndex !== index);
                },
                async sendMessageAndScroll() {
                    try {
                        const failedIndices = [];

                        if (this.selectedFiles.length) {
                            this.uploading = true;
                            this.progress = 0;
                            const presignedData = await $wire.getPresignedUrls();
                            const totalFiles = Object.keys(presignedData).length;
                            let uploadedCount = 0;
    
                            const uploadPromises = Object.entries(presignedData).map(async ([index, data]) => {
                                const file = this.selectedFiles[index];
                                try {
                                    const response = await fetch(data.url, {
                                        method: 'PUT',
                                        body: file,
                                        headers: {
                                            'Content-Type': file.type
                                        }
                                    });

                                    if (!response.ok) {
                                        throw new Error(`HTTP ${response.status}`);
                                    }

                                    uploadedCount++;
                                    this.progress = (uploadedCount / totalFiles) * 100;
                                    return { index, success: true };
                                } catch (error) {
                                    return { index, success: false, error: error.message, fileName: file.name };
                                }
                            });

                            const results = await Promise.all(uploadPromises);

                            results.forEach(result => {
                                if (!result.success) {
                                    failedIndices.push(result.index);

                                    window.dispatchEvent(new CustomEvent('notify', {
                                        detail: {
                                            message: `Failed to upload ${result.fileName}: ${result.error}`,
                                            type: 'error'
                                        }
                                    }));
                                }
                            });

                            if (failedIndices.length > 0) {
                                failedIndices.sort((a, b) => b - a);
                                failedIndices.forEach(i => {
                                    this.selectedFiles.splice(i, 1);
                                    this.$wire.attachments.splice(i, 1);
                                });
                            }
                        }

                        await $wire.stoppedTyping();
                        await $wire.sendMessage();

                        const container = document.getElementById('messages-{{ $conversationId }}');

                        if (container) {
                            container.scrollTop = container.scrollHeight;
                        }
                    } catch (error) {
                        console.error('Upload failed:', error);
                        window.dispatchEvent(new CustomEvent('notify', {
                            detail: {
                                message: 'Failed to send message. Please try again.',
                                type: 'error'
                            }
                        }));
                    } finally {
                        this.uploading = false;
                        this.progress = 0;
                    }
                }
             }"
        >
            <template x-if="$wire.attachments.length > 0">
                <div class="flex items-center gap-2 flex-wrap px-2 py-2">
                    <template x-for="(attachment, index) in $wire.attachments" :key="index">
                        <div class="relative group">
                            <template x-if="attachment.type.startsWith('image/')">
                                <img :src="attachment.previewUrl" 
                                     alt="attachment" 
                                     class="w-16 h-16 object-cover rounded-lg border border-line">
                            </template>
                            <template x-if="!attachment.type.startsWith('image/')">
                                <div class="w-16 h-16 flex items-center justify-center bg-surface-raised rounded-lg border border-line">
                                    <x-heroicon-o-document class="w-8 h-8 text-content-muted" />
                                </div>
                            </template>
                            <button type="button"
                                    @click="removeAttachment(index)"
                                    class="absolute -top-1.5 -right-1.5 p-0.5 bg-red-500 text-white rounded-full 
                                           opacity-0 group-hover:opacity-100 transition-opacity shadow-sm hover:bg-red-600">
                                <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </template>
                </div>
            </template>
            <div x-show="uploading" x-cloak class="px-2 py-2">
                <div class="flex items-center gap-x-2">
                    <div class="flex-1 h-2 bg-line rounded-full overflow-hidden">
                        <div class="h-full bg-primary rounded-full transition-all duration-300 ease-out" :style="`width: ${progress}%`"></div>
                    </div>
                    <span class="text-xs text-content-muted font-medium w-9" x-text="`${Math.round(progress)}%`"></span>
                </div>
            </div>
           <textarea @keydown.enter="!$event.shiftKey && ($event.preventDefault(), sendMessageAndScroll())"
                 @input.throttle.2000ms="$wire.startedTyping()"
                 @input.debounce.1000ms="$wire.stoppedTyping()"
                 class="form-textarea resize-none border-0 focus:ring-0 p-0 px-2"
                 name="message"
                 id="message-{{ $conversationId }}"
                 rows="2"
                 placeholder="Type a message..."
                 wire:model="message"></textarea>
           <div class="flex items-center justify-between pt-2">
               <div class="flex items-center gap-x-1">
                   <label class="p-1.5 text-content-muted hover:text-primary hover:bg-primary-lighter rounded-lg cursor-pointer transition-colors">
                       <x-heroicon-o-paper-clip class="w-5 h-5" />
                       <input type="file" @change="handleFileSelection" class="hidden" multiple />
                   </label>
                    <div class="relative">
                        <button @click="isPickerShown = !isPickerShown" type="button" class="p-1.5 text-content-muted hover:text-primary hover:bg-primary-lighter rounded-lg transition-colors">
                            <x-heroicon-o-face-smile class="w-5 h-5" />
                        </button>
                        <div @click.outside="isPickerShown = false" x-show="isPickerShown" x-cloak class="absolute bottom-full left-0 mb-2 z-50">
                            <emoji-picker></emoji-picker>
                        </div>
                    </div>
               </div>
                    <button @click="sendMessageAndScroll()" 
                            class="btn-icon btn-primary"
                            :disabled="uploading || (!$wire.message && !$wire.attachments.length)"
                    >
                   <x-heroicon-o-paper-airplane class="w-5 h-5" />
               </button>
           </div>
        </div>
    </div>
    @script
    <script>
        const currentUserId = {{ Auth::id() }};

        window.Echo.private('conversation-' + {{ $conversationId }})
            .listen('MessageSent', ({message}) => {
                if (message['sender_id'] === currentUserId) {
                    return;
                }

                $wire.$refresh().then(() => {
                    const container = document.getElementById('messages-{{ $conversationId }}');

                    if (container) {
                        container.scrollTop = container.scrollHeight;
                    }
                });
            })
            .listen('UserTyping', (payload) => {
                if (payload.user.id === currentUserId) {
                    return;
                }

                window.dispatchEvent(new CustomEvent('typing-indicator', {
                    detail: { typing: payload.typing, user: payload.user }
                }));
            });

        window.loadEmojiPicker().catch(err => console.error(err));
    </script>
    @endscript
</div>

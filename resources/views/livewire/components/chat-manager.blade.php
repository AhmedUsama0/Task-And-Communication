<div class="chats-container absolute bottom-0 left-0 w-full flex gap-x-3 p-4 z-10">
    @foreach ($openedConversations as $conversationId => $receiver)
        @livewire('conversation', ['conversationId' => $conversationId, 'receiver' => $receiver], key($conversationId))
    @endforeach
</div>

@script
<script>
    window.Echo.private('user-' + {{ Auth::id() }})
        .listen('MessageNotification', (payload) => {
            const conversationId = Number(payload.conversation_id);
            const senderId = Number(payload.sender_id);
            const senderName = payload.sender_name;

            if (!Number.isInteger(conversationId) || !Number.isInteger(senderId) || typeof senderName !== 'string' || !senderName.trim()) {
                return;
            }

            if ($wire.openedConversations[conversationId]) {
                window.dispatchEvent(new CustomEvent(`show-conversation-${conversationId}`));

                return;
            }

            $wire.openDirectConversationFromNotification(conversationId, senderId, senderName);
        });
</script>
@endscript

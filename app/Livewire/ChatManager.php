<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\ConversationType;
use App\Models\Conversation;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Vinkla\Hashids\Facades\Hashids;

class ChatManager extends Component
{
    /**
     * @var array<string, string>
     */
    public array $openedConversations = [];

    /**
     * Open an existing direct conversation or create a new one for a member.
     *
     * @param array<string, mixed> $member
     *
     * @return void
     */
    #[On('new-chat')]
    public function addConversation(array $member): void
    {
        $decodedMemberId = Hashids::decode((string) $member['member_id']);

        if (empty($decodedMemberId)) {
            Log::error(sprintf('Failed to decode the member_id in %s.', __CLASS__), [
                'member' => $member,
            ]);
            $this->dispatch('notify', message: __('An error occured. Please try again'), type: 'error');

            return;
        }

        $member['member_id'] = $decodedMemberId[0];

        $validator = Validator::make($member, [
            'member_id' => 'required|exists:users,id',
            'member_name' => 'required|string',
        ]);

        if ($validator->fails()) {
            Log::error(sprintf('Invalid conversation data received in %s', __CLASS__), [
                'errors' => $validator->errors()->toArray(),
                'data' => $member,
            ]);

            $this->dispatch('notify', message: __('An error occured. Please try again later.'), type: 'error');

            return;
        }

        $member_id = $member['member_id'];

        try {
            $conversation_id = Auth::user()->conversations()->where('type', ConversationType::Direct)->whereHas('users', function ($query) use ($member_id) {
                return $query->where('users.id', $member_id);
            })->first()?->id;

            if ($conversation_id && array_key_exists($conversation_id, $this->openedConversations)) {
                $this->dispatch("show-conversation-$conversation_id");

                return;
            }

            if (!$conversation_id) {
                $conversation_id = DB::transaction(function () use ($member_id) {
                    $conversation = Conversation::create(['type' => ConversationType::Direct]);
                    $conversation->users()->attach([$member_id, Auth::id()]);
                    return $conversation->id;
                });
            }

            $this->openedConversations[$conversation_id] = $member['member_name'];

        } catch (Exception $e) {
            Log::error(sprintf('The conversation is not created in %s: %s', __CLASS__, $e->getMessage()));
            $this->dispatch('notify', message: __('An error occured. Please try again later.'), type: 'error');
        }
    }

    /**
     * Open a notification conversation if both users are direct-conversation participants.
     *
     * @param int    $conversationId
     * @param int    $senderId
     * @param string $senderName
     *
     * @return void
     */
    public function openDirectConversationFromNotification(int $conversationId, int $senderId, string $senderName): void
    {
        if ($senderId === Auth::id() || trim((string)$senderName) === '' || array_key_exists($conversationId, $this->openedConversations)) {
            return;
        }

        $isParticipant = Conversation::query()
            ->whereKey($conversationId)
            ->where('type', ConversationType::Direct)
            ->whereHas('users', fn ($query) => $query->where('users.id', Auth::id()))
            ->whereHas('users', fn ($query) => $query->where('users.id', $senderId))
            ->exists();

        if (!$isParticipant) {
            return;
        }

        $this->openedConversations[$conversationId] = $senderName;
    }

    /**
     * Render the chat manager component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('livewire.components.chat-manager');
    }
}

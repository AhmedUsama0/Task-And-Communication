<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Events\MessageNotification;
use App\Events\MessageSent;
use App\Events\UserTyping;
use App\Models\Attachment;
use App\Models\Conversation as ConversationModel;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Illuminate\View\View;
use Livewire\Component;

class Conversation extends Component
{
    /**
     * @var string
     */
    public string $message = '';

    /**
     * @var array<array{name: string, size: int, type: string, lastModified: int}>
     */
    public array $attachments = [];

    /**
     * @var array<int, array{path: string, url: string}>
     */
    public array $presignedUrls = [];

    /**
     * @var int
     */
    public int $messagesCount = 50;

    /**
     * @var int
     */
    #[Locked]
    public int $conversationId;

    /**
     * @var string
     */
    #[Locked]
    public string $receiver;

    /**
     * Authorize access to the current conversation and return it.
     *
     * @return ConversationModel
     */
    private function authorizeConversationAccess(): ConversationModel
    {
        $conversation = ConversationModel::findOrFail($this->conversationId);

        $this->authorize('view', $conversation);

        return $conversation;
    }

    /**
     * Retrieve the latest messages for the current conversation.
     *
     * @return array<int, array<string, mixed>>
     */
    #[Computed]
    public function messages(): array
    {
        $this->authorizeConversationAccess();

        return Message::select('id', 'content', 'sender_id', 'created_at')
            ->where('conversation_id', $this->conversationId)
            ->with(['user:id,first_name,image', 'attachments:id,message_id,path,original_name,mime_type,size,type'])
            ->latest()
            ->limit($this->messagesCount)
            ->get()
            ->reverse()
            ->values()
            ->toArray();
    }

    /**
     * Increase the number of messages loaded for the conversation.
     *
     * @return void
     */
    public function loadMoreMessages(): void
    {
        $this->messagesCount += 50;
    }

    /**
     * Send a message and any attached files to the current conversation.
     *
     * @return void
     */
    public function sendMessage(): void
    {
        $conversation = $this->authorizeConversationAccess()->load('users:id,first_name');

        $allowedMimeTypes = array_keys(config('filesystems.chat.allowed_mimes'));

        $this->validate([
            'message' => 'required_without:attachments',
            'attachments' => 'required_without:message|array|max:10',
            'attachments.*.name' => 'required|string',
            'attachments.*.size' => 'required|integer|max:' . config('filesystems.chat.max_file_size'),
            'attachments.*.type' => ['required', 'string', Rule::in($allowedMimeTypes)],
        ]);

        DB::transaction(function () use ($conversation) {
            $message = Message::create([
                'content' => trim($this->message),
                'sender_id' => Auth::id(),
                'conversation_id' => $this->conversationId,
            ]);

            $this->handleAttachments($message->id);

            $this->reset(['message', 'attachments', 'presignedUrls']);

            MessageSent::dispatch($this->conversationId, $message);

            $recipient = $conversation->users->first(fn ($user) => $user->id !== Auth::id());

            if (!$recipient) {
                return;
            }

            MessageNotification::dispatch(
                $this->conversationId,
                $recipient->id,
                Auth::id(),
                Auth::user()->getFullName()
            );
        });
    }

    /**
     * Notify the channel that the current user started typing.
     *
     * @return void
     */
    public function startedTyping(): void
    {
        $this->authorizeConversationAccess();

        UserTyping::dispatch($this->conversationId, Auth::id(), true);
    }

    /**
     * Notify the channel that the current user stopped typing.
     *
     * @return void
     */
    public function stoppedTyping(): void
    {
        $this->authorizeConversationAccess();

        UserTyping::dispatch($this->conversationId, Auth::id(), false);
    }

    /**
     * Generate temporary upload URLs for the current attachments.
     *
     * @return array<int, array{path: string, url: string}>
     */
    public function getPresignedUrls(): array
    {
        $this->authorizeConversationAccess();
        $this->presignedUrls = [];

        foreach ($this->attachments as $index => $attachment) {
            $fileName = sprintf(
                '%s_%s_%s_%s',
                Auth::id(),
                $this->conversationId,
                time(),
                $attachment['name'],
            );

            $path = 'chat-attachments/' . $fileName;

            $this->presignedUrls[$index] = [
                'path' => $path,
                'url' => str_replace('host.docker.internal', 'localhost', Storage::disk('s3')->temporaryUploadUrl($path, now()->addMinutes(10))['url']),
            ];
        }

        return $this->presignedUrls;
    }

    /**
     * Create attachment records for files uploaded with the message.
     *
     * @param int $messageId
     *
     * @return void
     */
    private function handleAttachments(int $messageId): void
    {
        foreach ($this->attachments as $index => $attachment) {
            if (!isset($this->presignedUrls[$index])) {
                continue;
            }

            $mimeType = $attachment['type'];

            Attachment::create([
                'message_id' => $messageId,
                'path' => $this->presignedUrls[$index]['path'],
                'original_name' => $attachment['name'],
                'mime_type' => $mimeType,
                'size' => $attachment['size'],
                'type' => str_starts_with($mimeType, 'image/') ? 'image' : 'document',
            ]);
        }
    }

    /**
     * Render the conversation component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('livewire.components.conversation');
    }
}

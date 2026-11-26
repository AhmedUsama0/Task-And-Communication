<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ConversationType;
use App\Livewire\ChatManager;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IncomingDirectMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_opens_a_direct_conversation_for_an_incoming_message(): void
    {
        $recipient = User::factory()->create();
        $sender = User::factory()->create();
        $conversation = Conversation::create(['type' => ConversationType::Direct]);
        $conversation->users()->attach([$recipient->id, $sender->id]);

        Livewire::actingAs($recipient)
            ->test(ChatManager::class)
            ->call('openDirectConversationFromNotification', $conversation->id, $sender->id, $sender->first_name)
            ->assertSet('openedConversations', [$conversation->id => $sender->first_name]);
    }

    public function test_it_does_not_open_a_conversation_the_recipient_does_not_belong_to(): void
    {
        $recipient = User::factory()->create();
        $sender = User::factory()->create();
        $otherUser = User::factory()->create();
        $conversation = Conversation::create(['type' => ConversationType::Direct]);
        $conversation->users()->attach([$sender->id, $otherUser->id]);

        Livewire::actingAs($recipient)
            ->test(ChatManager::class)
            ->call('openDirectConversationFromNotification', $conversation->id, $sender->id, $sender->first_name)
            ->assertSet('openedConversations', []);
    }

    public function test_it_leaves_an_already_open_conversation_unchanged(): void
    {
        $recipient = User::factory()->create();
        $sender = User::factory()->create();
        $conversation = Conversation::create(['type' => ConversationType::Direct]);
        $conversation->users()->attach([$recipient->id, $sender->id]);

        Livewire::actingAs($recipient)
            ->test(ChatManager::class)
            ->set('openedConversations', [$conversation->id => 'Existing name'])
            ->call('openDirectConversationFromNotification', $conversation->id, $sender->id, $sender->first_name)
            ->assertSet('openedConversations', [$conversation->id => 'Existing name']);
    }
}

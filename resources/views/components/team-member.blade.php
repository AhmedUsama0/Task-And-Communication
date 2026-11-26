@props(['member', 'canEdit' => false, 'projectOwnerId' => null])

<div wire:key="{{$member->id}}"
     x-data="{isOpen: false}"
     @click.outside="isOpen = false"
     class="relative flex-shrink-0"
>
    <div @click="isOpen = !isOpen"
        class="flex items-center bg-surface rounded-full py-2 px-1 border border-line cursor-pointer hover:bg-line transition-colors relative">
        <img class="absolute top-0 left-0 h-full w-10 rounded-full object-cover" src="{{$member->image}}" alt="member" />
        <span class="pl-10 pr-2 text-sm">{{$member->first_name}}</span>
        @if($projectOwnerId === $member->id)
            <div class="absolute -top-1 -right-1 bg-surface rounded-full p-0.5 shadow-sm border border-line">
                <x-heroicon-s-star class="w-3.5 h-3.5 text-yellow-500" title="Owner" />
            </div>
        @endif
    </div>

    @if ($member->id !== Auth::id())
        <ul x-cloak
            x-show="isOpen"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute top-full left-0 mt-2 w-48 bg-surface rounded-lg shadow-lg border border-line overflow-hidden z-[60]">
            <li>
                <button
                    wire:click="$dispatch('new-chat', @js(['member' => ['member_id' => Hashids::encode($member->id), 'member_name' => $member->getFullName()]]));
                    isOpen = false"
                    class="w-full text-left px-4 py-2.5 text-sm text-content hover:bg-primary-lighter hover:text-primary transition-colors flex items-center gap-x-2">
                    <x-heroicon-o-chat-bubble-oval-left class="w-4 h-4" />
                    <span>{{__('Send Message')}}</span>
                </button>
            </li>
            @if($canEdit)
                <li>
                    <button
                        wire:click="removeTeamMember({{ $member->id }})"
                        @click="isOpen = false"
                        class="w-full text-left px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors flex items-center gap-x-2 border-t border-line">
                        <x-heroicon-o-trash class="w-4 h-4" />
                        <span>{{__('Remove from project')}}</span>
                    </button>
                </li>
            @endif
        </ul>
    @endif
</div>

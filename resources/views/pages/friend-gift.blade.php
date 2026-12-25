<?php

use App\Actions\FriendGifts\OpenFriendGift;
use App\Models\FriendGift;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public string $token = '';

    public bool $justOpened = false;

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->gift;
    }

    #[Computed]
    public function gift(): FriendGift
    {
        return FriendGift::query()->with('user')->where('token', $this->token)->firstOrFail();
    }

    public function open(OpenFriendGift $openFriendGift): void
    {
        $openFriendGift->handle($this->token);
        unset($this->gift);
        $this->justOpened = true;
    }

    public function render()
    {
        return $this->view()->title(__('A gift for you'))->layout('layouts::auth');
    }
}; ?>

<div class="flex flex-col gap-6 text-center">
    @php($gift = $this->gift)
    <div>
        <flux:heading size="xl" level="1" class="break-words">{{ __(':name, this is for you', ['name' => $gift->friend_name]) }}</flux:heading>
        <flux:text class="mt-1 break-words">{{ __('A gift from :name', ['name' => $gift->user->name]) }}</flux:text>
    </div>

    @if ($gift->opened_at)
        <div role="status" @class(['relative rounded-2xl border border-accent/30 bg-accent/5 p-6 text-start', 'gift-reveal' => $justOpened])>
            @if ($justOpened)
                <x-confetti />
            @endif
            <p class="text-lg font-medium break-words whitespace-pre-line text-zinc-900 dark:text-white">{{ $gift->note }}</p>
        </div>
    @elseif ($gift->hasArrived())
        <button type="button" wire:click="open" wire:loading.attr="disabled" class="gift-wrapped relative flex min-h-44 cursor-pointer items-end overflow-hidden rounded-2xl bg-accent p-5 pe-24 text-start font-medium text-accent-foreground transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" data-test="open-friend-gift">
            <x-bow />
            {{ __('Tap to open it.') }}
        </button>
    @else
        <div class="gift-wrapped relative flex min-h-44 flex-col justify-end overflow-hidden rounded-2xl bg-accent p-5 pe-24 text-start text-accent-foreground">
            <x-bow />
            <p class="text-2xl font-semibold">{{ $gift->daysLeft() === 1 ? __('Opens tomorrow') : __(':days days left', ['days' => $gift->daysLeft()]) }}</p>
            <p>{{ __('Come back on :date with this same link.', ['date' => $gift->opens_on->format('j M Y')]) }}</p>
        </div>
    @endif
    <flux:error name="gift" />

    @guest
        <flux:link :href="route('home')" class="text-sm">{{ __('Give your own future self a gift') }}</flux:link>
    @endguest
</div>

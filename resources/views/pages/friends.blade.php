<?php

use App\Actions\FriendGifts\CreateFriendGift;
use App\Models\FriendGift;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public string $friend_name = '';

    public string $note = '';

    public string $opens_on = '';

    public function mount(): void
    {
        $this->opens_on = today()->addDay()->toDateString();
    }

    public function give(CreateFriendGift $createFriendGift): void
    {
        $createFriendGift->handle(auth()->user(), $this->only(['friend_name', 'note', 'opens_on']));

        $this->reset('friend_name', 'note');
        $this->mount();
        Flux::toast(variant: 'success', text: __('Sealed. Now send the link to your friend.'));
    }

    public function delete(int $id): void
    {
        auth()->user()->friendGifts()->findOrFail($id)->delete();
    }

    /**
     * @return Collection<int, FriendGift>
     */
    #[Computed]
    public function gifts(): Collection
    {
        return auth()->user()->friendGifts()->latest('id')->get();
    }

    public function render()
    {
        return $this->view()->title(__('For a friend'));
    }
}; ?>

<div class="mx-auto flex w-full max-w-xl flex-col gap-10">
    <section class="flex flex-col gap-5">
        <div>
            <flux:heading size="xl" level="1">{{ __('A gift for a friend') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Your friend opens it by link on the day you pick. No account needed. They see it is from :name.', ['name' => auth()->user()->name]) }}</flux:text>
        </div>

        <form wire:submit="give" class="flex flex-col gap-4">
            <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
                <flux:input wire:model="friend_name" :label="__('Friend\'s name')" maxlength="60" autocomplete="off" required />
                <flux:input type="date" wire:model="opens_on" :label="__('Opens on')" min="{{ today()->toDateString() }}" required />
            </div>
            <flux:textarea wire:model="note" :label="__('Your note')" :placeholder="__('I made dua for your exam today.')" rows="3" maxlength="{{ FriendGift::NOTE_MAX }}" required />
            <flux:button type="submit" variant="primary">{{ __('Seal and make a link') }}</flux:button>
        </form>
    </section>

    @if ($this->gifts->isNotEmpty())
        <section class="flex flex-col gap-3" data-test="friend-gifts">
            <flux:heading size="lg" level="2">{{ __('Gifts you made') }}</flux:heading>
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($this->gifts as $gift)
                    <li wire:key="friend-{{ $gift->id }}" class="flex flex-col gap-3 py-4">
                        <div>
                            <p class="font-medium break-words text-zinc-900 dark:text-white">{{ __('For :name', ['name' => $gift->friend_name]) }}</p>
                            <p class="text-sm break-words text-zinc-700 dark:text-zinc-300">{{ $gift->note }}</p>
                            <flux:text size="sm" class="mt-1">
                                {{ $gift->opened_at ? __('Opened on :date', ['date' => $gift->opened_at->format('j M')]) : __('Not opened yet. Opens on :date.', ['date' => $gift->opens_on->format('j M Y')]) }}
                            </flux:text>
                        </div>
                        <div class="flex items-start gap-2">
                            <flux:input size="sm" readonly copyable value="{{ $gift->url() }}" aria-label="{{ __('Link for :name', ['name' => $gift->friend_name]) }}" />
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $gift->id }})" wire:confirm="{{ __('Remove this gift? Its link stops working.') }}" aria-label="{{ __('Remove') }}: {{ $gift->friend_name }}" />
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>

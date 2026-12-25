<?php

use App\Actions\FriendGifts\SaveFriendGift;
use App\Models\FriendGift;
use App\Support\DateRange;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public string $friend_name = '';

    public string $note = '';

    public string $opens_on = '';

    public function mount(): void
    {
        $this->opens_on = today()->addDay()->toDateString();
    }

    public function give(SaveFriendGift $saveFriendGift): void
    {
        $saveFriendGift->handle(auth()->user(), $this->only(['friend_name', 'note', 'opens_on']));

        $this->reset('friend_name', 'note');
        $this->resetValidation();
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

    #[On('friend-gift-changed')]
    public function refreshGifts(): void {}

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

        @if (in_array(request()->getHost(), ['localhost', '127.0.0.1'], true))
            <flux:callout icon="information-circle" :text="__('The app runs only on this computer for now, so the link opens only here. It works for friends once the app is online.')" />
        @endif

        <form wire:submit="give" class="flex flex-col gap-5 rounded-2xl border border-zinc-200 bg-zinc-50 p-5 dark:border-zinc-700 dark:bg-zinc-900/40">
            <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
                <flux:input wire:model="friend_name" :label="__('Friend\'s name')" maxlength="60" autocomplete="off" />
                <flux:input type="date" wire:model="opens_on" :label="__('Opens on')" min="{{ today()->toDateString() }}" max="{{ DateRange::LAST }}" />
            </div>
            <flux:textarea wire:model="note" :label="__('Your note')" :placeholder="__('I made dua for your exam today.')" rows="3" maxlength="{{ FriendGift::NOTE_MAX }}" />
            <flux:button type="submit" variant="primary" icon="gift">{{ __('Seal and make a link') }}</flux:button>
        </form>
    </section>

    @if ($this->gifts->isNotEmpty())
        <section class="flex flex-col gap-3" data-test="friend-gifts">
            <flux:heading size="lg" level="2">{{ __('Gifts you made') }}</flux:heading>
            <ul class="flex flex-col gap-4">
                @foreach ($this->gifts as $gift)
                    <li wire:key="friend-{{ $gift->id }}" class="flex flex-col gap-3 rounded-2xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <div>
                            <p class="font-medium break-words text-zinc-900 dark:text-white">{{ __('For :name', ['name' => $gift->friend_name]) }}</p>
                            <p class="text-sm break-words text-zinc-700 dark:text-zinc-300">{{ $gift->note }}</p>
                            <flux:text size="sm" class="mt-1">
                                {{ $gift->opened_at ? __('Opened on :date', ['date' => $gift->opened_at->format('j M')]) : __('Not opened yet. Opens on :date.', ['date' => $gift->opens_on->format('j M Y')]) }}
                            </flux:text>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:input size="sm" readonly copyable value="{{ $gift->url() }}" aria-label="{{ __('Link for :name', ['name' => $gift->friend_name]) }}" />
                            <flux:button size="sm" href="https://wa.me/?text={{ rawurlencode(__('I sealed a gift for you: :url', ['url' => $gift->url()])) }}" target="_blank" rel="noopener noreferrer">WhatsApp</flux:button>
                            @unless ($gift->opened_at)
                                <flux:button size="sm" variant="ghost" icon="pencil" x-on:click="$dispatch('edit-friend-gift', { id: {{ $gift->id }} })" aria-label="{{ __('Edit') }}: {{ $gift->friend_name }}" />
                            @endunless
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $gift->id }})" wire:confirm="{{ __('Remove this gift? Its link stops working.') }}" aria-label="{{ __('Remove') }}: {{ $gift->friend_name }}" />
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <livewire:pages::friend-gift-editor />
</div>

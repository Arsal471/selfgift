<?php

use App\Actions\FriendGifts\SaveFriendGift;
use App\Models\FriendGift;
use App\Support\DateRange;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Corrects a friend's gift that is not opened yet. The link stays the same.
 */
new class extends Component {
    #[Locked]
    public ?int $giftId = null;

    public string $friend_name = '';

    public string $note = '';

    public string $opens_on = '';

    #[On('edit-friend-gift')]
    public function edit(int $id): void
    {
        $gift = auth()->user()->friendGifts()->findOrFail($id);

        $this->resetValidation();
        $this->giftId = $gift->id;
        $this->friend_name = $gift->friend_name;
        $this->note = $gift->note;
        $this->opens_on = $gift->opens_on->toDateString();

        Flux::modal('edit-friend-gift')->show();
    }

    public function save(SaveFriendGift $saveFriendGift): void
    {
        $saveFriendGift->handle(auth()->user(), $this->only(['friend_name', 'note', 'opens_on']), (int) $this->giftId);

        Flux::modal('edit-friend-gift')->close();
        Flux::toast(variant: 'success', text: __('Changed. The link is still the same.'));
        $this->dispatch('friend-gift-changed');
    }
}; ?>

<div>
    <flux:modal name="edit-friend-gift" class="w-full max-w-lg">
        <form wire:submit="save" class="flex flex-col gap-5" data-test="edit-friend-gift-form">
            <flux:heading size="lg">{{ __('Edit gift') }}</flux:heading>
            <flux:error name="gift" />
            <flux:input wire:model="friend_name" :label="__('Friend\'s name')" maxlength="60" autocomplete="off" />
            <flux:input type="date" wire:model="opens_on" :label="__('Opens on')" max="{{ DateRange::LAST }}" />
            <flux:textarea wire:model="note" :label="__('Your note')" rows="3" maxlength="{{ FriendGift::NOTE_MAX }}" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Save changes') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>

<?php

use App\Actions\Gifts\UpdateGift;
use App\Livewire\GiftForm;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/**
 * Corrects or removes one gift. Pages put it at the end and send "edit-gift" or "ask-delete-gift".
 */
new class extends GiftForm {
    #[Locked]
    public ?int $giftId = null;

    #[Locked]
    public ?string $fixedDay = null;

    #[On('edit-gift')]
    public function edit(int $id): void
    {
        $gift = auth()->user()->gifts()->with('category')->findOrFail($id);

        $this->resetValidation();
        $this->giftId = $gift->id;
        $this->fixedDay = $gift->hasArrived() ? $gift->for_date->format('j M Y') : null;
        $this->fillFrom($gift);

        Flux::modal('edit-gift')->show();
    }

    public function save(UpdateGift $updateGift): void
    {
        $updateGift->handle(auth()->user(), (int) $this->giftId, $this->giftInput());

        $this->done('edit-gift', __('Changed.'));
    }

    #[On('ask-delete-gift')]
    public function askDelete(int $id): void
    {
        $this->giftId = auth()->user()->gifts()->findOrFail($id)->id;

        Flux::modal('delete-gift')->show();
    }

    public function delete(): void
    {
        auth()->user()->gifts()->whereKey($this->giftId)->delete();

        $this->done('delete-gift', __('Removed.'));
    }

    private function done(string $modal, string $message): void
    {
        Flux::modal($modal)->close();
        Flux::toast(variant: 'success', text: $message);
        $this->reset();
        $this->dispatch('gift-changed');
    }
}; ?>

<div>
    <flux:modal name="edit-gift" class="w-full max-w-lg">
        <form wire:submit="save" class="flex flex-col gap-5" data-test="edit-gift-form">
            <flux:heading size="lg">{{ __('Edit gift') }}</flux:heading>
            <div wire:key="fields-{{ $giftId }}" class="flex flex-col gap-5">
                <x-gift-fields prefix="edit" :special-days="$this->specialDays" :fixed-day="$fixedDay" open />
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Save changes') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-gift" class="w-full max-w-sm">
        <div class="flex flex-col gap-5">
            <div>
                <flux:heading size="lg">{{ __('Remove this gift?') }}</flux:heading>
                <flux:text class="mt-2">{{ __('It leaves your goals and reports too. This cannot be undone.') }}</flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="delete" data-test="confirm-delete-gift">{{ __('Remove') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>

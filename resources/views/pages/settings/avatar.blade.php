<?php

use App\Actions\Avatars\ChangeAvatar;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    public function useCartoon(ChangeAvatar $change): void
    {
        $change->removePhoto(Auth::user());
        $this->changed();
    }

    public function updatedPhoto(ChangeAvatar $change): void
    {
        $photo = $this->photo;
        $this->photo = null;

        if (! $photo instanceof TemporaryUploadedFile) {
            return;
        }

        try {
            $change->photo(Auth::user(), $photo);
        } finally {
            $photo->delete();
        }

        $this->changed();
    }

    private function changed(): void
    {
        $this->resetValidation();
        $this->dispatch('avatar-changed', url: Auth::user()->avatarUrl());
        Flux::toast(variant: 'success', text: __('Your picture is changed.'));
    }
}; ?>

@php($user = auth()->user())

<div class="my-6" x-data="photoPicker(@js(['failed' => __('This photo could not be read. Try another one.')]))">
    <div class="flex items-center gap-4">
        <x-user-avatar class="size-20" data-test="current-avatar" />

        <div class="flex flex-wrap gap-2">
            <flux:button size="sm" variant="primary" icon="face-smile" :href="route('avatar.edit')" wire:navigate>{{ __('Edit my avatar') }}</flux:button>
            <input type="file" accept="image/*" class="hidden" x-ref="file" x-on:change="pick($el)" data-test="avatar-photo">
            <flux:button size="sm" icon="camera" x-on:click="$refs.file.click()" x-bind:disabled="busy">
                {{ $user->avatar_photo ? __('Change photo') : __('Use a photo') }}
            </flux:button>
            @if ($user->avatar_photo)
                <flux:button size="sm" variant="ghost" wire:click="useCartoon" data-test="use-cartoon">{{ __('Remove photo') }}</flux:button>
            @endif
        </div>
    </div>

    <flux:error name="photo" class="mt-3" />
</div>

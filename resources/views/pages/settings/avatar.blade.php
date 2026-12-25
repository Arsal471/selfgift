<?php

use App\Actions\Avatars\ChangeAvatar;
use App\Support\Avatars;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    public function pick(string $name, ChangeAvatar $change): void
    {
        $change->pick(Auth::user(), $name);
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

<div class="my-6 space-y-4" x-data="photoPicker(@js(['failed' => __('This photo could not be read. Try another one.')]))">
    <div class="flex items-center gap-4">
        <x-user-avatar class="size-20" data-test="current-avatar" />

        <div class="space-y-2">
            <flux:heading>{{ __('Your picture') }}</flux:heading>
            <input type="file" accept="image/*" class="hidden" x-ref="file" x-on:change="pick($el)" data-test="avatar-photo">
            <flux:button size="sm" icon="camera" x-on:click="$refs.file.click()" x-bind:disabled="busy">
                <span x-text="busy ? @js(__('One moment')) : @js($user->avatar_photo ? __('Change photo') : __('Use my own photo'))">{{ $user->avatar_photo ? __('Change photo') : __('Use my own photo') }}</span>
            </flux:button>
        </div>
    </div>

    <flux:error name="photo" />

    <div>
        <flux:text class="mb-2">{{ $user->avatar_photo ? __('Or pick one of these. It takes the place of your photo.') : __('Or pick one of these.') }}</flux:text>
        <div class="grid max-w-sm grid-cols-6 gap-2">
            @foreach (Avatars::NAMES as $name)
                @php($chosen = ! $user->avatar_photo && $user->avatarName() === $name)
                <button type="button" wire:key="{{ $name }}" wire:click="pick('{{ $name }}')" aria-label="{{ __(ucfirst($name)) }}" aria-pressed="{{ $chosen ? 'true' : 'false' }}" data-test="avatar-{{ $name }}"
                    @class(['aspect-square cursor-pointer rounded-full p-0.5 ring-2 transition focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent', 'ring-accent' => $chosen, 'ring-transparent hover:ring-zinc-300 dark:hover:ring-zinc-500' => ! $chosen])>
                    <img src="{{ Avatars::url($name) }}" alt="" class="size-full rounded-full">
                </button>
            @endforeach
        </div>
    </div>
</div>

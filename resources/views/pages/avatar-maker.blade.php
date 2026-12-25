<?php

use App\Actions\Avatars\ChangeAvatar;
use App\Support\Cartoon;
use App\Support\CartoonArt;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('My avatar')] class extends Component {
    /** @var array<string, string> */
    public array $parts = [];

    public string $tab = 'face';

    public function mount(): void
    {
        $this->parts = Auth::user()->cartoon()->parts;
    }

    public function choose(string $part, string $option): void
    {
        $this->parts = $this->cartoon->with($part, $option)->parts;
        unset($this->cartoon);
    }

    public function surprise(): void
    {
        $this->parts = Cartoon::random()->parts;
        unset($this->cartoon);
    }

    public function save(ChangeAvatar $change): void
    {
        $change->cartoon(Auth::user(), $this->cartoon);

        $this->dispatch('avatar-changed', url: Auth::user()->avatarUrl());
        Flux::toast(variant: 'success', text: __('Your avatar is saved.'));
    }

    #[Computed]
    public function cartoon(): Cartoon
    {
        return Cartoon::from($this->parts);
    }

    /**
     * @return array<string, array{label: string, parts: array<string, string>}>
     */
    #[Computed]
    public function tabs(): array
    {
        $hat = $this->cartoon->parts['hat'];

        return [
            'face' => ['label' => __('Face'), 'parts' => ['skin' => __('Skin'), 'eyes' => __('Eyes'), 'eye_color' => __('Eye colour'), 'brows' => __('Eyebrows'), 'mouth' => __('Mouth')]],
            'hair' => ['label' => __('Hair'), 'parts' => ['hair' => __('Hairstyle'), 'hair_color' => __('Hair colour'), 'beard' => __('Beard')]],
            'clothes' => ['label' => __('Clothes'), 'parts' => ['top' => __('Top'), 'top_color' => __('Top colour'), 'bottom' => __('Bottom'), 'bottom_color' => __('Bottom colour'), 'shoes' => __('Shoes'), 'shoes_color' => __('Shoe colour'), 'build' => __('Build')]],
            'extras' => ['label' => __('Extras'), 'parts' => ['hat' => __('Headwear'), ...($hat === 'none' ? [] : ['hat_color' => __('Headwear colour')]), 'glasses' => __('Glasses')]],
        ];
    }
}; ?>

@php($shown = $this->tabs[$tab] ?? $this->tabs['face'])

<div class="mx-auto w-full max-w-4xl">
    <flux:heading size="xl" level="1">{{ __('My avatar') }}</flux:heading>
    <flux:text class="mt-1">{{ __('Make a cartoon that looks like you. It greets you on Today.') }}</flux:text>

    <div class="mt-5 grid gap-6 lg:grid-cols-[18rem_1fr]">
        <div class="sticky top-0 z-10 -mx-1 self-start bg-white px-1 pb-2 lg:top-6 dark:bg-zinc-800">
            <div class="flex items-center justify-center gap-4 rounded-2xl bg-accent/10 p-3 lg:flex-col lg:p-4">
                <img src="{{ CartoonArt::dataUri((new CartoonArt($this->cartoon))->body('wave')) }}" alt="{{ __('Your avatar') }}" width="240" height="440" class="h-40 w-auto lg:h-96" data-test="preview">
                <div class="flex flex-col gap-2 lg:w-full">
                    <flux:button variant="primary" wire:click="save" data-test="save-avatar">{{ __('Save') }}</flux:button>
                    <flux:button icon="sparkles" wire:click="surprise" data-test="surprise">{{ __('Surprise me') }}</flux:button>
                </div>
            </div>
        </div>

        <div class="min-w-0">
            <div class="flex gap-1 rounded-xl bg-zinc-100 p-1 dark:bg-zinc-900" role="group" aria-label="{{ __('What to change') }}">
                @foreach ($this->tabs as $key => $item)
                    <button type="button" wire:key="tab-{{ $key }}" wire:click="$set('tab', '{{ $key }}')" aria-pressed="{{ $item === $shown ? 'true' : 'false' }}" data-test="tab-{{ $key }}"
                        @class(['min-h-10 flex-1 cursor-pointer rounded-lg text-sm font-medium focus-visible:outline-2 focus-visible:outline-accent', 'bg-white text-accent-content shadow-sm dark:bg-zinc-700' => $item === $shown, 'text-zinc-600 dark:text-zinc-300' => $item !== $shown])>{{ $item['label'] }}</button>
                @endforeach
            </div>

            @foreach ($shown['parts'] as $part => $label)
                <section wire:key="part-{{ $part }}" class="mt-5" aria-labelledby="part-{{ $part }}">
                    <flux:heading level="2" id="part-{{ $part }}">{{ $label }}</flux:heading>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach (Cartoon::OPTIONS[$part] as $option)
                            @php($chosen = $this->cartoon->parts[$part] === $option)
                            @if (str_starts_with($option, '#'))
                                <button type="button" wire:key="{{ $part }}-{{ $option }}" wire:click="choose('{{ $part }}', '{{ $option }}')" aria-pressed="{{ $chosen ? 'true' : 'false' }}" aria-label="{{ $label }} {{ $loop->iteration }}" data-test="{{ $part }}-{{ $loop->iteration }}"
                                    @class(['size-10 cursor-pointer rounded-full border border-black/15 ring-2 ring-offset-2 transition focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent dark:border-white/20 dark:ring-offset-zinc-800', 'ring-accent' => $chosen, 'ring-transparent' => ! $chosen])
                                    style="background: {{ $option }}"></button>
                            @else
                                <button type="button" wire:key="{{ $part }}-{{ $option }}" wire:click="choose('{{ $part }}', '{{ $option }}')" aria-pressed="{{ $chosen ? 'true' : 'false' }}" aria-label="{{ $label }}: {{ __(ucfirst($option)) }}" data-test="{{ $part }}-{{ $option }}"
                                    @class(['flex size-20 cursor-pointer items-center justify-center overflow-hidden rounded-xl border-2 bg-zinc-50 p-1 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent dark:bg-zinc-700', 'border-accent' => $chosen, 'border-transparent hover:border-zinc-300 dark:hover:border-zinc-500' => ! $chosen])>
                                    <img src="{{ CartoonArt::dataUri((new CartoonArt($this->cartoon->with($part, $option)))->closeUp($part)) }}" alt="" class="max-h-full max-w-full">
                                </button>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</div>

<?php

use App\Actions\Gifts\CreateGift;
use App\Actions\Gifts\OpenGift;
use App\Actions\Gifts\RepeatGift;
use App\Livewire\GiftForm;
use App\Models\Gift;
use App\Models\Goal;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

new class extends GiftForm {
    /** The day "Done on" was last set to by default. */
    #[Locked]
    public string $day = '';

    #[Locked]
    public ?int $justOpened = null;

    public function mount(): void
    {
        $this->day = $this->given_on = today()->toDateString();
    }

    /**
     * If the page stayed open past midnight, move an untouched "Done on" to the new day.
     */
    public function hydrate(): void
    {
        if ($this->day !== today()->toDateString() && $this->given_on === $this->day) {
            $this->mount();
        }
    }

    public function give(CreateGift $createGift): void
    {
        $gift = $createGift->handle(auth()->user(), $this->giftInput());

        $this->reset('note', 'when', 'for_date', 'type', 'value', 'category');
        $this->resetValidation();
        $this->mount();
        $this->sealedToast($gift);
    }

    public function again(int $giftId, RepeatGift $repeatGift): void
    {
        $this->sealedToast($repeatGift->handle(auth()->user(), $giftId));
    }

    public function open(int $giftId, OpenGift $openGift): void
    {
        $this->justOpened = $openGift->handle(auth()->user(), $giftId)->id;
    }

    #[On('gift-changed')]
    public function refreshGifts(): void
    {
        $this->justOpened = null;
    }

    /**
     * @return Collection<int, Gift>
     */
    #[Computed]
    public function arrivals(): Collection
    {
        return auth()->user()->gifts()->forThisMorning()->with(['specialDay', 'category'])->get();
    }

    /**
     * Sealed gifts, one group for each day they open on.
     *
     * @return SupportCollection<string, Collection<int, Gift>>
     */
    #[Computed]
    public function sealed(): SupportCollection
    {
        return auth()->user()->gifts()->sealed()->with('specialDay')->get()
            ->groupBy(fn (Gift $gift) => $gift->for_date->toDateString().'-'.$gift->special_day_id);
    }

    /**
     * @return SupportCollection<int, string>
     */
    #[Computed]
    public function daysToday(): SupportCollection
    {
        return auth()->user()->specialDays()->whereDate('date', today())->orderBy('id')->pluck('name');
    }

    /**
     * What was given today, to say so and to mark repeats.
     *
     * @return Collection<int, Gift>
     */
    #[Computed]
    public function givenToday(): Collection
    {
        return auth()->user()->gifts()->whereDate('given_on', today())->get();
    }

    /**
     * Three different deeds from opened gifts, for one-tap repeating. Sealed ones
     * stay out, because their note is the surprise. Today's have their own button.
     *
     * @return Collection<int, Gift>
     */
    #[Computed]
    public function recent(): Collection
    {
        $name = fn (Gift $gift) => mb_strtolower($gift->note);
        $shown = $this->arrivals->map($name);

        return auth()->user()->gifts()->whereNotNull('opened_at')->with('category')
            ->latest('given_on')->latest('id')->limit(60)->get()
            ->unique($name)
            ->reject(fn (Gift $gift) => $shown->contains($name($gift)))
            ->take(3);
    }

    /**
     * @return Collection<int, Goal>
     */
    #[Computed]
    public function goals(): Collection
    {
        return auth()->user()->goals()->running()->limit(3)->get();
    }

    public function wasGivenToday(Gift $gift): bool
    {
        return $this->givenToday->contains(fn (Gift $given) => $given->deed() === $gift->deed());
    }

    public function render()
    {
        return $this->view()->title(__('Today'));
    }

    private function sealedToast(Gift $gift): void
    {
        Flux::toast(variant: 'success', text: $gift->hasArrived()
            ? __('Your gift is ready to open.')
            : __('Sealed. It opens on :date.', ['date' => $gift->for_date->format('j M')]));
    }
}; ?>

<div class="mx-auto flex w-full max-w-xl flex-col gap-10" x-data="freshDay(@js(today()->toDateString()))" x-on:visibilitychange.document="check" x-on:focus.window="check">
    <p class="-mb-6 text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __(today()->format('l')) }}, {{ today()->format('j M') }}@if ($this->daysToday->isNotEmpty()) · <span class="text-accent-content" data-test="day-is-here">{{ __('Today is :name', ['name' => $this->daysToday->join(', ')]) }}</span>@endif</p>

    @if ($this->arrivals->isNotEmpty())
        <section aria-labelledby="arrivals-heading" class="flex flex-col gap-4" data-test="arrivals">
            <div class="flex items-end justify-between gap-3">
                <div class="pb-2">
                    <flux:heading size="xl" level="1" id="arrivals-heading">{{ __('A gift from your past self') }}</flux:heading>
                    @if ($this->arrivals->contains(fn ($gift) => ! $gift->isOpened()))
                        <flux:text class="mt-1">{{ __('Tap to open it.') }}</flux:text>
                    @endif
                </div>
                <x-my-cartoon class="-mb-4" :pose="$this->arrivals->every(fn ($gift) => $gift->isOpened()) ? 'cheer' : 'gift'" />
            </div>

            <div @class(['grid gap-4', 'sm:grid-cols-2' => $this->arrivals->count() > 1])>
                @foreach ($this->arrivals as $gift)
                    @if ($gift->isOpened())
                        <article
                            wire:key="opened-{{ $gift->id }}"
                            @if ($justOpened === $gift->id) role="status" @endif
                            @class([
                                'relative flex min-h-44 flex-col justify-between gap-4 rounded-2xl border border-accent/30 bg-accent/5 p-5 dark:bg-accent/15',
                                'gift-reveal' => $justOpened === $gift->id,
                            ])
                        >
                            @if ($justOpened === $gift->id)
                                <x-confetti />
                            @endif
                            <div class="flex items-start justify-between gap-2">
                                <x-type-icon :type="$gift->type" class="mt-0.5" />
                                <p class="min-w-0 flex-1 text-xl font-semibold break-words text-zinc-900 dark:text-white">{{ $gift->note }}</p>
                                <x-gift-menu :gift="$gift" :label="$gift->note" />
                            </div>
                            <div class="flex flex-col gap-3">
                                <flux:text size="sm">
                                    @if ($gift->detail())<span class="block">{{ $gift->detail() }}</span>@endif
                                    {{ __('From you, :date', ['date' => $gift->given_on->format('j M')]) }}@if ($gift->specialDay) · {{ __('For :name', ['name' => $gift->specialDay->name]) }}@endif
                                </flux:text>
                                <div class="flex flex-wrap gap-2">
                                    <flux:button size="sm" wire:click="again({{ $gift->id }})" aria-label="{{ __('Again') }}: {{ $gift->note }}" data-test="again-button">{{ __('Again') }}</flux:button>
                                    <x-share-card :gift="$gift" />
                                </div>
                                @if ($this->wasGivenToday($gift))
                                    <p class="flex items-center gap-1 text-sm text-zinc-600 dark:text-zinc-300"><flux:icon.check variant="micro" /> {{ __('Given again today') }}</p>
                                @endif
                            </div>
                        </article>
                    @else
                        <button
                            type="button"
                            wire:key="wrapped-{{ $gift->id }}"
                            wire:click="open({{ $gift->id }})"
                            wire:loading.attr="disabled"
                            wire:target="open({{ $gift->id }})"
                            class="gift-wrapped group flex min-h-44 cursor-pointer flex-col justify-end rounded-2xl bg-accent p-5 pe-24 text-start text-accent-foreground shadow-lg shadow-accent/20 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            data-test="open-gift"
                        >
                            <x-bow />
                            @if ($gift->specialDay)
                                <span class="text-sm">{{ __('For :name', ['name' => $gift->specialDay->name]) }}</span>
                            @endif
                            <span class="text-lg font-semibold">{{ __('Open the gift from :date', ['date' => $gift->given_on->format('j M')]) }}</span>
                        </button>
                    @endif
                @endforeach
            </div>
            <flux:error name="gift" />
        </section>
    @endif

    <section aria-labelledby="give-heading" class="flex flex-col gap-5">
        <div class="flex items-end justify-between gap-3">
            <div class="pb-2">
                <flux:heading size="xl" :level="$this->arrivals->isEmpty() ? 1 : 2" id="give-heading">{{ __('What good did you do today?') }}</flux:heading>
                @if ($this->givenToday->isNotEmpty())
                    <flux:text class="mt-1" data-test="given-today">{{ __('Gifts given today: :count', ['count' => $this->givenToday->count()]) }}</flux:text>
                @elseif ($this->arrivals->isEmpty() && $this->sealed->isEmpty() && $this->recent->isEmpty())
                    <flux:text class="mt-1">{{ __('Write one line and seal it. Tomorrow morning you open it here.') }}</flux:text>
                @endif
            </div>
            @if ($this->arrivals->isEmpty())
                <x-my-cartoon class="-mb-5" pose="wave" />
            @endif
        </div>

        <form wire:submit="give" class="flex flex-col gap-5 rounded-2xl border border-zinc-200 bg-zinc-50 p-5 dark:border-zinc-700 dark:bg-zinc-900/40">
            <x-gift-fields prefix="give" :special-days="$this->specialDays" />
            <flux:button type="submit" variant="primary" icon="gift" class="w-full" data-test="give-button">{{ __('Seal the gift') }}</flux:button>
        </form>

        @if ($this->recent->isNotEmpty())
            <div class="flex flex-col gap-2" data-test="recent">
                <flux:text>{{ __('Did it again? One tap gives it to tomorrow.') }}</flux:text>
                @foreach ($this->recent as $gift)
                    <div wire:key="recent-{{ $gift->id }}" class="flex min-h-10 items-center justify-between gap-3">
                        <x-type-icon :type="$gift->type" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-zinc-800 dark:text-zinc-200">{{ $gift->note }}</p>
                            @if ($gift->detail() || $this->wasGivenToday($gift))
                                <p class="truncate text-sm text-zinc-500 dark:text-zinc-400">{{ implode(' · ', array_filter([$gift->detail(), $this->wasGivenToday($gift) ? __('Given today') : null])) }}</p>
                            @endif
                        </div>
                        <flux:button size="sm" wire:click="again({{ $gift->id }})" aria-label="{{ __('Again') }}: {{ $gift->note }}" data-test="again-button">{{ __('Again') }}</flux:button>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if ($this->goals->isNotEmpty())
        <section aria-labelledby="goals-heading" class="flex flex-col gap-4" data-test="today-goals">
            <div class="flex items-baseline justify-between gap-3">
                <flux:heading size="lg" level="2" id="goals-heading">{{ __('Your goals') }}</flux:heading>
                <flux:link :href="route('goals')" class="text-sm" wire:navigate>{{ __('See all') }}</flux:link>
            </div>
            {{-- Say what the mark means once, at the first goal that has it. --}}
            @php($explained = false)
            @foreach ($this->goals as $goal)
                @php($pace = $goal->pace())
                <div wire:key="goal-{{ $goal->id }}" class="flex flex-col gap-2">
                    <p class="font-medium break-words text-zinc-900 dark:text-white">{{ $goal->name }}</p>
                    <x-goal-bar :goal="$goal" :pace="$pace" :legend="! $explained" />
                    @php($explained = $explained || $pace->hasMark())
                    <flux:text size="sm">{{ $goal->message($pace) }}</flux:text>
                </div>
            @endforeach
        </section>
    @endif

    <section aria-labelledby="sealed-heading" class="flex flex-col gap-3" data-test="sealed">
        <flux:heading size="lg" level="2" id="sealed-heading">{{ __('Sealed gifts') }}</flux:heading>

        @forelse ($this->sealed as $key => $gifts)
            @php($first = $gifts->first())
            <div wire:key="sealed-{{ $key }}" x-data="{ open: false }" class="rounded-2xl border border-zinc-200 dark:border-zinc-700">
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="flex w-full cursor-pointer items-center gap-3 rounded-2xl p-4 text-start sm:gap-4 focus-visible:outline-2 focus-visible:outline-accent" data-test="sealed-group">
                    <span class="relative flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                        <flux:icon.gift variant="mini" />
                        @if ($gifts->count() > 1)
                            <span class="absolute -end-2 -top-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-zinc-900 px-1 text-xs font-semibold text-white dark:bg-white dark:text-zinc-900" aria-hidden="true">{{ $gifts->count() }}</span>
                        @endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-medium break-words text-zinc-900 dark:text-white">{{ $first->specialDay->name ?? __('The you of :date', ['date' => $first->for_date->format('j M')]) }}</span>
                        <span class="block text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('Gifts: :count', ['count' => $gifts->count()]) }}@if ($first->specialDay || $first->for_date->year !== today()->year) · {{ $first->for_date->format('j M Y') }}@endif
                        </span>
                    </span>
                    <span class="shrink-0 text-sm font-medium text-accent-content">{{ $first->daysLeft() === 1 ? __('Opens tomorrow') : __(':days days left', ['days' => $first->daysLeft()]) }}</span>
                    <flux:icon.chevron-down variant="micro" class="shrink-0 text-zinc-400" x-bind:class="open && 'rotate-180'" />
                </button>
                <ul x-show="open" x-cloak class="mx-4 divide-y divide-zinc-200 border-t border-zinc-200 pb-2 dark:divide-zinc-700 dark:border-zinc-700">
                    @foreach ($gifts as $gift)
                        <li wire:key="sealed-gift-{{ $gift->id }}" class="flex items-center justify-between gap-3 py-2">
                            <span class="text-sm text-zinc-700 dark:text-zinc-300">{{ __('Given on :date', ['date' => $gift->given_on->format('j M')]) }}, {{ __('sealed at :time', ['time' => $gift->created_at->format('g:i A')]) }}</span>
                            <x-gift-menu :gift="$gift" :label="__('Given on :date', ['date' => $gift->given_on->format('j M')])" />
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <x-empty-state icon="gift" :text="__('Nothing sealed yet. Your next gift will wait here.')" />
        @endforelse
    </section>

    <div class="flex flex-col items-start gap-3 text-sm">
        <flux:link :href="route('friends')" wire:navigate>{{ __('Seal a gift for a friend too') }}</flux:link>
        <flux:link :href="route('reminder.edit')" wire:navigate>{{ __('Set a daily reminder') }}</flux:link>
    </div>

    <livewire:pages::gift-editor />
</div>

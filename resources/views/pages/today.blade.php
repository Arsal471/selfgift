<?php

use App\Actions\Gifts\CreateGift;
use App\Actions\Gifts\OpenGift;
use App\Actions\Gifts\RepeatGift;
use App\Enums\RewardType;
use App\Models\Gift;
use App\Models\SpecialDay;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    public string $note = '';

    public string $given_on = '';

    public string $for_date = '';

    public string $special_day_id = '';

    public string $type = 'action';

    public string $value = '';

    public string $category = '';

    /** The day the date fields were last defaulted for. */
    #[Locked]
    public string $day = '';

    #[Locked]
    public ?int $justOpened = null;

    public function mount(): void
    {
        $this->resetDates();
    }

    /**
     * If the page stayed open past midnight, move untouched default dates to the new day.
     */
    public function hydrate(): void
    {
        $untouched = $this->given_on === $this->day
            && $this->for_date === Date::parse($this->day)->addDay()->toDateString();

        if ($this->day !== today()->toDateString() && $untouched) {
            $this->resetDates();
        }
    }

    public function give(CreateGift $createGift): void
    {
        $gift = $createGift->handle(auth()->user(), $this->only([
            'note', 'given_on', 'for_date', 'special_day_id', 'type', 'value', 'category',
        ]));

        $this->reset('note', 'special_day_id', 'type', 'value', 'category');
        $this->resetDates();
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

    /**
     * @return Collection<int, Gift>
     */
    #[Computed]
    public function arrivals(): Collection
    {
        return auth()->user()->gifts()->forThisMorning()->with(['specialDay', 'category'])->get();
    }

    /**
     * @return Collection<int, Gift>
     */
    #[Computed]
    public function sealed(): Collection
    {
        return auth()->user()->gifts()->sealed()->with('specialDay')->get();
    }

    /**
     * @return Collection<int, SpecialDay>
     */
    #[Computed]
    public function specialDays(): Collection
    {
        return auth()->user()->specialDays()->upcoming()->withCount('gifts')->get();
    }

    /**
     * The last three different deeds, for one-tap repeating.
     *
     * @return Collection<int, Gift>
     */
    #[Computed]
    public function recent(): Collection
    {
        return auth()->user()->gifts()->latest('id')->with('category')->limit(30)->get()
            ->unique(fn (Gift $gift) => [$gift->note, $gift->type, $gift->value, $gift->category_id])->take(3);
    }

    public function render()
    {
        return $this->view()->title(__('Today'));
    }

    private function resetDates(): void
    {
        $this->day = today()->toDateString();
        $this->given_on = $this->day;
        $this->for_date = today()->addDay()->toDateString();
    }

    private function sealedToast(Gift $gift): void
    {
        Flux::toast(variant: 'success', text: $gift->hasArrived()
            ? __('Your gift is ready to open.')
            : __('Sealed. It opens on :date.', ['date' => $gift->for_date->format('j M')]));
    }
}; ?>

<div class="mx-auto flex w-full max-w-xl flex-col gap-10">
    @if ($this->arrivals->isNotEmpty())
        <section aria-labelledby="arrivals-heading" class="flex flex-col gap-4" data-test="arrivals">
            <div>
                <flux:heading size="xl" level="1" id="arrivals-heading">
                    {{ __('A gift from your past self') }}
                </flux:heading>
                @if ($this->arrivals->contains(fn ($gift) => ! $gift->isOpened()))
                    <flux:text class="mt-1">{{ __('Tap to open it.') }}</flux:text>
                @endif
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($this->arrivals as $gift)
                    @if ($gift->isOpened())
                        <div
                            wire:key="opened-{{ $gift->id }}"
                            role="status"
                            @class([
                                'flex min-h-36 flex-col justify-between gap-4 rounded-xl border border-accent/30 bg-accent/5 p-5',
                                'gift-reveal' => $justOpened === $gift->id,
                            ])
                        >
                            <p class="text-lg font-medium break-words text-zinc-900 dark:text-white">{{ $gift->note }}</p>
                            <flux:text size="sm">@if ($gift->detail())<span class="block">{{ $gift->detail() }}</span>@endif{{ __('From you, :date', ['date' => $gift->given_on->format('j M')]) }}@if ($gift->specialDay) · {{ __('For :name', ['name' => $gift->specialDay->name]) }}@endif</flux:text>
                            <x-share-card :gift="$gift" class="self-start" />
                        </div>
                    @else
                        <button
                            type="button"
                            wire:key="wrapped-{{ $gift->id }}"
                            wire:click="open({{ $gift->id }})"
                            wire:loading.attr="disabled"
                            wire:target="open({{ $gift->id }})"
                            class="gift-wrapped relative flex min-h-36 cursor-pointer items-end overflow-hidden rounded-xl bg-accent p-5 pe-20 text-start text-accent-foreground transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            data-test="open-gift"
                        >
                            <span class="font-medium">
                                @if ($gift->specialDay)
                                    <span class="block text-sm">{{ __('For :name', ['name' => $gift->specialDay->name]) }}</span>
                                @endif
                                {{ __('Open the gift from :date', ['date' => $gift->given_on->format('j M')]) }}
                            </span>
                        </button>
                    @endif
                @endforeach
            </div>
            <flux:error name="gift" />
        </section>
    @endif

    <section aria-labelledby="give-heading" class="flex flex-col gap-5">
        <flux:heading size="xl" :level="$this->arrivals->isEmpty() ? 1 : 2" id="give-heading">
            {{ __('What good did you do today?') }}
        </flux:heading>

        <form wire:submit="give" class="flex flex-col gap-4">
            <flux:input
                wire:model="note"
                :label="__('One line')"
                :placeholder="__('Walked for 30 minutes')"
                :maxlength="Gift::NOTE_MAX"
                autocomplete="off"
                required
            />

            @if ($this->specialDays->isNotEmpty())
                <flux:select wire:model="special_day_id" :label="__('For which day')">
                    <flux:select.option value="">{{ __('A date I pick') }}</flux:select.option>
                    @foreach ($this->specialDays as $day)
                        <flux:select.option :value="$day->id" wire:key="pick-{{ $day->id }}">{{ $day->name }} ({{ $day->date->format('j M') }})</flux:select.option>
                    @endforeach
                </flux:select>
            @endif

            <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
                <flux:input type="date" wire:model="given_on" :label="__('Done on')" max="{{ today()->toDateString() }}" required />
                <div x-show="! $wire.special_day_id">
                    <flux:input type="date" wire:model="for_date" :label="__('Opens on')" min="{{ today()->toDateString() }}" required />
                </div>
            </div>

            <div x-data="{ open: false }" class="flex flex-col gap-4">
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="gift-details" class="flex cursor-pointer items-center gap-1 self-start text-sm text-zinc-600 underline-offset-4 hover:underline dark:text-zinc-300">
                    {{ __('Type and category') }}
                    <flux:icon.chevron-down variant="micro" x-bind:class="open && 'rotate-180'" />
                </button>
                <div id="gift-details" x-show="open" x-cloak class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
                    <flux:select wire:model="type" :label="__('Type')">
                        @foreach (RewardType::cases() as $option)
                            <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <div x-show="['points', 'money'].includes($wire.type)">
                        <flux:field>
                            <flux:label>
                                <span x-text="$wire.type === 'money' ? @js(__('How many rupees')) : @js(__('How many points'))"></span>
                            </flux:label>
                            <flux:input type="number" wire:model="value" min="1" max="10000000" step="1" inputmode="numeric" />
                            <flux:error name="value" />
                        </flux:field>
                    </div>
                    <x-category-input :label="__('Category (optional)')" />
                </div>
            </div>

            <flux:button type="submit" variant="primary" class="w-full" data-test="give-button">
                {{ __('Seal the gift') }}
            </flux:button>
        </form>

        @if ($this->recent->isNotEmpty())
            <div class="flex flex-col gap-2" data-test="recent">
                <flux:text>{{ __('Did it again? One tap gives it to tomorrow.') }}</flux:text>
                @foreach ($this->recent as $gift)
                    <div wire:key="recent-{{ $gift->id }}" class="flex items-center justify-between gap-3">
                        <span class="min-w-0 truncate text-sm text-zinc-800 dark:text-zinc-200">{{ $gift->note }}@if ($gift->detail()) <span class="text-zinc-500 dark:text-zinc-400">({{ $gift->detail() }})</span>@endif</span>
                        <flux:button size="sm" wire:click="again({{ $gift->id }})" aria-label="{{ __('Again') }}: {{ $gift->note }}" data-test="again-button">
                            {{ __('Again') }}
                        </flux:button>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section aria-labelledby="sealed-heading" class="flex flex-col gap-3" data-test="sealed">
        <flux:heading size="lg" level="2" id="sealed-heading">{{ __('Sealed gifts') }}</flux:heading>

        @if ($this->sealed->isEmpty())
            <flux:text>{{ __('Nothing sealed yet. Your next gift will wait here.') }}</flux:text>
        @else
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($this->sealed as $gift)
                    <li wire:key="sealed-{{ $gift->id }}" class="flex items-center justify-between gap-4 py-3">
                        <div>
                            <p class="font-medium text-zinc-900 dark:text-white">{{ $gift->specialDay ? __('For :name', ['name' => $gift->specialDay->name]) : __('For :date', ['date' => $gift->for_date->format('j M Y')]) }}</p>
                            <flux:text size="sm">@if ($gift->specialDay){{ $gift->for_date->format('j M Y') }} · @endif{{ __('Given on :date', ['date' => $gift->given_on->format('j M')]) }}</flux:text>
                        </div>
                        <span class="shrink-0 text-sm font-medium text-accent-content">
                            {{ $gift->daysLeft() === 1 ? __('Opens tomorrow') : __(':days days left', ['days' => $gift->daysLeft()]) }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>

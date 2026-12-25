<?php

use App\Actions\SpecialDays\SaveSpecialDay;
use App\Models\SpecialDay;
use App\Support\DateRange;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    public string $name = '';

    public string $date = '';

    #[Locked]
    public ?int $editing = null;

    /** A day that has come keeps its date. */
    #[Locked]
    public bool $fixed = false;

    public function save(SaveSpecialDay $saveSpecialDay): void
    {
        $saveSpecialDay->handle(auth()->user(), $this->only(['name', 'date']), $this->editing);

        Flux::modal('day')->close();
        Flux::toast(variant: 'success', text: __('Special day saved.'));
    }

    public function add(): void
    {
        $this->reset();
        $this->resetValidation();
        Flux::modal('day')->show();
    }

    public function edit(int $id): void
    {
        $day = auth()->user()->specialDays()->findOrFail($id);

        $this->resetValidation();
        $this->editing = $day->id;
        $this->name = $day->name;
        $this->date = $day->date->toDateString();
        $this->fixed = ! $day->isUpcoming();

        Flux::modal('day')->show();
    }

    public function delete(int $id): void
    {
        auth()->user()->specialDays()->findOrFail($id)->delete();
    }

    /**
     * @return Collection<int, SpecialDay>
     */
    #[Computed]
    public function upcoming(): Collection
    {
        return auth()->user()->specialDays()->upcoming()->withCount('gifts')->get();
    }

    /**
     * @return Collection<int, SpecialDay>
     */
    #[Computed]
    public function past(): Collection
    {
        return auth()->user()->specialDays()->whereDate('date', '<=', today())->latest('date')->withCount('gifts')->get();
    }

    public function render()
    {
        return $this->view()->title(__('Special days'));
    }
}; ?>

<div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Special days') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Collect gifts for an exam, a birthday or your FYP defense, and open them all that day.') }}</flux:text>
        </div>
        @if ($this->upcoming->isNotEmpty())
            <flux:button variant="primary" icon="plus" class="shrink-0" wire:click="add" data-test="add-day">{{ __('New day') }}</flux:button>
        @endif
    </div>

    <section class="flex flex-col gap-4" data-test="upcoming-days">
        @forelse ($this->upcoming as $day)
            <article wire:key="day-{{ $day->id }}" class="flex items-center gap-4 rounded-2xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex size-20 shrink-0 flex-col items-center justify-center rounded-xl bg-accent text-accent-foreground">
                    <span class="text-3xl leading-none font-semibold tabular-nums">{{ $day->daysLeft() }}</span>
                    <span class="mt-1 text-xs">{{ __('days left') }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-semibold break-words text-zinc-900 dark:text-white">{{ $day->name }}</h2>
                    <flux:text size="sm">{{ __($day->date->format('l')) }}, {{ $day->date->format('j M Y') }}</flux:text>
                    <p class="mt-1 flex items-center gap-1.5 text-sm text-zinc-700 dark:text-zinc-300">
                        <flux:icon.gift variant="micro" class="text-accent-content" />
                        {{ $day->gifts_count ? __('Gifts waiting: :count', ['count' => $day->gifts_count]) : __('No gifts yet') }}
                    </p>
                </div>
                <flux:dropdown align="end">
                    <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="{{ __('Options') }}: {{ $day->name }}" />
                    <flux:menu>
                        <flux:menu.item icon="pencil" wire:click="edit({{ $day->id }})">{{ __('Edit') }}</flux:menu.item>
                        <flux:menu.item icon="trash" variant="danger" wire:click="delete({{ $day->id }})" wire:confirm="{{ __('Remove this day? Its gifts stay, and still open on the same date.') }}">{{ __('Remove') }}</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>
            </article>
        @empty
            <x-empty-state icon="calendar-days" :text="__('No special day yet. Add the next one that matters to you.')">
                <flux:button variant="primary" icon="plus" wire:click="add" data-test="add-day">{{ __('New day') }}</flux:button>
            </x-empty-state>
        @endforelse
    </section>

    @if ($this->past->isNotEmpty())
        <section class="flex flex-col gap-2">
            <flux:heading size="lg" level="2">{{ __('Days that came') }}</flux:heading>
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($this->past as $day)
                    <li wire:key="past-{{ $day->id }}" class="flex items-center justify-between gap-4 py-2">
                        <div class="min-w-0">
                            <p class="break-words text-zinc-900 dark:text-white">{{ $day->name }}</p>
                            <flux:text size="sm">{{ $day->date->format('j M Y') }} · {{ __('Gifts: :count', ['count' => $day->gifts_count]) }}</flux:text>
                        </div>
                        <flux:dropdown align="end">
                            <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="{{ __('Options') }}: {{ $day->name }}" />
                            <flux:menu>
                                <flux:menu.item icon="pencil" wire:click="edit({{ $day->id }})">{{ __('Edit') }}</flux:menu.item>
                                <flux:menu.item icon="trash" variant="danger" wire:click="delete({{ $day->id }})" wire:confirm="{{ __('Remove this day? Its gifts stay.') }}">{{ __('Remove') }}</flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <flux:modal name="day" class="w-full max-w-md">
        <form wire:submit="save" class="flex flex-col gap-5">
            <flux:heading size="lg">{{ $editing ? __('Edit day') : __('New day') }}</flux:heading>
            <flux:input wire:model="name" :label="__('Name of the day')" :placeholder="__('FYP defense')" maxlength="60" autocomplete="off" />
            @if ($fixed)
                <flux:text>{{ __('This day has come, so its date stays.') }}</flux:text>
            @else
                <flux:input type="date" wire:model="date" :label="__('Date')" min="{{ today()->addDay()->toDateString() }}" max="{{ DateRange::LAST }}" />
            @endif
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $editing ? __('Save changes') : __('Add this day') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>

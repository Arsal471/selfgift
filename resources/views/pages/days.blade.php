<?php

use App\Actions\SpecialDays\SaveSpecialDay;
use App\Models\SpecialDay;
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

    public function save(SaveSpecialDay $saveSpecialDay): void
    {
        $saveSpecialDay->handle(auth()->user(), $this->only(['name', 'date']), $this->editing);

        $this->reset();
        Flux::toast(variant: 'success', text: __('Special day saved.'));
    }

    public function edit(int $id): void
    {
        $day = auth()->user()->specialDays()->findOrFail($id);

        $this->resetValidation();
        $this->editing = $day->id;
        $this->name = $day->name;
        $this->date = $day->date->toDateString();
    }

    public function cancel(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    public function delete(int $id): void
    {
        auth()->user()->specialDays()->findOrFail($id)->delete();

        if ($this->editing === $id) {
            $this->cancel();
        }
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

<div class="mx-auto flex w-full max-w-xl flex-col gap-10">
    <section class="flex flex-col gap-5">
        <div>
            <flux:heading size="xl" level="1">{{ __('Special days') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Collect gifts for an exam, a birthday or your FYP defense, and open them all that day.') }}</flux:text>
        </div>

        <form wire:submit="save" class="flex flex-col gap-4">
            <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
                <flux:input wire:model="name" :label="__('Name of the day')" :placeholder="__('FYP defense')" maxlength="60" autocomplete="off" required />
                <flux:input type="date" wire:model="date" :label="__('Date')" min="{{ $editing ? '' : today()->addDay()->toDateString() }}" required />
            </div>
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ $editing ? __('Save changes') : __('Add this day') }}</flux:button>
                @if ($editing)
                    <flux:button wire:click="cancel">{{ __('Cancel') }}</flux:button>
                @endif
            </div>
        </form>
    </section>

    <section class="flex flex-col gap-3" data-test="upcoming-days">
        <flux:heading size="lg" level="2">{{ __('Coming up') }}</flux:heading>
        @forelse ($this->upcoming as $day)
            <article wire:key="day-{{ $day->id }}" class="flex items-center gap-5 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="w-16 shrink-0 text-center">
                    <p class="text-3xl font-semibold text-accent-content">{{ $day->daysLeft() }}</p>
                    <flux:text size="sm">{{ __('days left') }}</flux:text>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="font-medium break-words text-zinc-900 dark:text-white">{{ $day->name }}</h3>
                    <flux:text size="sm">{{ $day->date->format('j M Y') }}</flux:text>
                    <flux:text size="sm">{{ $day->gifts_count ? __('Gifts waiting: :count', ['count' => $day->gifts_count]) : __('No gifts yet') }}</flux:text>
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
            <flux:text>{{ __('No special day yet. Add the next one that matters to you.') }}</flux:text>
        @endforelse
    </section>

    @if ($this->past->isNotEmpty())
        <section class="flex flex-col gap-3">
            <flux:heading size="lg" level="2">{{ __('Days that came') }}</flux:heading>
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($this->past as $day)
                    <li wire:key="past-{{ $day->id }}" class="flex justify-between gap-4 py-3">
                        <span class="min-w-0 break-words text-zinc-900 dark:text-white">{{ $day->name }}</span>
                        <flux:text size="sm" class="shrink-0">{{ $day->date->format('j M Y') }} · {{ __('Gifts: :count', ['count' => $day->gifts_count]) }}</flux:text>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>

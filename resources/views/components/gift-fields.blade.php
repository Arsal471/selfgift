{{-- The inputs behind App\Livewire\GiftForm. `prefix` keeps radio groups apart when two forms share a page. --}}
@props(['prefix', 'specialDays', 'fixedDay' => null, 'open' => false])

@use('App\Enums\RewardType')
@use('App\Models\Gift')
@use('App\Support\DateRange')

<flux:field>
    <flux:label>{{ __('One line') }}</flux:label>
    <flux:input wire:model="note" :placeholder="__('Walked for 30 minutes')" :maxlength="Gift::NOTE_MAX" autocomplete="off" />
    <flux:error name="note" />
</flux:field>

@if ($fixedDay)
    <flux:text>{{ __('This was for :date. That day has come, so it stays.', ['date' => $fixedDay]) }}</flux:text>
@else
    <fieldset class="flex flex-col gap-2">
        <legend class="mb-2 text-sm font-medium text-zinc-800 dark:text-white">{{ __('Who is it for?') }}</legend>
        <div class="flex flex-wrap gap-2">
            <x-chip :name="$prefix.'-when'" value="tomorrow" wire:model="when">{{ __('The you of tomorrow') }}</x-chip>
            @foreach ($specialDays as $day)
                <x-chip :name="$prefix.'-when'" value="day-{{ $day->id }}" wire:model="when" wire:key="{{ $prefix }}-day-{{ $day->id }}">
                    <span class="max-w-40 truncate">{{ $day->name }}</span>
                    <span class="ms-1.5 shrink-0 font-normal opacity-80">{{ $day->date->format('j M') }}</span>
                </x-chip>
            @endforeach
            <x-chip :name="$prefix.'-when'" value="date" wire:model="when">{{ __('Another date') }}</x-chip>
        </div>
        <div x-show="$wire.when === 'date'" x-cloak class="mt-1 max-w-56">
            <flux:input type="date" wire:model="for_date" min="{{ today()->toDateString() }}" max="{{ DateRange::LAST }}" aria-label="{{ __('Opens on') }}" />
        </div>
        <flux:error name="for_date" />
        <flux:error name="special_day_id" />
    </fieldset>
@endif

<div x-data="{ open: @js($open) }" class="flex flex-col gap-4">
    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="{{ $prefix }}-details" class="flex min-h-8 cursor-pointer items-center gap-1 self-start text-sm text-zinc-600 underline-offset-4 hover:underline dark:text-zinc-300">
        {{ __('Day, points, money, category') }}
        <flux:icon.chevron-down variant="micro" x-bind:class="open && 'rotate-180'" />
    </button>

    @if ($errors->hasAny(['given_on', 'type', 'value', 'category']))
        {{-- Never leave a problem inside a closed panel. --}}
        <span wire:key="{{ $prefix }}-open-{{ uniqid() }}" x-init="open = true" hidden></span>
    @endif

    <div id="{{ $prefix }}-details" x-show="open" x-cloak class="flex flex-col gap-4">
        <fieldset>
            <legend class="mb-2 text-sm font-medium text-zinc-800 dark:text-white">{{ __('Type') }}</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (RewardType::cases() as $option)
                    <x-chip :name="$prefix.'-type'" :value="$option->value" wire:model="type">{{ $option->label() }}</x-chip>
                @endforeach
            </div>
            <flux:error name="type" />
        </fieldset>

        <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
            <div x-show="['points', 'money'].includes($wire.type)" x-cloak>
                <flux:field>
                    <flux:label>
                        <span x-text="$wire.type === 'money' ? @js(__('How many rupees')) : @js(__('How many points'))"></span>
                    </flux:label>
                    <flux:input type="number" wire:model="value" min="1" max="10000000" step="1" inputmode="numeric" />
                    <flux:error name="value" />
                </flux:field>
            </div>
            <x-category-input :id="$prefix.'-categories'" :label="__('Category (optional)')" />
            <flux:input type="date" wire:model="given_on" :label="__('Done on')" min="{{ DateRange::FIRST }}" max="{{ today()->toDateString() }}" />
        </div>
    </div>
</div>

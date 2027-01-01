{{-- The four types of a gift, side by side. --}}
@props(['name'])

@use('App\Enums\RewardType')

<fieldset class="flex flex-col gap-2">
    <legend class="mb-2 text-sm font-medium text-zinc-800 dark:text-white">{{ __('What kind of gift?') }}</legend>
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
        @foreach (RewardType::cases() as $option)
            <label class="cursor-pointer">
                <input type="radio" name="{{ $name }}" value="{{ $option->value }}" wire:model="type" class="peer sr-only">
                <span class="flex h-full min-h-12 items-center gap-2 rounded-xl border border-zinc-300 bg-white p-2 text-sm font-medium text-zinc-800 transition hover:border-zinc-400 peer-checked:border-accent-content peer-checked:ring-1 peer-checked:ring-accent-content peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent sm:flex-col sm:gap-1 sm:text-center dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:border-zinc-500">
                    <x-type-icon :type="$option" />
                    {{ $option->label() }}
                </span>
            </label>
        @endforeach
    </div>
    @foreach (RewardType::cases() as $option)
        <flux:text size="sm" x-show="$wire.type === '{{ $option->value }}'" x-cloak>{{ $option->hint() }}</flux:text>
    @endforeach
    <flux:error name="type" />
</fieldset>

<div x-show="['points', 'money'].includes($wire.type)" x-cloak class="max-w-56">
    <flux:field>
        <flux:label>
            <span x-text="$wire.type === 'money' ? @js(__('How many rupees')) : @js(__('How many points'))"></span>
        </flux:label>
        <flux:input type="number" wire:model="value" min="1" max="10000000" step="1" inputmode="numeric" />
        <flux:error name="value" />
    </flux:field>
</div>

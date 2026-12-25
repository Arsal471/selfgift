@props(['name', 'value'])

<label class="cursor-pointer">
    <input type="radio" name="{{ $name }}" value="{{ $value }}" {{ $attributes->whereStartsWith('wire:model') }} class="peer sr-only">
    <span class="flex min-h-10 items-center rounded-full border border-zinc-300 px-4 text-sm font-medium text-zinc-700 transition hover:border-zinc-400 peer-checked:border-accent peer-checked:bg-accent peer-checked:text-accent-foreground peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent dark:border-zinc-600 dark:text-zinc-200 dark:hover:border-zinc-500">
        {{ $slot }}
    </span>
</label>

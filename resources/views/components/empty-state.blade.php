@props(['icon', 'text'])

<div class="flex flex-col items-center gap-4 rounded-2xl border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-600">
    <span class="flex size-12 items-center justify-center rounded-full bg-accent/10 text-accent-content">
        <flux:icon :icon="$icon" />
    </span>
    <p class="max-w-sm text-zinc-600 dark:text-zinc-300">{{ $text }}</p>
    {{ $slot }}
</div>

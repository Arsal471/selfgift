@props(['goal', 'pace', 'legend' => true])

<div
    class="relative h-3 rounded-full bg-zinc-200 dark:bg-zinc-700"
    role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pace->percent() }}" aria-label="{{ $goal->name }}"
>
    <div class="h-full rounded-full bg-accent-content transition-[width] duration-500" style="width: {{ $pace->percent() }}%"></div>
    @if ($pace->hasMark())
        <div class="absolute -inset-y-1 w-0.5 bg-zinc-900 dark:bg-white" style="left: {{ $pace->expectedPercent() }}%"></div>
    @endif
</div>
@if ($legend && $pace->hasMark())
    <p class="mt-1.5 flex items-center gap-1.5 text-xs text-zinc-600 dark:text-zinc-300">
        <span class="h-3 w-0.5 bg-zinc-900 dark:bg-white" aria-hidden="true"></span>
        {{ __('The line is where an even pace would be today') }}
    </p>
@endif

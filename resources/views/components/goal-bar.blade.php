@props(['goal', 'pace'])

<div
    class="relative h-3 rounded-full bg-zinc-200 dark:bg-zinc-700"
    role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pace->percent() }}" aria-label="{{ $goal->name }}"
>
    <div class="h-full rounded-full bg-accent-content transition-[width] duration-500" style="width: {{ $pace->percent() }}%"></div>
    @if ($pace->daysElapsed > 0 && $pace->daysRemaining > 0 && $pace->percent() < 100)
        <div class="absolute -inset-y-1 w-0.5 bg-zinc-900 dark:bg-white" style="left: {{ $pace->expectedPercent() }}%" title="{{ __('An even pace would be here today') }}"></div>
    @endif
</div>

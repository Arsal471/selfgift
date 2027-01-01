@props(['type'])

@use('App\Enums\RewardType')

<span {{ $attributes->class([
    'flex size-8 shrink-0 items-center justify-center rounded-lg',
    match ($type) {
        RewardType::Action => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
        RewardType::Points => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
        RewardType::Money => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
        RewardType::Treat => 'bg-violet-100 text-violet-800 dark:bg-violet-500/20 dark:text-violet-300',
    },
]) }} title="{{ $type->label() }}">
    <flux:icon :icon="$type->icon()" variant="mini" aria-hidden="true" />
</span>

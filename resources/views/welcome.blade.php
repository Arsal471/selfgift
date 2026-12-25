<x-layouts::auth :title="__('Welcome')">
    <div class="flex flex-col gap-8 text-center">
        <div>
            <flux:heading size="xl" level="1">{{ config('app.name') }}</flux:heading>
            <flux:text class="mt-2 text-base">{{ __('The good you do today is a gift your future self gets to open.') }}</flux:text>
        </div>

        <div class="gift-wrapped flex min-h-40 flex-col justify-end rounded-2xl bg-accent p-5 pe-24 text-start text-accent-foreground shadow-lg shadow-accent/20" aria-hidden="true">
            <x-bow />
            <span class="text-lg font-semibold">{{ __('For the you of tomorrow') }}</span>
        </div>

        <ol class="flex flex-col gap-3 text-start">
            @foreach ([__('Write one good thing you did today.'), __('Seal it for tomorrow, or for a day that matters.'), __('Open it when that day comes.')] as $step)
                <li class="flex items-center gap-3 text-zinc-700 dark:text-zinc-300">
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-accent/10 text-sm font-semibold text-accent-content">{{ $loop->iteration }}</span>
                    {{ $step }}
                </li>
            @endforeach
        </ol>

        <div class="flex flex-col gap-3">
            <flux:button variant="primary" :href="route('register')" wire:navigate>{{ __('Create account') }}</flux:button>
            <flux:button :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:button>
        </div>
    </div>
</x-layouts::auth>

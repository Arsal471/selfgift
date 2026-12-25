<x-layouts::auth :title="__('Welcome')">
    <div class="flex flex-col gap-8 text-center">
        <div>
            <flux:heading size="xl" level="1">{{ config('app.name') }}</flux:heading>
            <flux:text class="mt-2 text-base">{{ __('The good you do today is a gift your future self gets to open.') }}</flux:text>
        </div>

        {{-- The real first gift opens tomorrow, so let people feel the opening here. --}}
        <div x-data="{ opened: false }" aria-live="polite">
            <button type="button" x-show="! opened" x-on:click="opened = true" class="gift-wrapped flex min-h-40 w-full cursor-pointer flex-col justify-end rounded-2xl bg-accent p-5 pe-24 text-start text-accent-foreground shadow-lg shadow-accent/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" data-test="try-gift">
                <x-bow />
                <span class="text-lg font-semibold">{{ __('For the you of tomorrow') }}</span>
                <span class="text-sm">{{ __('Tap to open it.') }}</span>
            </button>
            <template x-if="opened">
                <div class="gift-reveal relative flex min-h-40 flex-col justify-between gap-4 rounded-2xl border border-accent/30 bg-accent/5 p-5 text-start dark:bg-accent/15">
                    <x-confetti />
                    <p class="text-xl font-semibold text-zinc-900 dark:text-white">{{ __('Walked for 30 minutes') }}</p>
                    <flux:text size="sm">{{ __('This is an example. Yours opens tomorrow morning.') }}</flux:text>
                </div>
            </template>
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

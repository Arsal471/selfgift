<x-layouts::auth :title="__('Welcome')">
    <div class="flex flex-col gap-6 text-center">
        <div>
            <flux:heading size="xl" level="1">{{ config('app.name') }}</flux:heading>
            <flux:text class="mt-2">{{ __('The good you do today is a gift your future self gets to open.') }}</flux:text>
        </div>

        @auth
            <flux:button variant="primary" :href="route('dashboard')" wire:navigate>{{ __('Open today') }}</flux:button>
        @else
            <flux:button variant="primary" :href="route('register')" wire:navigate>{{ __('Create account') }}</flux:button>
            <flux:button :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:button>
        @endauth
    </div>
</x-layouts::auth>

<x-layouts::auth :title="__('Check your email')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Check your email')" :description="__('We sent a link to :email. Open it to start using the app.', ['email' => auth()->user()->email])" />

        @if (session('status') === 'verification-link-sent')
            <x-auth-session-status class="text-center" :status="__('A new link is on its way.')" />
        @endif

        @if (app()->isLocal() && config('mail.default') === 'log')
            <flux:callout icon="information-circle" :text="__('Emails are not set up yet. The link is written to storage/logs/laravel.log on this computer.')" />
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <flux:button type="submit" variant="primary" class="w-full" data-test="resend-verification">{{ __('Send the link again') }}</flux:button>
        </form>

        <div class="flex flex-col items-center gap-3 text-sm">
            <flux:link :href="route('profile.edit')" wire:navigate>{{ __('Wrong address? Change it') }}</flux:link>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:button type="submit" variant="ghost" size="sm" data-test="logout-button">{{ __('Log out') }}</flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>

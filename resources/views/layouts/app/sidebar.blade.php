<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800" data-offline="{{ __('No internet. What you wrote is still here. Try again in a moment.') }}" data-broken="{{ __('That did not work. What you wrote is still here, so try again.') }}">
        <flux:sidebar sticky class="max-lg:hidden! border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group class="grid">
                    <flux:sidebar.item icon="gift" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Today') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="calendar-days" :href="route('days')" :current="request()->routeIs('days')" wire:navigate>
                        {{ __('Special days') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="flag" :href="route('goals')" :current="request()->routeIs('goals')" wire:navigate>
                        {{ __('Goals') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="chart-bar" :href="route('reports')" :current="request()->routeIs('reports')" wire:navigate>
                        {{ __('Reports') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="clock" :href="route('timeline')" :current="request()->routeIs('timeline')" wire:navigate>
                        {{ __('Timeline') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="user-plus" :href="route('friends')" :current="request()->routeIs('friends')" wire:navigate>
                        {{ __('For a friend') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <x-app-logo href="{{ route('dashboard') }}" wire:navigate />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    icon-trailing="chevron-down"
                    :aria-label="__('Account menu')"
                >
                    <x-slot:avatar><x-user-avatar class="size-8" /></x-slot:avatar>
                </flux:profile>

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <x-user-avatar class="size-10" />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('friends')" icon="user-plus" wire:navigate>
                            {{ __('For a friend') }}
                        </flux:menu.item>
                        <flux:menu.item :href="route('avatar.edit')" icon="face-smile" wire:navigate>
                            {{ __('My avatar') }}
                        </flux:menu.item>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        <nav class="fixed inset-x-0 bottom-0 z-20 border-t border-zinc-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden dark:border-zinc-700 dark:bg-zinc-900" aria-label="{{ __('Main menu') }}">
            <div class="mx-auto grid max-w-xl grid-cols-5">
                @foreach ([['dashboard', 'gift', __('Today')], ['days', 'calendar-days', __('Special days')], ['goals', 'flag', __('Goals')], ['reports', 'chart-bar', __('Reports')], ['timeline', 'clock', __('Timeline')]] as [$route, $icon, $label])
                    <a
                        href="{{ route($route) }}" wire:navigate
                        @if (request()->routeIs($route)) aria-current="page" @endif
                        @class([
                            'flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent',
                            'text-accent-content' => request()->routeIs($route),
                            'text-zinc-500 dark:text-zinc-400' => ! request()->routeIs($route),
                        ])
                    >
                        <flux:icon :icon="$icon" :variant="request()->routeIs($route) ? 'solid' : 'outline'" class="size-6" />
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </nav>

        @persist('toast')
            <flux:toast.group position="top end">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>

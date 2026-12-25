<?php

use Livewire\Component;

new class extends Component {
    public function render()
    {
        return $this->view()->title(__('My data'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-pages::settings.layout :heading="__('My data')" :subheading="__('Keep a copy of everything you wrote, outside the app.')">
        <div class="flex flex-col gap-6">
            <flux:callout icon="information-circle" :text="__('The notes of sealed gifts are in these files too. Do not read them if you want the surprise.')" />

            <div class="flex flex-col gap-2">
                <flux:button variant="primary" icon="arrow-down-tray" :href="route('data.export', 'csv')" data-test="export-csv">{{ __('Gifts for Excel') }}</flux:button>
                <flux:text size="sm">{{ __('A sheet with one row for each gift.') }}</flux:text>
            </div>

            <div class="flex flex-col gap-2">
                <flux:button icon="arrow-down-tray" :href="route('data.export', 'json')" data-test="export-json">{{ __('Everything in one file') }}</flux:button>
                <flux:text size="sm">{{ __('Gifts, special days, goals and gifts for friends. Keep it on a USB or in your email.') }}</flux:text>
            </div>
        </div>
    </x-pages::settings.layout>
</section>

<?php

use Livewire\Component;

new class extends Component {
    public function render()
    {
        return $this->view()->title(__('Daily reminder'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-pages::settings.layout :heading="__('Daily reminder')" :subheading="__('Your calendar reminds you once a day to write one line.')">
        <form method="GET" action="{{ route('reminder.download') }}" class="flex flex-col gap-6">
            <flux:input type="time" name="time" value="21:00" :label="__('What time?')" class="max-w-40" required />

            <div class="flex flex-col gap-2">
                <flux:button variant="primary" icon="calendar-days" type="submit" name="to" value="google" formtarget="_blank" data-test="google-reminder">{{ __('Add to Google Calendar') }}</flux:button>
                <flux:text size="sm">{{ __('Best for Android. Press Save there and your phone will remind you too, when it uses the same Google account.') }}</flux:text>
            </div>

            <div class="flex flex-col gap-2">
                <flux:button type="submit" icon="arrow-down-tray" data-test="download-reminder">{{ __('Download a calendar file') }}</flux:button>
                <flux:text size="sm">{{ __('For iPhone, Outlook and other calendars. Open the file to add it.') }}</flux:text>
            </div>

            <flux:text size="sm">{{ __('To stop it, delete the event from your calendar.') }}</flux:text>
        </form>
    </x-pages::settings.layout>
</section>

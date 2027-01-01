<?php

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use PasswordValidationRules, ProfileValidationRules;

    public string $name = '';
    public string $email = '';
    public string $timezone = '';

    /** Asked only when the email changes. */
    public string $current_password = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->timezone = Auth::user()->zone();
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $rules = [...$this->profileRules($user->id), 'timezone' => ['required', 'timezone:all']];

        // Whoever owns the email can reset the password, so changing it needs the password.
        if ($this->email !== $user->email) {
            $rules['current_password'] = $this->currentPasswordRules();
        }

        $validated = $this->validate($rules, ['current_password.required' => __('Write your password to change your email.')]);

        $user->fill(Arr::except($validated, 'current_password'));

        $newEmail = $user->isDirty('email');

        if ($newEmail) {
            $user->email_verified_at = null;
        }

        $user->save();
        $this->reset('current_password');

        if ($newEmail) {
            $user->sendEmailVerificationNotification();
            $this->redirectRoute('verification.notice', navigate: true);

            return;
        }

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your picture, name and email address')">
        <livewire:pages::settings.avatar />

        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                <div x-show="$wire.email.toLowerCase() !== @js(auth()->user()->email)" x-cloak class="mt-4">
                    <flux:input wire:model="current_password" :label="__('Your password')" :description="__('Needed to change your email. We then send a link to the new address.')" type="password" autocomplete="current-password" viewable />
                </div>
            </div>

            <flux:select wire:model="timezone" :label="__('Time zone')" :description="__('Your gifts open at midnight here.')">
                @foreach (timezone_identifiers_list() as $zone)
                    <flux:select.option :value="$zone">{{ str_replace('_', ' ', $zone) }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="update-profile-button">
                        {{ __('Save') }}
                    </flux:button>
                </div>

            </div>
        </form>

            <livewire:pages::settings.delete-user-form />
    </x-pages::settings.layout>
</section>

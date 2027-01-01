{{-- A new password with its rules, ticked off while it is being written. --}}
@props(['label', 'name' => 'password'])

@php
    $rules = \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString();
    preg_match('/minlength: (\d+)/', $rules, $length);
    $checks = array_filter([
        ['.{'.($length[1] ?? 8).',}', __('At least :count characters', ['count' => $length[1] ?? 8])],
        str_contains($rules, 'lower') ? ['\\p{Ll}', __('A small letter')] : null,
        str_contains($rules, 'upper') ? ['\\p{Lu}', __('A capital letter')] : null,
        str_contains($rules, 'digit') ? ['\\p{N}', __('A number')] : null,
        str_contains($rules, 'special') ? ['[\\p{Z}\\p{S}\\p{P}]', __('A symbol, such as ! or #')] : null,
    ]);
@endphp

<div x-data="{ written: '' }" x-on:input="written = $event.target.value" class="flex flex-col gap-2">
    <flux:input :name="$name" :label="$label" type="password" required autocomplete="new-password" :passwordrules="$rules" aria-describedby="{{ $name }}-rules" viewable {{ $attributes }} />
    <ul id="{{ $name }}-rules" class="flex flex-col gap-1 text-sm" data-test="password-rules">
        @foreach ($checks as [$pattern, $text])
            <li x-data="{ get met() { return new RegExp(@js($pattern), 'us').test(written) } }" class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300">
                <span class="flex size-4 items-center justify-center rounded-full border border-zinc-400" x-bind:class="met && 'border-emerald-700! bg-emerald-700 text-white'" aria-hidden="true"><flux:icon.check variant="micro" class="size-3" x-show="met" x-cloak /></span>
                {{ $text }}<span class="sr-only" x-text="met ? @js(__('done')) : ''"></span>
            </li>
        @endforeach
    </ul>
</div>

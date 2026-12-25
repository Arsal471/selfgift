@props(['gift'])

@php
    $card = [
        'title' => __('A gift from my past self'),
        'note' => $gift->note,
        'dates' => __('Given :given, opened :opened', ['given' => $gift->given_on->format('j M'), 'opened' => $gift->opened_at->format('j M Y')]),
        'brand' => config('app.name'),
    ];
@endphp

<flux:button size="sm" variant="ghost" icon="share" x-data="shareCard({{ Js::from($card) }})" x-on:click="share" {{ $attributes }}>
    {{ __('Share card') }}
</flux:button>

@props(['gift', 'label'])

<flux:dropdown align="end">
    <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="{{ __('Options') }}: {{ $label }}" data-test="gift-menu" />
    <flux:menu>
        <flux:menu.item icon="pencil" x-on:click="$dispatch('edit-gift', { id: {{ $gift->id }} })">{{ __('Edit') }}</flux:menu.item>
        <flux:menu.item icon="trash" variant="danger" x-on:click="$dispatch('ask-delete-gift', { id: {{ $gift->id }} })">{{ __('Remove') }}</flux:menu.item>
    </flux:menu>
</flux:dropdown>

@props(['label'])

<div>
    <flux:input wire:model="category" :label="$label" :placeholder="__('Study, health, savings')" maxlength="40" list="category-names" autocomplete="off" />
    <datalist id="category-names">
        @foreach (auth()->user()->categories()->orderBy('name')->pluck('name') as $name)
            <option value="{{ $name }}"></option>
        @endforeach
    </datalist>
</div>

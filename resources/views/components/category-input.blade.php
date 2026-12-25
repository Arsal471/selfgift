@props(['label', 'id' => 'category-names'])

<div>
    <flux:input wire:model="category" :label="$label" :placeholder="__('Study, health, savings')" maxlength="40" :list="$id" autocomplete="off" />
    <datalist id="{{ $id }}">
        @foreach (auth()->user()->categories()->inUse()->pluck('name') as $name)
            <option value="{{ $name }}"></option>
        @endforeach
    </datalist>
</div>

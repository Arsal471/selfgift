<?php

use App\Models\Gift;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return Paginator<int, Gift>
     */
    #[Computed]
    public function gifts(): Paginator
    {
        return auth()->user()->gifts()
            ->whereDate('for_date', '<=', today())
            ->when(trim($this->search) !== '', fn (Builder $query) => $query->matching(trim($this->search)))
            ->with(['specialDay', 'category'])
            ->orderByDesc('for_date')->orderByDesc('id')
            ->simplePaginate(40);
    }

    #[Computed]
    public function waiting(): int
    {
        return auth()->user()->gifts()->whereDate('for_date', '>', today())->count();
    }

    #[On('gift-changed')]
    public function refreshGifts(): void {}

    public function render()
    {
        return $this->view()->title(__('Timeline'));
    }
}; ?>

<div class="mx-auto flex w-full max-w-xl flex-col gap-8">
    <div>
        <flux:heading size="xl" level="1">{{ __('Timeline') }}</flux:heading>
        <flux:text class="mt-1">{{ __('What each day received from the days before it.') }}</flux:text>
    </div>

    @if ($search !== '' || $this->gifts->isNotEmpty())
        <flux:input type="search" icon="magnifying-glass" wire:model.live.debounce.300ms="search" :placeholder="__('Search your opened gifts')" aria-label="{{ __('Search your opened gifts') }}" maxlength="100" data-test="timeline-search" />
    @endif

    @if ($this->gifts->isEmpty() && trim($search) !== '')
        <x-empty-state icon="magnifying-glass" :text="__('Nothing found. Sealed gifts are not searched.')" />
    @elseif ($this->gifts->isEmpty())
        <x-empty-state icon="clock" :text="__('Your story starts when your first gift opens.')" />
    @endif

    <ol class="flex flex-col gap-8 border-s-2 border-zinc-200 ps-6 empty:hidden dark:border-zinc-700" data-test="timeline">
        @if ($this->waiting && $this->gifts->onFirstPage() && trim($search) === '')
            <li class="relative">
                <span class="absolute -start-[1.95rem] top-1.5 size-3 rounded-full border-2 border-accent-content bg-white dark:bg-zinc-800"></span>
                <p class="font-medium text-accent-content">{{ __('Still sealed, for the days ahead: :count', ['count' => $this->waiting]) }}</p>
            </li>
        @endif

        @foreach ($this->gifts->groupBy(fn ($gift) => $gift->for_date->toDateString()) as $date => $gifts)
            <li wire:key="day-{{ $date }}" class="relative">
                <span class="absolute -start-[1.95rem] top-1.5 size-3 rounded-full bg-accent-content"></span>
                <h2 class="font-medium text-zinc-900 dark:text-white">
                    {{ __('The you of :date', ['date' => $gifts->first()->for_date->format('j M Y')]) }}
                </h2>
                @foreach ($gifts->pluck('specialDay.name')->filter()->unique() as $name)
                    <p class="text-sm text-accent-content">{{ $name }}</p>
                @endforeach
                <ul class="mt-2 flex flex-col gap-3">
                    @foreach ($gifts as $gift)
                        <li wire:key="gift-{{ $gift->id }}">
                            @if ($gift->isOpened())
                                <div class="flex items-start justify-between gap-2 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                                    <x-type-icon :type="$gift->type" />
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium break-words text-zinc-900 dark:text-white">{{ $gift->note }}</p>
                                        <flux:text size="sm" class="mt-1">
                                            {{ __('From the you of :date', ['date' => $gift->given_on->format('j M')]) }}@if ($gift->detail()) · {{ $gift->detail() }}@endif
                                        </flux:text>
                                        <x-share-card :gift="$gift" class="-ms-3 mt-1" />
                                    </div>
                                    <x-gift-menu :gift="$gift" :label="$gift->note" />
                                </div>
                            @else
                                <flux:link :href="route('dashboard')" wire:navigate>{{ __('Still wrapped. Open it.') }}</flux:link>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </li>
        @endforeach
    </ol>

    {{ $this->gifts->links() }}

    <livewire:pages::gift-editor />
</div>

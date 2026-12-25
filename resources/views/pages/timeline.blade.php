<?php

use App\Models\Gift;
use Illuminate\Contracts\Pagination\Paginator;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    /**
     * @return Paginator<int, Gift>
     */
    #[Computed]
    public function gifts(): Paginator
    {
        return auth()->user()->gifts()
            ->whereDate('for_date', '<=', today())
            ->with(['specialDay', 'category'])
            ->orderByDesc('for_date')->orderByDesc('id')
            ->simplePaginate(40);
    }

    #[Computed]
    public function waiting(): int
    {
        return auth()->user()->gifts()->whereDate('for_date', '>', today())->count();
    }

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

    <ol class="flex flex-col gap-8 border-s-2 border-zinc-200 ps-6 dark:border-zinc-700" data-test="timeline">
        @if ($this->waiting && $this->gifts->onFirstPage())
            <li class="relative">
                <span class="absolute -start-[1.95rem] top-1.5 size-3 rounded-full border-2 border-accent-content bg-white dark:bg-zinc-800"></span>
                <p class="font-medium text-accent-content">{{ __('Still sealed, for the days ahead: :count', ['count' => $this->waiting]) }}</p>
            </li>
        @endif

        @forelse ($this->gifts->groupBy(fn ($gift) => $gift->for_date->toDateString()) as $date => $gifts)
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
                                <p class="break-words text-zinc-800 dark:text-zinc-200">{{ $gift->note }}</p>
                                <flux:text size="sm">
                                    {{ __('From the you of :date', ['date' => $gift->given_on->format('j M')]) }}@if ($gift->detail()) · {{ $gift->detail() }}@endif
                                </flux:text>
                            @else
                                <flux:link :href="route('dashboard')" wire:navigate>{{ __('Still wrapped. Open it.') }}</flux:link>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </li>
        @empty
            <li><flux:text>{{ __('Your story starts when your first gift opens.') }}</flux:text></li>
        @endforelse
    </ol>

    {{ $this->gifts->links() }}
</div>

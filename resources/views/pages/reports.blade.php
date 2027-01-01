<?php

use App\Enums\ReportPeriod;
use App\Enums\RewardType;
use App\Models\Goal;
use App\Support\GiftReport;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component {
    #[Url]
    public string $period = 'week';

    /** A type, or "goal-{id}". */
    #[Url]
    public string $show = '';

    /** How many screens of bars back in time. */
    #[Url(except: 0)]
    public int $back = 0;

    public function mount(): void
    {
        if ($this->show === '') {
            $current = $this->goals->first(fn (Goal $g) => $g->starts_on <= today() && $g->ends_on >= today());
            $this->show = $current ? "goal-{$current->id}" : RewardType::Action->value;
        }
    }

    public function updatedPeriod(): void
    {
        $this->back = 0;
    }

    public function updatedShow(): void
    {
        $this->back = 0;
    }

    public function older(): void
    {
        $this->back++;
    }

    public function newer(): void
    {
        $this->back = max(0, $this->back - 1);
    }

    /**
     * @return Collection<int, Goal>
     */
    #[Computed]
    public function goals(): Collection
    {
        return auth()->user()->goals()->orderBy('ends_on')->get();
    }

    #[Computed]
    public function report(): GiftReport
    {
        $goal = $this->goals->first(fn (Goal $g) => "goal-{$g->id}" === $this->show);
        $type = RewardType::tryFrom($this->show);

        return new GiftReport(
            auth()->user(),
            ReportPeriod::tryFrom($this->period) ?? ReportPeriod::Week,
            $goal->type ?? $type ?? RewardType::Action,
            $goal,
            max(0, min(200, $this->back)),
        );
    }

    /**
     * @return array{given: int, treats: int}
     */
    #[Computed]
    public function balance(): array
    {
        $gifts = fn () => auth()->user()->gifts()->whereDate('given_on', '>=', $this->report->from)->whereDate('given_on', '<=', $this->report->to);

        return [
            'given' => $gifts()->where('type', '!=', RewardType::Treat)->count(),
            'treats' => $gifts()->where('type', RewardType::Treat)->count(),
        ];
    }

    public function render()
    {
        return $this->view()->title(__('Reports'));
    }
}; ?>

@php
    $report = $this->report;
    $now = $report->current();
    $treats = $report->type === RewardType::Treat;
    $given = $treats ? __('Taken') : __('Given');
    $chart = ['bars' => $report->bars, 'givenLabel' => $given, 'targetLabel' => __('Target')];
@endphp

<div class="mx-auto flex w-full max-w-2xl flex-col gap-10">
    <div class="flex flex-col gap-5">
        <flux:heading size="xl" level="1">{{ __('Reports') }}</flux:heading>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <flux:select wire:model.live="period" :label="__('Period')">
                @foreach (ReportPeriod::cases() as $option)
                    <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="show" :label="__('What to show')">
                @foreach (RewardType::cases() as $option)
                    <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                @endforeach
                @foreach ($this->goals as $goal)
                    <flux:select.option value="goal-{{ $goal->id }}" wire:key="goal-{{ $goal->id }}">{{ __('Goal: :name', ['name' => $goal->name]) }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <section class="flex flex-col gap-4" data-test="report">
        <p class="text-lg text-zinc-900 dark:text-white">
            @php($amount = $report->type->format($back > 0 ? $report->total : $now['value']))
            @php($when = $back > 0 ? __('From :from to :to', ['from' => $report->from->format('j M Y'), 'to' => $report->to->format('j M Y')]) : $report->period->thisOne())
            {{ $treats ? __(':period you took :amount for yourself.', ['period' => $when, 'amount' => $amount]) : __(':period you gave your future self :amount.', ['period' => $when, 'amount' => $amount]) }}
            @if ($back === 0 && $now['target'] !== null)
                {{ __('An even pace is :amount.', ['amount' => $report->type->format($now['target'])]) }}
            @endif
        </p>

        <div class="flex items-center justify-between gap-2" role="group" aria-label="{{ __('Move in time') }}">
            <flux:button size="sm" icon="chevron-left" wire:click="older" :disabled="! $report->hasOlder(auth()->user())" data-test="older">{{ __('Older') }}</flux:button>
            <span class="text-center text-sm text-zinc-600 dark:text-zinc-300">{{ $report->from->format('j M Y') }} – {{ $report->to->format('j M Y') }}</span>
            <flux:button size="sm" icon:trailing="chevron-right" wire:click="newer" :disabled="$back === 0" data-test="newer">{{ __('Newer') }}</flux:button>
        </div>

        @if ($report->total > 0)
            @if ($report->goal)
                <div class="flex gap-5 text-sm text-zinc-600 dark:text-zinc-300" aria-hidden="true">
                    <span class="flex items-center gap-2"><span class="size-3 rounded-sm bg-accent-content"></span>{{ __('Given') }}</span>
                    <span class="flex items-center gap-2"><span class="w-5 border-t-2 border-dashed border-current"></span>{{ __('Target') }}</span>
                </div>
            @endif

            <div wire:ignore wire:key="chart-{{ md5(json_encode($chart)) }}" x-data="reportChart(@js($chart))" class="relative h-64">
                <canvas x-ref="canvas" role="img" aria-label="{{ __('Total for each period. The table below has the numbers.') }}"></canvas>
            </div>

            <details class="text-sm">
                <summary class="cursor-pointer text-zinc-600 dark:text-zinc-300">{{ __('See the numbers') }}</summary>
                <table class="mt-3 w-full text-start tabular-nums text-zinc-800 dark:text-zinc-200">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-700">
                            <th class="py-2 text-start font-medium">{{ __('Starting') }}</th>
                            <th class="py-2 text-end font-medium">{{ $given }}</th>
                            @if ($report->goal)<th class="py-2 text-end font-medium">{{ __('Target') }}</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report->bars as $bar)
                            <tr>
                                <td class="py-1.5">{{ $bar['label'] }}</td>
                                <td class="py-1.5 text-end">{{ $report->type->format($bar['value']) }}</td>
                                @if ($report->goal)<td class="py-1.5 text-end">{{ $bar['target'] === null ? '–' : $report->type->format($bar['target']) }}</td>@endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @else
            <x-empty-state icon="chart-bar" :text="__('Nothing here for this period yet.')" />
        @endif
    </section>

    @if ($report->total > 0)
        <section class="flex flex-col gap-4" data-test="categories">
            <flux:heading size="lg" level="2">{{ __('Where it went') }}</flux:heading>
            <ul class="flex flex-col gap-3">
                @foreach ($report->categories as $row)
                    <li>
                        <div class="flex justify-between gap-4 text-sm text-zinc-800 dark:text-zinc-200">
                            <span class="min-w-0 break-words">{{ $row['name'] ?? __('No category') }}</span>
                            <span class="shrink-0 tabular-nums">{{ $report->type->format($row['value']) }} ({{ $row['percent'] }}%)</span>
                        </div>
                        <div class="mt-1 h-2 rounded-full bg-zinc-200 dark:bg-zinc-700">
                            <div class="h-full rounded-full bg-accent-content" style="width: {{ $row['percent'] }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="flex flex-col gap-1" data-test="balance">
        <flux:heading size="lg" level="2">{{ __('Given and taken') }}</flux:heading>
        <flux:text>
            {{ __('From :date to :end you gave :given gifts and took :treats treats for yourself.', ['date' => $report->from->format('j M Y'), 'end' => $report->to->format('j M Y'), 'given' => $this->balance['given'], 'treats' => $this->balance['treats']]) }}
        </flux:text>
    </section>
</div>

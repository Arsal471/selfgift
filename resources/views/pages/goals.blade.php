<?php

use App\Actions\Goals\SaveGoal;
use App\Enums\GoalStatus;
use App\Enums\RewardType;
use App\Models\Goal;
use App\Support\DateRange;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    public string $name = '';

    public string $type = 'action';

    public string $target = '';

    public string $category = '';

    public string $starts_on = '';

    public string $ends_on = '';

    #[Locked]
    public ?int $editing = null;

    public function mount(): void
    {
        $this->clear();
    }

    public function save(SaveGoal $saveGoal): void
    {
        $saveGoal->handle(
            auth()->user(),
            $this->only(['name', 'type', 'target', 'category', 'starts_on', 'ends_on']),
            $this->editing,
        );

        Flux::modal('goal')->close();
        Flux::toast(variant: 'success', text: __('Goal saved.'));
    }

    public function add(): void
    {
        $this->clear();
        Flux::modal('goal')->show();
    }

    public function edit(int $id): void
    {
        $goal = auth()->user()->goals()->with('category')->findOrFail($id);

        $this->resetValidation();
        $this->editing = $goal->id;
        $this->name = $goal->name;
        $this->type = $goal->type->value;
        $this->target = (string) $goal->target;
        $this->category = $goal->category->name ?? '';
        $this->starts_on = $goal->starts_on->toDateString();
        $this->ends_on = $goal->ends_on->toDateString();

        Flux::modal('goal')->show();
    }

    public function clear(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->starts_on = today()->toDateString();
        $this->ends_on = today()->addDays(29)->toDateString();
    }

    public function delete(int $id): void
    {
        auth()->user()->goals()->findOrFail($id)->delete();
    }

    /**
     * @return Collection<int, Goal>
     */
    #[Computed]
    public function goals(): Collection
    {
        return auth()->user()->goals()->with('category')->orderByRaw('ends_on < ?', [today()->toDateString()])->orderBy('ends_on')->orderBy('id')->get();
    }

    public function render()
    {
        return $this->view()->title(__('Goals'));
    }
}; ?>

<div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <div class="flex items-center justify-between gap-4">
        <flux:heading size="xl" level="1">{{ __('Goals') }}</flux:heading>
        @if ($this->goals->isNotEmpty())
            <flux:button variant="primary" icon="plus" wire:click="add" data-test="add-goal">{{ __('New goal') }}</flux:button>
        @endif
    </div>

    <section class="flex flex-col gap-4" data-test="goals">
        @forelse ($this->goals as $goal)
            @php($pace = $goal->pace())
            <article wire:key="goal-{{ $goal->id }}" class="flex flex-col gap-3 rounded-2xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold break-words text-zinc-900 dark:text-white">{{ $goal->name }}</h2>
                        <flux:text size="sm">
                            {{ $goal->starts_on->format('j M') }} – {{ $goal->ends_on->format('j M Y') }}@if ($goal->category) · {{ $goal->category->name }}@endif
                        </flux:text>
                    </div>
                    <flux:dropdown align="end">
                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="{{ __('Options') }}: {{ $goal->name }}" />
                        <flux:menu>
                            <flux:menu.item icon="pencil" wire:click="edit({{ $goal->id }})">{{ __('Edit') }}</flux:menu.item>
                            <flux:menu.item icon="trash" variant="danger" wire:click="delete({{ $goal->id }})" wire:confirm="{{ __('Remove this goal? Your gifts stay.') }}">{{ __('Remove') }}</flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                </div>

                <p class="flex items-start gap-2 text-zinc-900 dark:text-white">
                    @if ($pace->status === GoalStatus::Done)<flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-accent-content" />@endif
                    <span>{{ $goal->message($pace) }}</span>
                </p>

                <div>
                    <x-goal-bar :goal="$goal" :pace="$pace" />
                    <div class="mt-2 flex justify-between gap-3 text-sm text-zinc-600 dark:text-zinc-300">
                        <span>{{ $goal->type->format($pace->achieved) }} / {{ $goal->type->format($goal->target) }}</span>
                        @if ($pace->status !== GoalStatus::Done && $pace->daysRemaining > 0)
                            <span>{{ __(':days days left', ['days' => $pace->daysRemaining]) }}</span>
                        @endif
                    </div>
                </div>

                @if ($pace->achieved > 0 && in_array($pace->status, [GoalStatus::Ahead, GoalStatus::OnTrack, GoalStatus::Behind], true))
                    <flux:text size="sm">
                        {{ __('Now: :current. Needed: :required.', ['current' => $goal->type->rate($pace->current), 'required' => $goal->type->rate($pace->required)]) }}
                        @if ($pace->projectedFinish())
                            {{ __('At this pace it is done around :date.', ['date' => $pace->projectedFinish()->format('j M Y')]) }}
                        @endif
                    </flux:text>
                @endif
            </article>
        @empty
            <x-empty-state icon="flag" :text="__('Goals are optional. Add one and the app tells you how much a day is enough.')">
                <flux:button variant="primary" icon="plus" wire:click="add" data-test="add-goal">{{ __('New goal') }}</flux:button>
            </x-empty-state>
        @endforelse
    </section>

    <flux:modal name="goal" class="w-full max-w-lg">
        <form wire:submit="save" class="flex flex-col gap-5">
            <flux:heading size="lg">{{ $editing ? __('Edit goal') : __('New goal') }}</flux:heading>

            <flux:input wire:model="name" :label="__('Name of the goal')" :placeholder="__('Learn Laravel')" maxlength="60" autocomplete="off" />

            <fieldset>
                <legend class="mb-2 text-sm font-medium text-zinc-800 dark:text-white">{{ __('What to count') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (RewardType::countable() as $option)
                        <x-chip name="goal-type" :value="$option->value" wire:model="type">{{ $option->label() }}</x-chip>
                    @endforeach
                </div>
                <flux:error name="type" />
            </fieldset>

            <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
                <flux:input type="number" wire:model="target" :label="__('How much in all')" min="1" max="10000000" step="1" inputmode="numeric" />
                <x-category-input id="goal-categories" :label="__('Only this category (optional)')" />
                <flux:input type="date" wire:model="starts_on" :label="__('First day')" min="{{ DateRange::FIRST }}" max="{{ DateRange::LAST }}" />
                <flux:input type="date" wire:model="ends_on" :label="__('Last day')" min="{{ $editing && $ends_on !== '' ? min($ends_on, today()->toDateString()) : today()->toDateString() }}" max="{{ DateRange::LAST }}" />
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $editing ? __('Save changes') : __('Add goal') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>

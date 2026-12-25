<?php

use App\Actions\Goals\SaveGoal;
use App\Enums\GoalStatus;
use App\Enums\RewardType;
use App\Models\Goal;
use App\Support\GoalPace;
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

        $this->clear();
        Flux::toast(variant: 'success', text: __('Goal saved.'));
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

        if ($this->editing === $id) {
            $this->clear();
        }
    }

    /**
     * @return Collection<int, Goal>
     */
    #[Computed]
    public function goals(): Collection
    {
        return auth()->user()->goals()->with('category')->orderByDesc('ends_on')->orderByDesc('id')->get();
    }

    public function message(Goal $goal, GoalPace $pace): string
    {
        $type = $goal->type;

        return match (true) {
            $pace->status === GoalStatus::Done => __('Done. Your future self has all of it.'),
            $pace->status === GoalStatus::Upcoming => __('Starts on :date. :rate a day will do.', ['date' => $goal->starts_on->format('j M'), 'rate' => $type->format($pace->required)]),
            $pace->status === GoalStatus::Ended => __('Its time is over. Everything you gave is still yours.'),
            $pace->status === GoalStatus::Starting => __('It starts today. :rate a day will do.', ['rate' => $type->format($pace->required)]),
            $pace->status === GoalStatus::Ahead && $pace->daysEarly > 0 => __('You are ahead. At this pace you finish :days days early.', ['days' => $pace->daysEarly]),
            $pace->status === GoalStatus::Behind => __(':gap more a day gets you there on time.', ['gap' => $type->format($pace->required - $pace->current)]),
            default => __('Right on pace. Keep going like this.'),
        };
    }

    public function render()
    {
        return $this->view()->title(__('Goals'));
    }
}; ?>

<div class="mx-auto flex w-full max-w-xl flex-col gap-10">
    <section class="flex flex-col gap-4" data-test="goals">
        <flux:heading size="xl" level="1">{{ __('Goals') }}</flux:heading>

        @forelse ($this->goals as $goal)
            @php($pace = $goal->pace())
            <article wire:key="goal-{{ $goal->id }}" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-lg font-medium break-words text-zinc-900 dark:text-white">{{ $goal->name }}</h2>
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

                <p class="text-zinc-900 dark:text-white">{{ $this->message($goal, $pace) }}</p>

                <div>
                    <div
                        class="relative h-3 rounded-full bg-zinc-200 dark:bg-zinc-700"
                        role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pace->percent() }}" aria-label="{{ $goal->name }}"
                    >
                        <div class="h-full rounded-full bg-accent-content" style="width: {{ $pace->percent() }}%"></div>
                        @if ($pace->daysElapsed > 0 && $pace->daysRemaining > 0)
                            <div class="absolute -inset-y-1 w-0.5 bg-zinc-900 dark:bg-white" style="left: {{ $pace->expectedPercent() }}%" title="{{ __('An even pace would be here today') }}"></div>
                        @endif
                    </div>
                    <div class="mt-2 flex justify-between gap-3 text-sm text-zinc-600 dark:text-zinc-300">
                        <span>{{ $goal->type->format($pace->achieved) }} / {{ $goal->type->format($goal->target) }}</span>
                        @if ($pace->status !== GoalStatus::Done && $pace->daysRemaining > 0)
                            <span>{{ __(':days days left', ['days' => $pace->daysRemaining]) }}</span>
                        @endif
                    </div>
                </div>

                @if (in_array($pace->status, [GoalStatus::Ahead, GoalStatus::OnTrack, GoalStatus::Behind], true))
                    <flux:text size="sm">
                        {{ __('Now :current a day, needed :required a day.', ['current' => $pace->achieved ? $goal->type->format($pace->current) : $goal->type->format(0), 'required' => $goal->type->format($pace->required)]) }}
                        @if ($pace->projectedFinish())
                            {{ __('At this pace it is done around :date.', ['date' => $pace->projectedFinish()->format('j M Y')]) }}
                        @endif
                    </flux:text>
                @endif
            </article>
        @empty
            <flux:text>{{ __('Goals are optional. Add one and the app tells you how much a day is enough.') }}</flux:text>
        @endforelse
    </section>

    <section class="flex flex-col gap-5">
        <flux:heading size="lg" level="2">{{ $editing ? __('Edit goal') : __('New goal') }}</flux:heading>

        <form wire:submit="save" class="flex flex-col gap-4">
            <flux:input wire:model="name" :label="__('Name of the goal')" :placeholder="__('Learn Laravel')" maxlength="60" autocomplete="off" required />

            <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
                <flux:select wire:model="type" :label="__('What to count')">
                    @foreach (RewardType::countable() as $option)
                        <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input type="number" wire:model="target" :label="__('Target')" min="1" max="10000000" step="1" inputmode="numeric" required />
                <flux:input type="date" wire:model="starts_on" :label="__('First day')" required />
                <flux:input type="date" wire:model="ends_on" :label="__('Last day')" required />
            </div>

            <x-category-input :label="__('Only this category (optional)')" />

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ $editing ? __('Save changes') : __('Add goal') }}</flux:button>
                @if ($editing)
                    <flux:button wire:click="clear">{{ __('Cancel') }}</flux:button>
                @endif
            </div>
        </form>
    </section>
</div>

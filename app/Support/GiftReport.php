<?php

namespace App\Support;

use App\Enums\ReportPeriod;
use App\Enums\RewardType;
use App\Models\Gift;
use App\Models\Goal;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Totals of one type over recent weeks, months or years. With a goal, only the
 * gifts that count towards it, next to the amount an even pace would give.
 */
readonly class GiftReport
{
    /** @var list<array{label: string, value: int, target: float|null}> */
    public array $bars;

    /** @var list<array{name: string|null, value: int, percent: int}> */
    public array $categories;

    public int $total;

    public CarbonImmutable $from;

    /** The last day of the last bar. */
    public CarbonImmutable $to;

    public function __construct(
        User $user,
        public ReportPeriod $period,
        public RewardType $type,
        public ?Goal $goal = null,
        int $back = 0,
    ) {
        // Each step back shows the bars just before the ones on screen.
        $now = $period->shift($period->start(today()->toImmutable()), -$back * $period->count());
        $this->from = $period->shift($now, 1 - $period->count());
        $until = $period->shift($now, 1);
        $this->to = $until->subDay();

        $gifts = $this->gifts($user)
            ->whereDate('given_on', '>=', $this->from)
            ->whereDate('given_on', '<', $until)
            ->with('category')
            ->get(['id', 'type', 'value', 'given_on', 'category_id'])
            // A treat is worth nothing, so treats are counted instead.
            ->each(fn (Gift $gift) => $gift->value = $gift->type === RewardType::Treat ? 1 : $gift->value);

        $bars = [];

        for ($i = 0; $i < $period->count(); $i++) {
            $start = $period->shift($this->from, $i);
            $end = $period->shift($start, 1);
            $bars[] = [
                'label' => $period->name($start),
                'value' => (int) $gifts->filter(fn (Gift $g) => $g->given_on >= $start && $g->given_on < $end)->sum('value'),
                'target' => $this->target($start, $end),
            ];
        }

        $this->bars = $bars;
        $this->total = $total = (int) $gifts->sum('value');
        $this->categories = array_values($gifts
            ->groupBy(fn (Gift $g) => $g->category_id ?? 0)
            ->map(fn ($group) => [
                'name' => $group->first()?->category?->name,
                'value' => (int) $group->sum('value'),
                'percent' => (int) round($group->sum('value') * 100 / max(1, $total)),
            ])
            ->sortByDesc('value')
            ->all());
    }

    /**
     * @return array{label: string, value: int, target: float|null}
     */
    public function current(): array
    {
        return $this->bars[count($this->bars) - 1];
    }

    public function hasOlder(User $user): bool
    {
        return $this->gifts($user)->whereDate('given_on', '<', $this->from)->exists();
    }

    /**
     * @return Builder<Gift>
     */
    private function gifts(User $user): Builder
    {
        return $this->goal?->countedGifts()
            ?? Gift::query()->where('user_id', $user->id)->where('type', $this->type);
    }

    /**
     * The goal's even daily share times its days inside [start, end).
     */
    private function target(CarbonImmutable $start, CarbonImmutable $end): ?float
    {
        if ($this->goal === null) {
            return null;
        }

        $goalEnd = $this->goal->ends_on->addDay();
        $from = $start->max($this->goal->starts_on);
        $to = $end->min($goalEnd);

        if ($to <= $from) {
            return null;
        }

        return round($this->goal->target * $from->diffInDays($to) / $this->goal->starts_on->diffInDays($goalEnd), 1);
    }
}

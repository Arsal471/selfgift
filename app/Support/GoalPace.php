<?php

namespace App\Support;

use App\Enums\GoalStatus;
use Carbon\CarbonImmutable;

/**
 * The three pace formulas:
 *   required pace    = (target - achieved) / days remaining
 *   current pace     = achieved / days elapsed
 *   projected finish = start + target / current pace
 *
 * Both end days belong to the goal. Today counts as remaining, so
 * days elapsed + days remaining = total days.
 */
readonly class GoalPace
{
    public int $totalDays;

    public int $daysElapsed;

    public int $daysRemaining;

    public float $required;

    public float $current;

    /** Days before (+) or after (-) the end date at the current pace; null when nothing is given yet. */
    public ?int $daysEarly;

    public GoalStatus $status;

    public function __construct(
        public int $target,
        public int $achieved,
        public CarbonImmutable $startsOn,
        public CarbonImmutable $endsOn,
        CarbonImmutable $today,
    ) {
        $sinceStart = (int) $startsOn->diffInDays($today);

        $this->totalDays = (int) $startsOn->diffInDays($endsOn) + 1;
        $this->daysElapsed = min($this->totalDays, max(0, $sinceStart));
        $this->daysRemaining = $this->totalDays - $this->daysElapsed;
        $this->required = max(0, $target - $achieved) / max(1, $this->daysRemaining);
        $this->current = $achieved / max(1, $this->daysElapsed);
        $this->daysEarly = $achieved > 0
            ? (int) round($this->totalDays - $target * max(1, $this->daysElapsed) / $achieved)
            : null;

        $this->status = match (true) {
            $achieved >= $target => GoalStatus::Done,
            $sinceStart < 0 => GoalStatus::Upcoming,
            $this->daysRemaining === 0 => GoalStatus::Ended,
            $this->daysElapsed === 0 => GoalStatus::Starting,
            $this->current > $this->required * 1.1 => GoalStatus::Ahead,
            $this->current >= $this->required * 0.9 => GoalStatus::OnTrack,
            default => GoalStatus::Behind,
        };
    }

    public function percent(): int
    {
        return (int) min(100, floor($this->achieved * 100 / $this->target));
    }

    /**
     * Is there a mark for an even pace on the bar today?
     */
    public function hasMark(): bool
    {
        return $this->daysElapsed > 0 && $this->daysRemaining > 0 && $this->percent() < 100;
    }

    /**
     * Where an even pace would be by now, in percent of the target.
     */
    public function expectedPercent(): int
    {
        return (int) round($this->daysElapsed * 100 / $this->totalDays);
    }

    public function left(): int
    {
        return max(0, $this->target - $this->achieved);
    }

    /**
     * Null while a guess would say more about the first days than about the goal:
     * before day three, or when it lands more than one whole goal length late.
     */
    public function projectedFinish(): ?CarbonImmutable
    {
        return $this->daysEarly === null || $this->daysElapsed < 3 || $this->daysEarly < -$this->totalDays
            ? null
            : $this->endsOn->subDays($this->daysEarly);
    }
}

<?php

namespace Tests\Unit;

use App\Enums\GoalStatus;
use App\Support\GoalPace;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GoalPaceTest extends TestCase
{
    /** 90 days from 1 December, seen on 23 December: 22 elapsed, 68 left. */
    private function pace(int $achieved, string $today = '2026-12-23', int $target = 300): GoalPace
    {
        return new GoalPace($target, $achieved, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2027-02-28'), CarbonImmutable::parse($today));
    }

    public function test_the_plans_example_is_ahead_by_eight_days(): void
    {
        $pace = $this->pace(80);

        $this->assertSame([90, 22, 68], [$pace->totalDays, $pace->daysElapsed, $pace->daysRemaining]);
        $this->assertEqualsWithDelta(3.64, $pace->current, 0.01);
        $this->assertEqualsWithDelta(3.24, $pace->required, 0.01);
        $this->assertSame(GoalStatus::Ahead, $pace->status);
        $this->assertSame(8, $pace->daysEarly);
        $this->assertSame('2027-02-20', $pace->projectedFinish()?->toDateString());
    }

    public function test_two_and_a_half_a_day_finishes_thirty_days_late(): void
    {
        $pace = $this->pace(55);

        $this->assertSame(2.5, $pace->current);
        $this->assertSame(-30, $pace->daysEarly);
        $this->assertSame(GoalStatus::Behind, $pace->status);
    }

    public function test_no_finish_date_is_guessed_from_too_little(): void
    {
        $this->assertNull($this->pace(1, '2026-12-02')->projectedFinish());
        $this->assertNull($this->pace(5)->projectedFinish()); // years away
        $this->assertNotNull($this->pace(55)->projectedFinish());
    }

    #[DataProvider('statuses')]
    public function test_status(int $achieved, string $today, GoalStatus $expected): void
    {
        $this->assertSame($expected, $this->pace($achieved, $today)->status);
    }

    /**
     * @return array<string, array{int, string, GoalStatus}>
     */
    public static function statuses(): array
    {
        return [
            'before the start' => [0, '2026-11-20', GoalStatus::Upcoming],
            'first day' => [0, '2026-12-01', GoalStatus::Starting],
            'nothing yet' => [0, '2026-12-05', GoalStatus::Behind],
            'even pace' => [73, '2026-12-23', GoalStatus::OnTrack],
            'last day still open' => [290, '2027-02-28', GoalStatus::Behind],
            'over' => [290, '2027-03-01', GoalStatus::Ended],
            'done' => [300, '2026-12-23', GoalStatus::Done],
            'done stays done' => [310, '2027-05-01', GoalStatus::Done],
        ];
    }
}

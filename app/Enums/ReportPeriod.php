<?php

namespace App\Enums;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

enum ReportPeriod: string
{
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    public function label(): string
    {
        return match ($this) {
            self::Week => __('Weekly'),
            self::Month => __('Monthly'),
            self::Year => __('Yearly'),
        };
    }

    public function thisOne(): string
    {
        return match ($this) {
            self::Week => __('This week'),
            self::Month => __('This month'),
            self::Year => __('This year'),
        };
    }

    /**
     * How many bars the chart shows.
     */
    public function count(): int
    {
        return match ($this) {
            self::Week => 8,
            self::Month => 6,
            self::Year => 4,
        };
    }

    public function start(CarbonImmutable $day): CarbonImmutable
    {
        return match ($this) {
            self::Week => $day->startOfWeek(CarbonInterface::MONDAY),
            self::Month => $day->startOfMonth(),
            self::Year => $day->startOfYear(),
        };
    }

    public function shift(CarbonImmutable $start, int $by): CarbonImmutable
    {
        return match ($this) {
            self::Week => $start->addWeeks($by),
            self::Month => $start->addMonthsNoOverflow($by),
            self::Year => $start->addYears($by),
        };
    }

    public function name(CarbonImmutable $start): string
    {
        return match ($this) {
            self::Week => $start->format('j M'),
            self::Month => $start->format('M y'),
            self::Year => $start->format('Y'),
        };
    }
}

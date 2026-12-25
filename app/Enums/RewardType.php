<?php

namespace App\Enums;

enum RewardType: string
{
    case Action = 'action';
    case Points = 'points';
    case Money = 'money';
    case Treat = 'treat';

    /**
     * Types that add up. A treat is taken from yourself, not given, so it never counts.
     *
     * @return list<self>
     */
    public static function countable(): array
    {
        return [self::Action, self::Points, self::Money];
    }

    public function label(): string
    {
        return match ($this) {
            self::Action => __('Deed'),
            self::Points => __('Points'),
            self::Money => __('Money'),
            self::Treat => __('Treat for me'),
        };
    }

    public function needsValue(): bool
    {
        return $this === self::Points || $this === self::Money;
    }

    /**
     * What a gift of this type is worth when no amount is asked for.
     */
    public function fixedValue(): int
    {
        return $this === self::Treat ? 0 : 1;
    }

    /**
     * An amount in this type's own unit. Daily rates may be fractions; rupees are rounded up.
     */
    public function format(int|float $amount): string
    {
        $number = $this === self::Money || is_int($amount)
            ? number_format(ceil($amount))
            : preg_replace('/\.0$/', '', number_format(max(0.1, $amount), 1));

        return match ($this) {
            self::Action => __(':n deeds', ['n' => $number]),
            self::Points => __(':n points', ['n' => $number]),
            self::Money => __('Rs :n', ['n' => $number]),
            self::Treat => __(':n treats', ['n' => $number]),
        };
    }
}

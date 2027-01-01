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

    public function icon(): string
    {
        return match ($this) {
            self::Action => 'check-circle',
            self::Points => 'star',
            self::Money => 'banknotes',
            self::Treat => 'cake',
        };
    }

    /**
     * One line that says what this type is for.
     */
    public function hint(): string
    {
        return match ($this) {
            self::Action => __('Something good you did.'),
            self::Points => __('Work you want to count, such as 10 points for an hour of study.'),
            self::Money => __('Money you saved for later.'),
            self::Treat => __('Something nice you take for yourself. It counts towards no goal.'),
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
     * A pace. Less than one a day reads better as a weekly number than as "0.2 deeds".
     */
    public function rate(float $perDay): string
    {
        return $perDay > 0 && $perDay < 1
            ? __(':amount a week', ['amount' => $this->format($perDay * 7)])
            : __(':amount a day', ['amount' => $this->format($perDay)]);
    }

    /**
     * An amount in this type's own unit. Deeds and rupees are whole, rounded up;
     * points keep one decimal.
     */
    public function format(int|float $amount): string
    {
        $number = $this === self::Points && is_float($amount)
            ? preg_replace('/\.0$/', '', number_format($amount > 0 ? max(0.1, $amount) : 0, 1))
            : number_format(ceil(round($amount, 4)));

        return match ($this) {
            self::Action => __(':n deeds', ['n' => $number]),
            self::Points => __(':n points', ['n' => $number]),
            self::Money => __('Rs :n', ['n' => $number]),
            self::Treat => __(':n treats', ['n' => $number]),
        };
    }
}

<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\GiftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A good deed done on `given_on`, sealed as a gift for the self of `for_date`.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $special_day_id
 * @property-read SpecialDay|null $specialDay
 * @property string $note
 * @property CarbonImmutable $given_on
 * @property CarbonImmutable $for_date
 * @property CarbonImmutable|null $opened_at
 */
#[Fillable(['note', 'given_on', 'for_date', 'special_day_id'])]
class Gift extends Model
{
    /** @use HasFactory<GiftFactory> */
    use HasFactory;

    public const NOTE_MAX = 160;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'given_on' => 'immutable_date',
            'for_date' => 'immutable_date',
            'opened_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<SpecialDay, $this>
     */
    public function specialDay(): BelongsTo
    {
        return $this->belongsTo(SpecialDay::class);
    }

    public function hasArrived(): bool
    {
        return $this->for_date->lessThanOrEqualTo(today());
    }

    public function isOpened(): bool
    {
        return $this->opened_at !== null;
    }

    public function daysLeft(): int
    {
        return max(0, (int) today()->diffInDays($this->for_date));
    }

    /**
     * Gifts for the morning screen: arrived and still wrapped, or opened today.
     *
     * @param  Builder<Gift>  $query
     */
    #[Scope]
    protected function forThisMorning(Builder $query): void
    {
        $query->whereDate('for_date', '<=', today())
            ->where(fn (Builder $q) => $q
                ->whereNull('opened_at')
                ->orWhereDate('opened_at', today()))
            ->orderBy('for_date')
            ->orderBy('id');
    }

    /**
     * Gifts whose day has not come yet.
     *
     * @param  Builder<Gift>  $query
     */
    #[Scope]
    protected function sealed(Builder $query): void
    {
        $query->whereDate('for_date', '>', today())
            ->orderBy('for_date')
            ->orderBy('id');
    }
}

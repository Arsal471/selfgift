<?php

namespace App\Models;

use App\Enums\RewardType;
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
 * @property-read Category|null $category
 * @property int|null $category_id
 * @property string $note
 * @property RewardType $type
 * @property int $value
 * @property CarbonImmutable $given_on
 * @property CarbonImmutable $for_date
 * @property CarbonImmutable|null $opened_at
 * @property CarbonImmutable $created_at
 */
#[Fillable(['note', 'given_on', 'for_date', 'special_day_id', 'type', 'value', 'category_id'])]
class Gift extends Model
{
    /** @use HasFactory<GiftFactory> */
    use HasFactory;

    public const NOTE_MAX = 160;

    /** @var array<string, mixed> */
    protected $attributes = ['type' => 'action', 'value' => 1];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => RewardType::class,
            'value' => 'integer',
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

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * "10 points", "Rs 200" or the category; null for a plain deed.
     */
    public function detail(): ?string
    {
        $parts = array_filter([
            $this->type->needsValue() ? $this->type->format($this->value) : null,
            $this->type === RewardType::Treat ? $this->type->label() : null,
            $this->category?->name,
        ]);

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * What makes two gifts "the same deed", whatever their dates.
     */
    public function deed(): string
    {
        return implode('|', [mb_strtolower($this->note), $this->type->value, $this->value, $this->category_id]);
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

    /**
     * Opened gifts whose note, category or special day has these words. Sealed ones
     * never match, because a match would give the note away.
     *
     * @param  Builder<Gift>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $words).'%';

        $query->whereNotNull('opened_at')->where(fn (Builder $query) => $query
            ->whereRaw("note like ? escape '!'", [$like])
            ->orWhereHas('category', fn (Builder $query) => $query->whereRaw("lower(name) like ? escape '!'", [mb_strtolower($like)]))
            ->orWhereHas('specialDay', fn (Builder $query) => $query->whereRaw("name like ? escape '!'", [$like])));
    }
}

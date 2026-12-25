<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\SpecialDayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An exam, a birthday, an FYP defense: a day that gifts collect on.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property CarbonImmutable $date
 * @property int|null $gifts_count
 */
#[Fillable(['name', 'date'])]
class SpecialDay extends Model
{
    /** @use HasFactory<SpecialDayFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['date' => 'immutable_date'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Gift, $this>
     */
    public function gifts(): HasMany
    {
        return $this->hasMany(Gift::class);
    }

    public function isUpcoming(): bool
    {
        return $this->date->greaterThan(today());
    }

    public function daysLeft(): int
    {
        return max(0, (int) today()->diffInDays($this->date));
    }

    /**
     * @param  Builder<SpecialDay>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->whereDate('date', '>', today())->orderBy('date')->orderBy('id');
    }
}

<?php

namespace App\Models;

use App\Enums\GoalStatus;
use App\Enums\RewardType;
use App\Support\GoalPace;
use Carbon\CarbonImmutable;
use Database\Factories\GoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Only a target. Progress is added up from gifts by type, category and date,
 * so one gift can count towards several goals.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $category_id
 * @property string $name
 * @property RewardType $type
 * @property int $target
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property-read Category|null $category
 */
#[Fillable(['name', 'type', 'category_id', 'target', 'starts_on', 'ends_on'])]
class Goal extends Model
{
    /** @use HasFactory<GoalFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => RewardType::class,
            'target' => 'integer',
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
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
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The gifts that count towards this goal.
     *
     * @return Builder<Gift>
     */
    public function countedGifts(): Builder
    {
        return Gift::query()
            ->where('user_id', $this->user_id)
            ->where('type', $this->type)
            ->when($this->category_id, fn (Builder $q, int $id) => $q->where('category_id', $id))
            ->whereDate('given_on', '>=', $this->starts_on)
            ->whereDate('given_on', '<=', $this->ends_on);
    }

    /**
     * Goals whose days include today.
     *
     * @param  Builder<Goal>  $query
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->whereDate('starts_on', '<=', today())
            ->whereDate('ends_on', '>=', today())
            ->orderBy('ends_on')
            ->orderBy('id');
    }

    /**
     * One kind sentence about where this goal stands.
     */
    public function message(GoalPace $pace): string
    {
        return Str::ucfirst(match (true) {
            $pace->status === GoalStatus::Done => __('Done. Your future self has all of it.'),
            $pace->status === GoalStatus::Ended => __('Its time is over. Everything you gave is still yours.'),
            $pace->status === GoalStatus::Upcoming => __('Starts on :date. :rate will do.', ['date' => $this->starts_on->format('j M'), 'rate' => $this->type->rate($pace->required)]),
            $pace->status === GoalStatus::Starting => __('It starts today. :rate will do.', ['rate' => $this->type->rate($pace->required)]),
            $pace->daysRemaining === 1 => __('Today is the last day. :left to go.', ['left' => $this->type->format($pace->left())]),
            $pace->status === GoalStatus::Ahead && $pace->daysEarly > 0 => __('You are ahead. At this pace you finish :days days early.', ['days' => $pace->daysEarly]),
            $pace->status !== GoalStatus::Behind => __('Right on pace. Keep going like this.'),
            $pace->daysRemaining <= 7 => __(':left to go in :days days.', ['left' => $this->type->format($pace->left()), 'days' => $pace->daysRemaining]),
            $pace->achieved === 0 => __(':rate gets you there on time.', ['rate' => $this->type->rate($pace->required)]),
            default => __(':gap more gets you there on time.', ['gap' => $this->type->rate($pace->required - $pace->current)]),
        });
    }

    public function pace(): GoalPace
    {
        return new GoalPace(
            $this->target,
            (int) $this->countedGifts()->sum('value'),
            $this->starts_on,
            $this->ends_on,
            today()->toImmutable(),
        );
    }
}

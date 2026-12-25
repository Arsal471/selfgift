<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 */
#[Fillable(['name'])]
class Category extends Model
{
    /**
     * @return HasMany<Gift, $this>
     */
    public function gifts(): HasMany
    {
        return $this->hasMany(Gift::class);
    }

    /**
     * @return HasMany<Goal, $this>
     */
    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /**
     * Leaves out names that nothing uses any more, such as a corrected typo.
     *
     * @param  Builder<Category>  $query
     */
    #[Scope]
    protected function inUse(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->has('gifts')->orHas('goals'))->orderBy('name');
    }
}

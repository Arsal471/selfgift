<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A sealed note for a friend. Whoever has the link can open it from `opens_on`.
 *
 * @property int $id
 * @property int $user_id
 * @property string $token
 * @property string $friend_name
 * @property string $note
 * @property CarbonImmutable $opens_on
 * @property CarbonImmutable|null $opened_at
 * @property-read User $user
 */
#[Fillable(['friend_name', 'note', 'opens_on'])]
class FriendGift extends Model
{
    public const NOTE_MAX = 280;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['opens_on' => 'immutable_date', 'opened_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasArrived(): bool
    {
        return $this->opens_on->lessThanOrEqualTo(today());
    }

    public function daysLeft(): int
    {
        return max(0, (int) today()->diffInDays($this->opens_on));
    }

    public function url(): string
    {
        return route('friend-gift', $this->token);
    }
}

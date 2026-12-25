<?php

namespace App\Models;

use App\Support\Avatars;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $avatar
 * @property string|null $avatar_photo
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (User $user) => $user->avatar_photo && Storage::delete($user->avatar_photo));
    }

    /**
     * The picture to show for this person: their own photo, the one they picked,
     * or one that comes with the account.
     */
    public function avatarUrl(): string
    {
        return $this->avatar_photo
            ? route('avatar', ['v' => pathinfo($this->avatar_photo, PATHINFO_FILENAME)])
            : Avatars::url($this->avatarName());
    }

    public function avatarName(): string
    {
        return $this->avatar ?? Avatars::NAMES[$this->id % count(Avatars::NAMES)];
    }

    /**
     * @return HasMany<Gift, $this>
     */
    public function gifts(): HasMany
    {
        return $this->hasMany(Gift::class);
    }

    /**
     * @return HasMany<SpecialDay, $this>
     */
    public function specialDays(): HasMany
    {
        return $this->hasMany(SpecialDay::class);
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * @return HasMany<Goal, $this>
     */
    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /**
     * @return HasMany<FriendGift, $this>
     */
    public function friendGifts(): HasMany
    {
        return $this->hasMany(FriendGift::class);
    }
}

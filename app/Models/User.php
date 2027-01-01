<?php

namespace App\Models;

use App\Support\Cartoon;
use App\Support\CartoonArt;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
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
 * @property string|null $timezone
 * @property array<string, string>|null $cartoon
 * @property string|null $avatar_photo
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'timezone'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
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
            'cartoon' => 'array',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (User $user) => $user->avatar_photo && Storage::delete($user->avatar_photo));
    }

    /**
     * Where this person's day starts and ends.
     */
    public function zone(): string
    {
        return $this->timezone ?? config('app.timezone');
    }

    /**
     * The small round picture of this person: their own photo, or the face of their cartoon.
     */
    public function avatarUrl(): string
    {
        return $this->avatar_photo
            ? route('avatar', ['v' => pathinfo($this->avatar_photo, PATHINFO_FILENAME)])
            : route('avatar', ['v' => $this->cartoonVersion()]);
    }

    public function cartoonUrl(string $pose): string
    {
        return route('cartoon', ['pose' => $pose, 'v' => $this->cartoonVersion()]);
    }

    /**
     * The cartoon this person made, or one to start from.
     */
    public function cartoon(): Cartoon
    {
        return $this->cartoon ? Cartoon::from($this->cartoon) : Cartoon::starting($this->id);
    }

    private function cartoonVersion(): string
    {
        return md5(CartoonArt::VERSION.implode($this->cartoon()->parts));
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

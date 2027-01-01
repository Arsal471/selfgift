<?php

namespace App\Actions\FriendGifts;

use App\Models\FriendGift;
use Illuminate\Validation\ValidationException;

class OpenFriendGift
{
    /**
     * Open by link, without an account. Opening it twice keeps the first time.
     *
     * @throws ValidationException
     */
    public function handle(string $token): FriendGift
    {
        $gift = FriendGift::query()->where('token', $token)->firstOrFail();

        if (! $gift->hasArrived()) {
            throw ValidationException::withMessages([
                'gift' => __('This gift is still sealed. Its day has not come yet.'),
            ]);
        }

        FriendGift::query()->whereKey($gift->id)->whereNull('opened_at')->update(['opened_at' => now($gift->user->zone())]);

        return $gift->refresh();
    }
}

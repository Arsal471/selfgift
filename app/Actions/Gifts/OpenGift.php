<?php

namespace App\Actions\Gifts;

use App\Models\Gift;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class OpenGift
{
    /**
     * Open a gift whose day has come. Opening it twice keeps the first time.
     *
     * @throws ValidationException
     */
    public function handle(User $user, int $giftId): Gift
    {
        $gift = $user->gifts()->findOrFail($giftId);

        if (! $gift->hasArrived()) {
            throw ValidationException::withMessages([
                'gift' => __('This gift is still sealed. Its day has not come yet.'),
            ]);
        }

        $user->gifts()->whereKey($gift->id)->whereNull('opened_at')->update(['opened_at' => now()]);

        return $gift->refresh();
    }
}

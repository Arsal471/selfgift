<?php

namespace App\Actions\Gifts;

use App\Models\Gift;
use App\Models\User;

class RepeatGift
{
    public function __construct(private CreateGift $createGift) {}

    /**
     * Give the same deed again: today, for tomorrow.
     */
    public function handle(User $user, int $giftId): Gift
    {
        $gift = $user->gifts()->findOrFail($giftId);

        return $this->createGift->handle($user, [
            'note' => $gift->note,
            'type' => $gift->type->value,
            'value' => $gift->value,
            'category' => $gift->category?->name,
        ]);
    }
}

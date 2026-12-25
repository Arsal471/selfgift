<?php

namespace App\Actions\Gifts;

use App\Models\Gift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateGift
{
    public function __construct(private PrepareGift $prepareGift) {}

    /**
     * Correct a gift. Once its day has come, that day stays as it is.
     *
     * @param  array{note?: string|null, given_on?: string|null, for_date?: string|null, special_day_id?: int|string|null, type?: string|null, value?: int|string|null, category?: string|null}  $input
     *
     * @throws ValidationException
     */
    public function handle(User $user, int $giftId, array $input): Gift
    {
        return DB::transaction(function () use ($user, $giftId, $input) {
            $gift = $user->gifts()->lockForUpdate()->findOrFail($giftId);
            $gift->update($this->prepareGift->handle($user, $input, $gift));

            return $gift;
        });
    }
}

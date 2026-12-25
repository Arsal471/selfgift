<?php

namespace App\Actions\Gifts;

use App\Models\Gift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateGift
{
    public function __construct(private PrepareGift $prepareGift) {}

    /**
     * Seal a good deed as a gift. Dates default to "given today, for tomorrow";
     * a special day brings its own date. The type defaults to a plain deed.
     *
     * @param  array{note?: string|null, given_on?: string|null, for_date?: string|null, special_day_id?: int|string|null, type?: string|null, value?: int|string|null, category?: string|null}  $input
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $input): Gift
    {
        return DB::transaction(fn () => $user->gifts()->create($this->prepareGift->handle($user, $input)));
    }
}

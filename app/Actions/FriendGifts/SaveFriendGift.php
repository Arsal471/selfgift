<?php

namespace App\Actions\FriendGifts;

use App\Models\FriendGift;
use App\Models\User;
use App\Support\DateRange;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveFriendGift
{
    /**
     * Make a gift, or correct one that the friend has not opened yet.
     *
     * @param  array{friend_name?: string|null, note?: string|null, opens_on?: string|null}  $input
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $input, ?int $id = null): FriendGift
    {
        return DB::transaction(function () use ($user, $input, $id) {
            $gift = $id === null
                ? $user->friendGifts()->make()->forceFill(['token' => Str::random(32)])
                : $user->friendGifts()->lockForUpdate()->findOrFail($id);

            if ($gift->opened_at !== null) {
                throw ValidationException::withMessages(['gift' => __('Your friend has already opened this gift.')]);
            }

            $gift->fill($this->validated($input, $gift))->save();

            return $gift;
        });
    }

    /**
     * @param  array{friend_name?: string|null, note?: string|null, opens_on?: string|null}  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validated(array $input, FriendGift $gift): array
    {
        // A day that has come may stay as it is, but a new one cannot be in the past.
        $sameDay = $gift->exists && $gift->opens_on->toDateString() === ($input['opens_on'] ?? null);

        $input['friend_name'] = trim($input['friend_name'] ?? '');
        $input['note'] = trim($input['note'] ?? '');

        return Validator::make($input, [
            'friend_name' => ['required', 'string', 'max:60'],
            'note' => ['required', 'string', 'max:'.FriendGift::NOTE_MAX],
            'opens_on' => ['bail', 'required', 'date_format:Y-m-d', ...($sameDay ? [] : ['after_or_equal:today']), 'before_or_equal:'.DateRange::LAST],
        ], [
            'friend_name.required' => __('Write your friend\'s name.'),
            'note.required' => __('Write what you want to give.'),
            'opens_on.after_or_equal' => __('This day has already passed.'),
            'opens_on.before_or_equal' => __('Check the year.'),
        ])->validate();
    }
}

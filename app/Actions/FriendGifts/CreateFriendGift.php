<?php

namespace App\Actions\FriendGifts;

use App\Models\FriendGift;
use App\Models\User;
use App\Support\DateRange;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateFriendGift
{
    /**
     * @param  array{friend_name?: string|null, note?: string|null, opens_on?: string|null}  $input
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $input): FriendGift
    {
        $input['friend_name'] = trim($input['friend_name'] ?? '');
        $input['note'] = trim($input['note'] ?? '');

        $data = Validator::make($input, [
            'friend_name' => ['required', 'string', 'max:60'],
            'note' => ['required', 'string', 'max:'.FriendGift::NOTE_MAX],
            'opens_on' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.DateRange::LAST],
        ], [
            'friend_name.required' => __('Write your friend\'s name.'),
            'note.required' => __('Write what you want to give.'),
            'opens_on.after_or_equal' => __('This day has already passed.'),
            'opens_on.before_or_equal' => __('Check the year.'),
        ])->validate();

        $gift = $user->friendGifts()->make($data);
        $gift->token = Str::random(32);
        $gift->save();

        return $gift;
    }
}

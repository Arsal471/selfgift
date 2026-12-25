<?php

namespace App\Actions\Gifts;

use App\Models\Gift;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateGift
{
    /**
     * Seal a good deed as a gift. Dates default to "given today, for tomorrow";
     * a special day brings its own date.
     *
     * @param  array{note?: string|null, given_on?: string|null, for_date?: string|null, special_day_id?: int|string|null}  $input
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $input): Gift
    {
        $input['note'] = trim($input['note'] ?? '');
        $input['given_on'] = ($input['given_on'] ?? null) ?: today()->toDateString();
        $input['for_date'] = ($input['for_date'] ?? null) ?: today()->addDay()->toDateString();
        $input['special_day_id'] = ($input['special_day_id'] ?? null) ?: null;

        if ($input['special_day_id'] !== null) {
            $day = $user->specialDays()->upcoming()->find($input['special_day_id'])
                ?? throw ValidationException::withMessages([
                    'special_day_id' => __('This special day is not available.'),
                ]);
            $input['for_date'] = $day->date->toDateString();
        }

        $data = Validator::make($input, [
            'note' => ['required', 'string', 'max:'.Gift::NOTE_MAX],
            'given_on' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'for_date' => ['bail', 'required', 'date_format:Y-m-d', 'after:given_on', 'after_or_equal:today'],
            'special_day_id' => ['nullable', 'integer'],
        ], [
            'note.required' => __('Write one line about what you did.'),
            'note.max' => __('Keep it to one line, :max characters at most.'),
            'given_on.before_or_equal' => __('This day has not come yet.'),
            'for_date.after' => __('A gift is always for a later day.'),
            'for_date.after_or_equal' => __('This day has already passed.'),
        ])->validate();

        return $user->gifts()->create($data);
    }
}

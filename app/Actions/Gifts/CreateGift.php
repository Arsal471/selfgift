<?php

namespace App\Actions\Gifts;

use App\Actions\FindOrCreateCategory;
use App\Enums\RewardType;
use App\Models\Gift;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreateGift
{
    public function __construct(private FindOrCreateCategory $findOrCreateCategory) {}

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
        $input['note'] = trim($input['note'] ?? '');
        $input['given_on'] = ($input['given_on'] ?? null) ?: today()->toDateString();
        $input['for_date'] = ($input['for_date'] ?? null) ?: today()->addDay()->toDateString();
        $input['type'] = ($input['type'] ?? null) ?: RewardType::Action->value;
        $input['special_day_id'] = ($input['special_day_id'] ?? null) ?: null;

        if ($input['special_day_id'] !== null) {
            $day = $user->specialDays()->upcoming()->find($input['special_day_id'])
                ?? throw ValidationException::withMessages([
                    'special_day_id' => __('This special day is not available.'),
                ]);
            $input['for_date'] = $day->date->toDateString();
        }

        $type = RewardType::tryFrom($input['type']);

        if ($type !== null && ! $type->needsValue()) {
            $input['value'] = $type->fixedValue();
        }

        $data = Validator::make($input, [
            'note' => ['required', 'string', 'max:'.Gift::NOTE_MAX],
            'given_on' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'for_date' => ['bail', 'required', 'date_format:Y-m-d', 'after:given_on', 'after_or_equal:today'],
            'special_day_id' => ['nullable', 'integer'],
            'type' => ['required', Rule::enum(RewardType::class)],
            'value' => ['bail', 'required', 'integer', $type?->needsValue() ? 'between:1,10000000' : 'min:0'],
            'category' => ['nullable', 'string', 'max:40'],
        ], [
            'note.required' => __('Write one line about what you did.'),
            'note.max' => __('Keep it to one line, :max characters at most.'),
            'value.required' => __('Write a number.'),
            'value.integer' => __('Write a whole number.'),
            'value.between' => __('Write a number from :min to :max.'),
            'given_on.before_or_equal' => __('This day has not come yet.'),
            'for_date.after' => __('A gift is always for a later day.'),
            'for_date.after_or_equal' => __('This day has already passed.'),
        ])->validate();

        return DB::transaction(fn () => $user->gifts()->create([
            ...Arr::except($data, 'category'),
            'category_id' => $this->findOrCreateCategory->handle($user, $data['category'] ?? null)?->id,
        ]));
    }
}

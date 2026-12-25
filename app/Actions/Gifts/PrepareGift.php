<?php

namespace App\Actions\Gifts;

use App\Actions\FindOrCreateCategory;
use App\Enums\RewardType;
use App\Models\Gift;
use App\Models\User;
use App\Support\DateRange;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The rules every gift follows, new or changed.
 */
class PrepareGift
{
    public function __construct(private FindOrCreateCategory $findOrCreateCategory) {}

    /**
     * Turn raw input into attributes that are safe to save.
     *
     * A gift that has arrived keeps its day: it can already be opened.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $input, ?Gift $gift = null): array
    {
        $arrived = $gift?->hasArrived() ?? false;

        $input['note'] = trim($input['note'] ?? '');
        $input['given_on'] = ($input['given_on'] ?? null) ?: today()->toDateString();
        $input['for_date'] = ($input['for_date'] ?? null) ?: today()->addDay()->toDateString();
        $input['type'] = ($input['type'] ?? null) ?: RewardType::Action->value;
        $input['special_day_id'] = ($input['special_day_id'] ?? null) ?: null;

        if ($arrived) {
            $input['for_date'] = $gift->for_date->toDateString();
            $input['special_day_id'] = $gift->special_day_id;
        } elseif ($input['special_day_id'] !== null) {
            $day = $user->specialDays()->upcoming()->whereKey((int) $input['special_day_id'])->first()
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
            'given_on' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.DateRange::FIRST, 'before_or_equal:today', ...($arrived ? ['before:for_date'] : [])],
            'for_date' => ['bail', 'required', 'date_format:Y-m-d', ...($arrived ? [] : ['after:given_on', 'after_or_equal:today', 'before_or_equal:'.DateRange::LAST])],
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
            'given_on.before' => __('A gift is always for a later day.'),
            'for_date.after' => __('A gift is always for a later day.'),
            'for_date.after_or_equal' => __('This day has already passed.'),
            ...DateRange::messages('given_on', 'for_date'),
        ])->validate();

        return [
            ...Arr::except($data, 'category'),
            'category_id' => $this->findOrCreateCategory->handle($user, $data['category'] ?? null)?->id,
        ];
    }
}

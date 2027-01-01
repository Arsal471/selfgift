<?php

namespace App\Actions\Goals;

use App\Actions\FindOrCreateCategory;
use App\Enums\RewardType;
use App\Models\Goal;
use App\Models\User;
use App\Support\DateRange;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaveGoal
{
    public function __construct(private FindOrCreateCategory $findOrCreateCategory) {}

    /**
     * @param  array{name?: string|null, type?: string|null, target?: int|string|null, category?: string|null, starts_on?: string|null, ends_on?: string|null}  $input
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $input, ?int $id = null): Goal
    {
        $goal = $id === null ? new Goal : $user->goals()->findOrFail($id);
        $input['name'] = trim($input['name'] ?? '');

        // A goal that has ended can still be renamed, but a new last day cannot be in the past.
        $sameEnd = $goal->exists && $goal->ends_on->toDateString() === ($input['ends_on'] ?? null);

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:60'],
            'type' => ['required', Rule::enum(RewardType::class)->only(RewardType::countable())],
            'target' => ['bail', 'required', 'integer', 'between:1,10000000'],
            'category' => ['nullable', 'string', 'max:40'],
            'starts_on' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.DateRange::FIRST],
            'ends_on' => ['bail', 'required', 'date_format:Y-m-d', 'after:starts_on', ...($sameEnd ? [] : ['after_or_equal:today']), 'before_or_equal:'.DateRange::LAST],
        ], [
            'name.required' => __('Give this goal a name.'),
            'target.required' => __('Write a number.'),
            'target.integer' => __('Write a whole number.'),
            'target.between' => __('Write a number from :min to :max.'),
            'ends_on.after' => __('The last day comes after the first day.'),
            'ends_on.after_or_equal' => __('This day has already passed.'),
            ...DateRange::messages('starts_on', 'ends_on'),
        ])->validate();

        return DB::transaction(function () use ($user, $goal, $data) {
            $goal->fill([
                ...Arr::except($data, 'category'),
                'category_id' => $this->findOrCreateCategory->handle($user, $data['category'] ?? null)?->id,
            ]);
            $user->goals()->save($goal);

            return $goal;
        });
    }
}

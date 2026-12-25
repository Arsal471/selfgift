<?php

namespace App\Actions\SpecialDays;

use App\Models\SpecialDay;
use App\Models\User;
use App\Support\DateRange;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveSpecialDay
{
    /**
     * Add a special day, or change one. Gifts collected on it move with its date.
     *
     * @param  array{name?: string|null, date?: string|null}  $input
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $input, ?int $id = null): SpecialDay
    {
        $day = $id === null ? new SpecialDay : $user->specialDays()->findOrFail($id);
        $input['name'] = trim($input['name'] ?? '');

        // A day that has come keeps its date: its gifts can already be opened.
        $fixed = $day->exists && ! $day->isUpcoming();

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:60'],
            'date' => $fixed ? ['exclude'] : ['bail', 'required', 'date_format:Y-m-d', 'after:today', 'before_or_equal:'.DateRange::LAST],
        ], [
            'name.required' => __('Give this day a name.'),
            'name.max' => __('Keep it to one line, :max characters at most.'),
            'date.after' => __('Pick a day after today.'),
            'date.before_or_equal' => __('Check the year.'),
        ])->validate();

        return DB::transaction(function () use ($user, $day, $data) {
            $user->specialDays()->save($day->fill($data));
            $day->gifts()->update(['for_date' => $day->date]);

            return $day;
        });
    }
}

<?php

namespace App\Support;

/**
 * The years the app accepts. A date field sends 0026-12-25 when only "26" is
 * typed as the year, and such a date would quietly break every total and pace.
 */
class DateRange
{
    public const FIRST = '2000-01-01';

    public const LAST = '2100-12-31';

    /**
     * @return array<string, string>
     */
    public static function messages(string $pastField, string ...$futureFields): array
    {
        $message = __('Check the year.');
        $messages = ["$pastField.after_or_equal" => $message];

        foreach ($futureFields as $field) {
            $messages["$field.before_or_equal"] = $message;
        }

        return $messages;
    }
}

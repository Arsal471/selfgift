<?php

namespace App\Http\Controllers;

use App\Support\DailyReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReminderController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        /** @var array{time: string} $input */
        $input = $request->validate(['time' => ['required', 'date_format:H:i']]);

        $reminder = new DailyReminder($input['time']);

        if ($request->query('to') === 'google') {
            return redirect()->away($reminder->googleUrl());
        }

        return response($reminder->calendarFile(), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="selfgift-reminder.ics"',
        ]);
    }
}

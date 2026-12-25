<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * A daily calendar event, so a phone can remind someone while the app itself
 * cannot send notifications. It carries no personal detail.
 */
readonly class DailyReminder
{
    private const MINUTES = 10;

    private CarbonImmutable $start;

    /**
     * @param  string  $time  H:i
     */
    public function __construct(string $time)
    {
        $start = today()->toImmutable()->setTimeFromTimeString($time);

        $this->start = $start->isPast() ? $start->addDay() : $start;
    }

    public function calendarFile(): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Selfgift//Daily reminder//EN',
            'BEGIN:VEVENT',
            // Always the same, so adding it again with a new time replaces the old one.
            'UID:daily-reminder@selfgift',
            'SEQUENCE:'.now()->getTimestamp(),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            // No time zone: nine in the evening stays nine wherever the phone is.
            'DTSTART:'.$this->start->format('Ymd\THis'),
            'DURATION:PT'.self::MINUTES.'M',
            'RRULE:FREQ=DAILY',
            'SUMMARY:'.$this->escape($this->title()),
            'URL:'.route('dashboard'),
            'TRANSP:TRANSPARENT',
            'BEGIN:VALARM',
            'ACTION:DISPLAY',
            'TRIGGER:PT0M',
            'DESCRIPTION:'.$this->escape($this->title()),
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines)."\r\n";
    }

    public function googleUrl(): string
    {
        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $this->title(),
            'dates' => $this->start->format('Ymd\THis').'/'.$this->start->addMinutes(self::MINUTES)->format('Ymd\THis'),
            'recur' => 'RRULE:FREQ=DAILY',
        ]);
    }

    private function title(): string
    {
        return config('app.name').': '.__('What good did you do today?');
    }

    private function escape(string $text): string
    {
        return addcslashes($text, '\\;,');
    }
}

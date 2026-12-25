<?php

namespace App\Support;

use App\Models\FriendGift;
use App\Models\Gift;
use App\Models\Goal;
use App\Models\SpecialDay;
use App\Models\User;

/**
 * Everything a person wrote, to keep outside the app. Sealed notes are included.
 */
readonly class UserExport
{
    public function __construct(private User $user) {}

    /**
     * The gifts as a sheet. The mark at the start makes Excel read Urdu and emoji correctly.
     */
    public function csv(): string
    {
        /** @var resource $file */
        $file = fopen('php://temp', 'r+');

        fputcsv($file, [__('One line'), __('Done on'), __('Opens on'), __('Opened'), __('Type'), __('Value'), __('Category'), __('Special day')], escape: '');

        foreach ($this->gifts() as $gift) {
            fputcsv($file, array_map($this->plain(...), [
                $gift['note'], $gift['given_on'], $gift['for_date'], $gift['opened_at'] ?? '',
                $gift['type_label'], (string) $gift['value'], $gift['category'] ?? '', $gift['special_day'] ?? '',
            ]), escape: '');
        }

        rewind($file);

        return "\u{FEFF}".stream_get_contents($file);
    }

    public function json(): string
    {
        return json_encode([
            'app' => config('app.name'),
            'exported_at' => now()->toIso8601String(),
            'name' => $this->user->name,
            'email' => $this->user->email,
            'gifts' => $this->gifts(),
            'special_days' => $this->user->specialDays()->orderBy('date')->get()
                ->map(fn (SpecialDay $day) => ['name' => $day->name, 'date' => $day->date->toDateString()])->all(),
            'goals' => $this->user->goals()->with('category')->orderBy('starts_on')->get()
                ->map(fn (Goal $goal) => [
                    'name' => $goal->name, 'type' => $goal->type->value, 'target' => $goal->target, 'category' => $goal->category?->name,
                    'starts_on' => $goal->starts_on->toDateString(), 'ends_on' => $goal->ends_on->toDateString(),
                ])->all(),
            'friend_gifts' => $this->user->friendGifts()->orderBy('id')->get()
                ->map(fn (FriendGift $gift) => [
                    'friend_name' => $gift->friend_name, 'note' => $gift->note, 'opens_on' => $gift->opens_on->toDateString(),
                    'opened_at' => $gift->opened_at?->toDateTimeString(), 'link' => $gift->url(),
                ])->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<array{note: string, given_on: string, for_date: string, opened_at: string|null, type: string, type_label: string, value: int, category: string|null, special_day: string|null}>
     */
    private function gifts(): array
    {
        return array_values($this->user->gifts()->with(['category', 'specialDay'])->orderBy('given_on')->orderBy('id')->get()
            ->map(fn (Gift $gift) => [
                'note' => $gift->note,
                'given_on' => $gift->given_on->toDateString(),
                'for_date' => $gift->for_date->toDateString(),
                'opened_at' => $gift->opened_at?->toDateTimeString(),
                'type' => $gift->type->value,
                'type_label' => $gift->type->label(),
                'value' => $gift->value,
                'category' => $gift->category?->name,
                'special_day' => $gift->specialDay?->name,
            ])->all());
    }

    /**
     * A sheet runs text that starts like a formula, so mark it as text.
     */
    private function plain(string $text): string
    {
        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'".$text : $text;
    }
}

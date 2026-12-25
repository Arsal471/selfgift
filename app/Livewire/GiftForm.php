<?php

namespace App\Livewire;

use App\Models\Gift;
use App\Models\SpecialDay;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * The fields of a gift, shared by the form that seals one and the one that corrects it.
 */
abstract class GiftForm extends Component
{
    public string $note = '';

    public string $given_on = '';

    /** When it opens: "tomorrow", "date" or "day-{id}" for a special day. */
    public string $when = 'tomorrow';

    public string $for_date = '';

    public string $type = 'action';

    public string $value = '';

    public string $category = '';

    /**
     * @return Collection<int, SpecialDay>
     */
    #[Computed]
    public function specialDays(): Collection
    {
        return auth()->user()->specialDays()->upcoming()->get();
    }

    protected function fillFrom(Gift $gift): void
    {
        $this->note = $gift->note;
        $this->given_on = $gift->given_on->toDateString();
        $this->when = $gift->special_day_id !== null ? "day-{$gift->special_day_id}" : 'date';
        $this->for_date = $gift->for_date->toDateString();
        $this->type = $gift->type->value;
        $this->value = $gift->type->needsValue() ? (string) $gift->value : '';
        $this->category = $gift->category->name ?? '';
    }

    /**
     * @return array{note: string, given_on: string, for_date: string|null, special_day_id: string|null, type: string, value: string, category: string}
     *
     * @throws ValidationException
     */
    protected function giftInput(): array
    {
        if ($this->when === 'date' && $this->for_date === '') {
            throw ValidationException::withMessages(['for_date' => __('Pick a date.')]);
        }

        return [
            'note' => $this->note,
            'given_on' => $this->given_on,
            'for_date' => $this->when === 'date' ? $this->for_date : null,
            'special_day_id' => str_starts_with($this->when, 'day-') ? substr($this->when, 4) : null,
            'type' => $this->type,
            'value' => $this->value,
            'category' => $this->category,
        ];
    }
}

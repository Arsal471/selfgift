<?php

namespace Tests\Feature\Gifts;

use App\Models\Gift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GiftTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-25 09:00:00');
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_a_deed_is_sealed_for_tomorrow_by_default(): void
    {
        Livewire::test('pages::today')
            ->set('note', '  Walked for 30 minutes ')
            ->call('give')
            ->assertHasNoErrors()
            ->assertSet('note', '')
            ->assertSee('Opens tomorrow');

        $gift = $this->user->gifts()->sole();
        $this->assertSame('Walked for 30 minutes', $gift->note);
        $this->assertSame('2026-12-25', $gift->given_on->toDateString());
        $this->assertSame('2026-12-26', $gift->for_date->toDateString());
        $this->assertNull($gift->opened_at);
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_gifts_are_refused(array $input, string $field): void
    {
        Livewire::test('pages::today')
            ->set(['note' => 'Read a book', 'when' => 'date', 'for_date' => '2026-12-28', ...$input])
            ->call('give')
            ->assertHasErrors($field);

        $this->assertDatabaseCount('gifts', 0);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'blank note' => [['note' => '   '], 'note'],
            'long note' => [['note' => str_repeat('a', 161)], 'note'],
            'given in the future' => [['given_on' => '2026-12-26', 'for_date' => '2026-12-28'], 'given_on'],
            'same day' => [['for_date' => '2026-12-25'], 'for_date'],
            'already passed' => [['given_on' => '2026-12-20', 'for_date' => '2026-12-22'], 'for_date'],
            'not a date' => [['for_date' => 'soon'], 'for_date'],
            'no date' => [['for_date' => ''], 'for_date'],
            'year typed as 26' => [['given_on' => '0026-12-25'], 'given_on'],
            'year too far' => [['for_date' => '2926-12-28'], 'for_date'],
        ];
    }

    public function test_again_repeats_the_deed_for_tomorrow(): void
    {
        $old = Gift::factory()->for($this->user)->create([
            'note' => 'Prayed on time', 'given_on' => '2026-12-20', 'for_date' => '2026-12-24',
        ]);

        Livewire::test('pages::today')->call('again', $old->id);

        $new = $this->user->gifts()->latest('id')->first();
        $this->assertDatabaseCount('gifts', 2);
        $this->assertSame('Prayed on time', $new->note);
        $this->assertSame('2026-12-25', $new->given_on->toDateString());
        $this->assertSame('2026-12-26', $new->for_date->toDateString());
    }

    public function test_a_gift_moves_from_sealed_to_opened_when_its_day_comes(): void
    {
        $gift = Gift::factory()->for($this->user)->create();

        Livewire::test('pages::today')
            ->assertDontSeeHtml('data-test="open-gift"')
            ->call('open', $gift->id)
            ->assertHasErrors('gift');
        $this->assertNull($gift->fresh()->opened_at);

        $this->travelTo('2026-12-26 07:00:00');
        Livewire::test('pages::today')
            ->assertSeeHtml('data-test="open-gift"')
            ->call('open', $gift->id)
            ->assertHasNoErrors()
            ->assertDontSeeHtml('data-test="open-gift"')
            ->assertSee('From you, 25 Dec');

        $this->travelTo('2026-12-26 08:00:00');
        Livewire::test('pages::today')->call('open', $gift->id);
        $this->assertSame('2026-12-26 07:00:00', $gift->fresh()->opened_at->toDateTimeString());

        $this->travelTo('2026-12-27 07:00:00');
        Livewire::test('pages::today')->assertDontSeeHtml('data-test="arrivals"')->assertSeeHtml('data-test="recent"');
    }

    public function test_the_note_of_an_unopened_gift_is_nowhere_on_the_page(): void
    {
        Gift::factory()->for($this->user)->arrived()->create(['note' => 'Surprise deed']);

        $this->get('/today')->assertSee('data-test="open-gift"', false)->assertDontSee('Surprise deed');
    }

    public function test_a_sealed_gift_can_be_corrected(): void
    {
        $gift = Gift::factory()->for($this->user)->create(['note' => 'Tpyo']);

        Livewire::test('pages::gift-editor')
            ->dispatch('edit-gift', id: $gift->id)
            ->assertSet('note', 'Tpyo')->assertSet('when', 'date')
            ->set(['note' => 'Typo', 'for_date' => '2027-01-05', 'type' => 'points', 'value' => '20'])
            ->call('save')->assertHasNoErrors()->assertDispatched('gift-changed');

        $gift->refresh();
        $this->assertSame(['Typo', '2027-01-05', 20], [$gift->note, $gift->for_date->toDateString(), $gift->value]);
    }

    public function test_a_gift_that_came_keeps_its_day_when_corrected(): void
    {
        $gift = Gift::factory()->for($this->user)->arrived()->create();

        $editor = Livewire::test('pages::gift-editor')->dispatch('edit-gift', id: $gift->id)
            ->set(['note' => 'Better words', 'when' => 'date', 'for_date' => '2027-03-01'])
            ->call('save')->assertHasNoErrors();
        $this->assertSame(['Better words', '2026-12-25'], [$gift->fresh()->note, $gift->fresh()->for_date->toDateString()]);

        $editor->dispatch('edit-gift', id: $gift->id)->set('given_on', '2026-12-25')->call('save')->assertHasErrors('given_on');
    }

    public function test_an_old_error_leaves_after_the_gift_is_sealed(): void
    {
        Livewire::test('pages::today')->call('give')->assertHasErrors('note')
            ->set('note', 'Read a book')->call('give')->assertHasNoErrors();
    }

    public function test_a_gift_can_be_removed(): void
    {
        $gift = Gift::factory()->for($this->user)->create();
        $other = Gift::factory()->for($this->user)->create();

        Livewire::test('pages::gift-editor')->dispatch('ask-delete-gift', id: $gift->id)->call('delete');

        $this->assertModelMissing($gift);
        $this->assertModelExists($other);
    }

    public function test_repeating_marks_the_deed_as_given_today(): void
    {
        Gift::factory()->for($this->user)->create(['note' => 'Walk', 'given_on' => '2026-12-20', 'for_date' => '2026-12-21'])
            ->forceFill(['opened_at' => '2026-12-21 08:00:00'])->save();

        $page = Livewire::test('pages::today')->assertDontSee('Given today');
        $page->call('again', $this->user->gifts()->first()->id)->assertSee('Given today')->assertSee('Gifts given today: 1');
    }

    public function test_an_unopened_gift_keeps_waiting(): void
    {
        Gift::factory()->for($this->user)->create(['given_on' => '2026-12-01', 'for_date' => '2026-12-02']);

        Livewire::test('pages::today')->assertSeeHtml('data-test="open-gift"');
    }

    public function test_sealed_gifts_show_a_countdown_without_the_note(): void
    {
        Gift::factory()->for($this->user)->create(['note' => 'Hidden deed', 'for_date' => '2026-12-31']);
        Gift::factory()->for($this->user)->count(3)->sequence(
            ['note' => 'One'], ['note' => 'Two'], ['note' => 'Three'],
        )->create();

        Livewire::test('pages::today')->assertSee('6 days left')->assertDontSee('Hidden deed');
    }

    public function test_default_dates_roll_over_when_the_page_stays_open_past_midnight(): void
    {
        $page = Livewire::test('pages::today');

        $this->travelTo('2026-12-26 00:05:00');
        $page->set('note', 'Slept on time')->call('give')->assertHasNoErrors();

        $this->assertSame('2026-12-27', $this->user->gifts()->sole()->for_date->toDateString());
    }

    public function test_another_users_gifts_are_out_of_reach(): void
    {
        $theirs = Gift::factory()->arrived()->create(['note' => 'Someone elses secret']);

        Livewire::test('pages::today')->assertDontSee('Someone elses secret')->assertDontSeeHtml('data-test="open-gift"');

        Livewire::test('pages::today')->call('open', $theirs->id)->assertNotFound();
        Livewire::test('pages::today')->call('again', $theirs->id)->assertNotFound();

        Livewire::test('pages::gift-editor')->dispatch('edit-gift', id: $theirs->id)->assertNotFound();
        Livewire::test('pages::gift-editor')->dispatch('ask-delete-gift', id: $theirs->id)->assertNotFound();

        $this->assertNull($theirs->fresh()->opened_at);
        $this->assertDatabaseCount('gifts', 1);
    }
}

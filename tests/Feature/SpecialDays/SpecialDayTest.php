<?php

namespace Tests\Feature\SpecialDays;

use App\Models\Gift;
use App\Models\SpecialDay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SpecialDayTest extends TestCase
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

    public function test_a_day_is_added_with_a_countdown(): void
    {
        Livewire::test('pages::days')
            ->set(['name' => ' Final exam ', 'date' => '2027-01-04'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertSeeInOrder(['10', 'days left', 'Final exam']);

        $this->assertSame('Final exam', $this->user->specialDays()->sole()->name);
    }

    public function test_a_day_needs_a_name_and_a_later_date(): void
    {
        Livewire::test('pages::days')->set(['name' => ' ', 'date' => '2026-12-25'])
            ->call('save')->assertHasErrors(['name', 'date']);

        $this->assertDatabaseCount('special_days', 0);
    }

    public function test_gifts_collect_on_a_day_and_open_when_it_comes(): void
    {
        $day = SpecialDay::factory()->for($this->user)->create(['name' => 'Birthday', 'date' => '2027-01-10']);

        Livewire::test('pages::today')
            ->set(['note' => 'Saved for cake', 'when' => "day-{$day->id}"])
            ->call('give')
            ->assertHasNoErrors()
            ->assertSee('Birthday');

        $gift = $this->user->gifts()->sole();
        $this->assertSame('2027-01-10', $gift->for_date->toDateString());
        $this->assertSame($day->id, $gift->special_day_id);
        Livewire::test('pages::days')->assertSee('Gifts waiting: 1');

        $this->travelTo('2027-01-10 07:00:00');
        Livewire::test('pages::today')->assertSeeHtml('data-test="open-gift"')->assertSee('For Birthday');
    }

    public function test_moving_a_day_moves_its_gifts(): void
    {
        $day = SpecialDay::factory()->for($this->user)->create(['date' => '2027-01-10']);
        $gift = Gift::factory()->for($this->user)->create(['special_day_id' => $day->id, 'for_date' => '2027-01-10']);
        $other = Gift::factory()->for($this->user)->create(['for_date' => '2027-01-10']);

        Livewire::test('pages::days')->call('edit', $day->id)->set('date', '2027-02-01')->call('save')->assertHasNoErrors();

        $this->assertSame('2027-02-01', $gift->fresh()->for_date->toDateString());
        $this->assertSame('2027-01-10', $other->fresh()->for_date->toDateString());
    }

    public function test_a_day_that_came_can_be_renamed_but_not_moved(): void
    {
        $day = SpecialDay::factory()->for($this->user)->create(['date' => '2026-12-25']);

        Livewire::test('pages::days')->call('edit', $day->id)
            ->set(['name' => 'My defense', 'date' => '2027-03-01'])->call('save')->assertHasNoErrors();

        $this->assertSame('My defense', $day->fresh()->name);
        $this->assertSame('2026-12-25', $day->fresh()->date->toDateString());
    }

    public function test_removing_a_day_keeps_its_gifts(): void
    {
        $day = SpecialDay::factory()->for($this->user)->create(['date' => '2027-01-10']);
        $gift = Gift::factory()->for($this->user)->create(['special_day_id' => $day->id, 'for_date' => '2027-01-10']);

        Livewire::test('pages::days')->call('delete', $day->id);

        $this->assertDatabaseCount('special_days', 0);
        $this->assertNull($gift->fresh()->special_day_id);
        $this->assertSame('2027-01-10', $gift->fresh()->for_date->toDateString());
    }

    public function test_another_users_days_are_out_of_reach(): void
    {
        $theirs = SpecialDay::factory()->create(['name' => 'Their wedding']);

        Livewire::test('pages::days')->assertDontSee('Their wedding');
        Livewire::test('pages::days')->call('edit', $theirs->id)->assertNotFound();
        Livewire::test('pages::days')->call('delete', $theirs->id)->assertNotFound();
        Livewire::test('pages::today')->set(['note' => 'Hi', 'when' => "day-{$theirs->id}"])
            ->call('give')->assertHasErrors('special_day_id');

        $this->assertDatabaseCount('special_days', 1);
        $this->assertDatabaseCount('gifts', 0);
    }

    public function test_guests_are_sent_to_login(): void
    {
        auth()->logout();
        $this->get('/days')->assertRedirect('/login');
    }

    public function test_today_names_the_special_day_when_it_comes(): void
    {
        $this->user->specialDays()->create(['name' => 'Exam', 'date' => today()->addDay()]);

        $this->actingAs($this->user)->get('/today')->assertDontSee('Today is Exam');
        $this->travel(1)->days();
        $this->get('/today')->assertSee('Today is Exam');
    }
}

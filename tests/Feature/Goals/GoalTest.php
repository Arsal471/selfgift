<?php

namespace Tests\Feature\Goals;

use App\Enums\RewardType;
use App\Models\Gift;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GoalTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 09:00:00');
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_types_are_optional_and_default_to_a_deed_worth_one(): void
    {
        Livewire::test('pages::today')->set(['note' => 'Brushed', 'value' => '50'])->call('give')->assertHasNoErrors();

        $gift = $this->user->gifts()->sole();
        $this->assertSame([RewardType::Action, 1, null], [$gift->type, $gift->value, $gift->category_id]);
    }

    public function test_points_carry_a_value_and_category_and_repeat_with_them(): void
    {
        $page = Livewire::test('pages::today')
            ->set(['note' => 'Laravel', 'type' => 'points', 'value' => '10', 'category' => ' Study '])
            ->call('give')->assertHasNoErrors()->assertSet('type', 'action');
        $page->set(['note' => 'Book', 'type' => 'points', 'value' => '5', 'category' => 'study'])->call('give');
        $page->call('again', $this->user->gifts()->first()->id);

        $this->assertSame([10, 5, 10], $this->user->gifts()->orderBy('id')->pluck('value')->all());
        $this->assertSame('Study', $this->user->categories()->sole()->name);
        $this->assertSame(3, $this->user->gifts()->whereNotNull('category_id')->count());
    }

    public function test_points_need_a_whole_number(): void
    {
        foreach (['', '0', '-5', '2.5', 'ten'] as $value) {
            Livewire::test('pages::today')->set(['note' => 'x', 'type' => 'points', 'value' => $value])->call('give')->assertHasErrors('value');
        }
        Livewire::test('pages::today')->set(['note' => 'x', 'type' => 'gold'])->call('give')->assertHasErrors('type');

        $this->assertDatabaseCount('gifts', 0);
    }

    public function test_a_treat_is_worth_nothing(): void
    {
        Livewire::test('pages::today')->set(['note' => 'Biryani', 'type' => 'treat'])->call('give')->assertHasNoErrors();

        $this->assertSame(0, $this->user->gifts()->sole()->value);
    }

    public function test_a_goal_counts_only_its_own_type_category_and_dates(): void
    {
        $study = $this->user->categories()->create(['name' => 'Study']);
        $goal = Goal::factory()->for($this->user)->create(['category_id' => $study->id, 'starts_on' => '2026-12-01', 'ends_on' => '2027-02-28']);
        $give = fn (array $with) => Gift::factory()->for($this->user)->create(['type' => 'points', 'value' => 80, 'category_id' => $study->id, 'given_on' => '2026-12-10', ...$with]);

        $give([]);
        $give(['type' => 'money']);
        $give(['category_id' => null]);
        $give(['given_on' => '2026-11-30']);
        Gift::factory()->create(['type' => 'points', 'value' => 80, 'given_on' => '2026-12-10']);

        $this->assertSame(80, $goal->pace()->achieved);
        Livewire::test('pages::goals')->assertSee('You are ahead. At this pace you finish 8 days early.')->assertSee('80 points / 300 points');
    }

    public function test_a_goal_is_saved_changed_and_removed(): void
    {
        Livewire::test('pages::goals')
            ->set(['name' => 'Save up', 'type' => 'money', 'target' => '6000', 'category' => 'Savings', 'starts_on' => '2026-12-23', 'ends_on' => '2027-01-21'])
            ->call('save')->assertHasNoErrors()->assertSee('It starts today. Rs 200 a day will do.');

        $goal = $this->user->goals()->sole();
        Livewire::test('pages::goals')->call('edit', $goal->id)->assertSet('category', 'Savings')
            ->set(['target' => '3000', 'category' => ''])->call('save')->assertHasNoErrors();
        $this->assertSame([3000, null], [$goal->fresh()->target, $goal->fresh()->category_id]);

        Livewire::test('pages::goals')->call('delete', $goal->id);
        $this->assertDatabaseCount('goals', 0);
    }

    public function test_a_year_typed_as_two_digits_is_refused(): void
    {
        Livewire::test('pages::goals')
            ->set(['name' => 'Walk', 'target' => '10', 'starts_on' => '0026-12-23', 'ends_on' => '2027-01-21'])
            ->call('save')->assertHasErrors('starts_on');
    }

    public function test_slow_goals_speak_in_weeks(): void
    {
        $goal = Goal::factory()->for($this->user)->create(['type' => 'action', 'target' => 13, 'starts_on' => '2026-12-23', 'ends_on' => '2027-03-22']);

        $this->assertSame('It starts today. 2 deeds a week will do.', $goal->message($goal->pace()));
    }

    public function test_a_category_nobody_uses_is_not_suggested(): void
    {
        $this->user->categories()->create(['name' => 'Stduy']);
        Gift::factory()->for($this->user)->create(['category_id' => $this->user->categories()->create(['name' => 'Study'])->id]);

        $this->assertSame(['Study'], $this->user->categories()->inUse()->pluck('name')->all());
    }

    public function test_bad_goals_are_refused(): void
    {
        Livewire::test('pages::goals')
            ->set(['name' => '', 'type' => 'treat', 'target' => '0', 'starts_on' => '2026-12-23', 'ends_on' => '2026-12-23'])
            ->call('save')->assertHasErrors(['name', 'type', 'target', 'ends_on']);

        $this->assertDatabaseCount('goals', 0);
    }

    public function test_another_users_goals_are_out_of_reach(): void
    {
        $theirs = Goal::factory()->create(['name' => 'Their goal']);

        Livewire::test('pages::goals')->assertDontSee('Their goal');
        Livewire::test('pages::goals')->call('edit', $theirs->id)->assertNotFound();
        Livewire::test('pages::goals')->call('delete', $theirs->id)->assertNotFound();
        $this->assertDatabaseCount('goals', 1);
    }
}

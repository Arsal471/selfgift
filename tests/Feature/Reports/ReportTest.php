<?php

namespace Tests\Feature\Reports;

use App\Enums\ReportPeriod;
use App\Enums\RewardType;
use App\Models\Gift;
use App\Models\Goal;
use App\Models\User;
use App\Support\GiftReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-25 09:00:00'); // a Friday
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /**
     * @param  array<string, mixed>  $with
     */
    private function points(string $givenOn, int $value, array $with = []): Gift
    {
        return Gift::factory()->for($this->user)->create(['type' => 'points', 'value' => $value, 'given_on' => $givenOn, 'for_date' => '2027-06-01', ...$with]);
    }

    public function test_totals_fall_in_the_right_week_month_and_year(): void
    {
        $this->points('2026-12-21', 10); // Monday of this week
        $this->points('2026-12-20', 5);  // Sunday before
        $this->points('2026-11-30', 7);
        $this->points('2025-12-31', 3);
        $this->points('2026-12-22', 99, ['type' => 'money']);
        Gift::factory()->create(['type' => 'points', 'value' => 50, 'given_on' => '2026-12-22']);

        $values = fn (ReportPeriod $p) => array_column((new GiftReport($this->user, $p, RewardType::Points))->bars, 'value');

        $this->assertSame([0, 0, 0, 0, 7, 0, 5, 10], $values(ReportPeriod::Week));
        $this->assertSame([0, 0, 0, 0, 7, 15], $values(ReportPeriod::Month));
        $this->assertSame([0, 0, 3, 22], $values(ReportPeriod::Year));
    }

    public function test_a_goal_adds_an_even_target_only_inside_its_dates(): void
    {
        // 10 days, 100 points: Wed 16 Dec to Fri 25 Dec.
        $goal = Goal::factory()->for($this->user)->create(['target' => 100, 'starts_on' => '2026-12-16', 'ends_on' => '2026-12-25']);
        $this->points('2026-12-15', 40);
        $this->points('2026-12-16', 20);

        $report = new GiftReport($this->user, ReportPeriod::Week, RewardType::Points, $goal);

        $this->assertSame([null, 50.0, 50.0], array_slice(array_column($report->bars, 'target'), -3));
        $this->assertSame(20, $report->total);
    }

    public function test_the_page_shows_categories_and_treats(): void
    {
        $study = $this->user->categories()->create(['name' => 'Study']);
        $this->points('2026-12-24', 30, ['category_id' => $study->id]);
        $this->points('2026-12-24', 10);
        $this->points('2026-12-24', 0, ['type' => 'treat']);

        Livewire::test('pages::reports', ['show' => 'points'])
            ->assertSee('This week you gave your future self 40 points.')
            ->assertSeeInOrder(['Study', '30 points (75%)', 'No category', '10 points (25%)'])
            ->assertSee('you gave 2 gifts and took 1 treats');
    }

    public function test_treats_are_counted(): void
    {
        $this->points('2026-12-24', 0, ['type' => 'treat']);
        $this->points('2026-12-22', 0, ['type' => 'treat']);

        Livewire::test('pages::reports')->set('show', 'treat')->assertSee('This week you took 2 treats for yourself.');
    }

    public function test_older_weeks_are_one_tap_away(): void
    {
        $this->points('2026-10-01', 12);
        $this->points('2026-12-24', 30);

        Livewire::test('pages::reports')->set('show', 'points')->assertSee('This week you gave your future self 30 points.')
            ->call('older')->assertSee('From 7 Sep 2026 to 1 Nov 2026 you gave your future self 12 points.')
            ->call('newer')->assertSee('This week')
            ->call('older')->set('period', 'month')->assertSet('back', 0);

        foreach (['-4', '99999', 'x'] as $back) {
            $this->get("/reports?show=points&back=$back")->assertOk();
        }
    }

    public function test_today_explains_the_pace_mark_once_even_after_a_finished_goal(): void
    {
        foreach ([1, 1000, 2000] as $target) {
            Goal::factory()->for($this->user)->create(['type' => 'points', 'target' => $target, 'starts_on' => '2026-12-16', 'ends_on' => '2026-12-30']);
        }
        $this->points('2026-12-20', 5);

        $this->assertSame(1, substr_count($this->get('/today')->assertOk()->getContent(), 'where an even pace would be today'));
    }

    public function test_odd_filters_fall_back_and_never_show_another_users_goal(): void
    {
        $theirs = Goal::factory()->create(['name' => 'Their goal']);

        $this->get("/reports?period=decade&show=goal-{$theirs->id}")->assertOk()->assertDontSee('Their goal');
        $this->get('/reports?show=treat')->assertOk();
    }

    public function test_the_timeline_shows_opened_notes_and_hides_wrapped_ones(): void
    {
        $opened = Gift::factory()->for($this->user)->create(['note' => 'Opened deed', 'given_on' => '2026-12-20', 'for_date' => '2026-12-24']);
        $opened->forceFill(['opened_at' => now()])->save();
        Gift::factory()->for($this->user)->arrived()->create(['note' => 'Wrapped deed']);
        Gift::factory()->for($this->user)->create(['note' => 'Future deed']);
        Gift::factory()->arrived()->create(['note' => 'Their deed', 'opened_at' => now()]);

        $this->get('/timeline')->assertOk()
            ->assertSee('The you of 24 Dec 2026')->assertSee('Opened deed')->assertSee('From the you of 20 Dec')
            ->assertSee('Still wrapped')->assertSee('for the days ahead: 1')
            ->assertDontSee('Wrapped deed')->assertDontSee('Future deed')->assertDontSee('Their deed');
    }
}

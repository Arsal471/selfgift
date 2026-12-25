<?php

namespace Tests\Feature\Settings;

use App\Models\Gift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReminderAndDataTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-25 20:00:00');
        $this->user = User::factory()->create(['name' => 'Owner']);
    }

    public function test_the_calendar_file_repeats_every_day_at_the_chosen_time(): void
    {
        $file = $this->actingAs($this->user)->get('/settings/reminder/file?time=21:30')->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();

        $this->assertStringContainsString("DTSTART:20261225T213000\r\n", $file);
        $this->assertStringContainsString("RRULE:FREQ=DAILY\r\n", $file);
        $this->assertStringContainsString('BEGIN:VALARM', $file);
        $this->assertStringNotContainsString('Owner', $file);

        // A time that has passed today starts tomorrow.
        $this->assertStringContainsString('DTSTART:20261226T080000', $this->get('/settings/reminder/file?time=08:00')->getContent());
        $this->get('/settings/reminder/file?time=soon')->assertSessionHasErrors('time');
    }

    public function test_the_google_button_opens_google_with_the_chosen_time(): void
    {
        $url = $this->actingAs($this->user)->get('/settings/reminder/file?time=22:15&to=google')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://calendar.google.com/calendar/render?', (string) $url);
        $this->assertStringContainsString('dates=20261225T221500%2F20261225T222500', (string) $url);
        $this->assertStringNotContainsString('Owner', (string) $url);
        $this->get('/settings/reminder')->assertOk();
    }

    public function test_the_download_has_only_the_persons_own_writing(): void
    {
        Gift::factory()->for($this->user)->create(['note' => 'Chai banayi ☕']);
        Gift::factory()->for($this->user)->create(['note' => '=1+1']);
        Gift::factory()->create(['note' => 'Not mine']);
        $this->user->specialDays()->create(['name' => 'Exam', 'date' => '2027-01-03']);
        $this->user->friendGifts()->make(['friend_name' => 'Ali', 'note' => 'Dua', 'opens_on' => '2026-12-30'])->forceFill(['token' => 'abc'])->save();

        $csv = $this->actingAs($this->user)->get('/settings/data/csv')->assertOk()->assertDownload('selfgift-2026-12-25.csv')->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}", $csv);
        $this->assertStringContainsString('Chai banayi ☕', $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringNotContainsString('Not mine', $csv);

        $json = json_decode($this->get('/settings/data/json')->assertOk()->streamedContent(), true);
        $this->assertSame(['Chai banayi ☕', '=1+1'], array_column($json['gifts'], 'note'));
        $this->assertSame(['Exam', 'Ali'], [$json['special_days'][0]['name'], $json['friend_gifts'][0]['friend_name']]);
        $this->get('/settings/data/xml')->assertNotFound();
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        foreach (['/settings/reminder', '/settings/reminder/file?time=21:00', '/settings/data', '/settings/data/json'] as $page) {
            $this->get($page)->assertRedirect('/login');
        }
    }

    public function test_the_timeline_finds_opened_gifts_only(): void
    {
        $opened = fn (array $data) => Gift::factory()->for($this->user)->arrived()->create($data)->forceFill(['opened_at' => now()])->save();
        $opened(['note' => 'Morning walk']);
        $opened(['note' => 'Saved 100%']);
        $opened(['note' => 'Read', 'category_id' => $this->user->categories()->create(['name' => 'Study'])->id]);
        Gift::factory()->for($this->user)->arrived()->create(['note' => 'Secret walk']);

        $page = Livewire::actingAs($this->user)->test('pages::timeline');
        $page->set('search', 'WALK')->assertSee('Morning walk')->assertDontSee('Saved')->assertDontSee('Still wrapped');
        $page->set('search', '%')->assertSee('Saved 100%')->assertDontSee('Morning walk');
        $page->set('search', 'stud')->assertSee('Read')->assertDontSee('Morning walk');
        $page->set('search', 'Secret')->assertSee('Nothing found');
        $this->get('/timeline?q[]=x')->assertOk();
    }
}

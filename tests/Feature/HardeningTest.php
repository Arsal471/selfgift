<?php

namespace Tests\Feature;

use App\Models\FriendGift;
use App\Models\Gift;
use App\Models\Goal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * What the audit of 1 January 2027 found.
 */
class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_names_that_mysql_finds_alike_are_separate_categories(): void
    {
        $this->actingAs($user = User::factory()->create());

        foreach (['💪', '📚', 'Cafe', 'Café', 'CAFE', 'صحت'] as $category) {
            Livewire::test('pages::today')->set(['note' => 'x', 'category' => $category])->call('give')->assertHasNoErrors();
        }

        $this->assertSame(['Cafe', 'Café', 'صحت', '💪', '📚'], $user->categories()->pluck('name')->sort(SORT_STRING)->values()->all());
    }

    public function test_search_finds_a_category_in_any_case(): void
    {
        $this->actingAs($user = User::factory()->create());
        Gift::factory()->for($user)->arrived()->create(['note' => 'Read', 'category_id' => $user->categories()->create(['name' => 'Study'])->id])
            ->forceFill(['opened_at' => now()])->save();

        Livewire::test('pages::timeline')->set('search', 'sTUDY')->assertSee('Read');
    }

    public function test_a_new_password_signs_out_other_devices(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/today')->assertOk();

        // Another device changes the password.
        User::query()->find($user->id)->update(['password' => 'another-password']);
        $this->app['auth']->forgetGuards();

        $this->get('/today')->assertRedirect('/login');
    }

    public function test_an_ended_goal_can_be_renamed_but_not_end_on_another_past_day(): void
    {
        $this->travelTo('2027-01-10 09:00:00');
        $this->actingAs($user = User::factory()->create());
        $goal = Goal::factory()->for($user)->create(['starts_on' => '2026-12-01', 'ends_on' => '2026-12-31']);

        Livewire::test('pages::goals')->call('edit', $goal->id)->set('name', 'December')->call('save')->assertHasNoErrors();
        $this->assertSame('December', $goal->refresh()->name);

        Livewire::test('pages::goals')->call('edit', $goal->id)->set('ends_on', '2027-01-05')->call('save')->assertHasErrors('ends_on');
    }

    public function test_gifts_open_at_midnight_where_the_person_is(): void
    {
        $user = User::factory()->create(['timezone' => 'America/New_York']);
        $gift = Gift::factory()->for($user)->create(['given_on' => '2026-12-31', 'for_date' => '2027-01-01']);

        $this->travelTo('2027-01-01 04:59:00 UTC'); // Already 1 January in Karachi.
        $this->actingAs($user)->get('/today')->assertOk()->assertSee('31 Dec')->assertDontSee('data-test="open-gift"', false);

        $this->travelTo('2027-01-01 05:00:00 UTC');
        $this->actingAs($user)->get('/today')->assertOk()->assertSee('data-test="open-gift"', false);
        $this->assertNull($gift->refresh()->opened_at);
    }

    public function test_a_friend_opens_by_the_makers_day(): void
    {
        $user = User::factory()->create(['timezone' => 'America/New_York']);
        $gift = new FriendGift(['friend_name' => 'Bilal', 'note' => 'Good luck', 'opens_on' => '2027-01-02']);
        $user->friendGifts()->save($gift->forceFill(['token' => 'abc']));

        $this->travelTo('2027-01-02 04:00:00 UTC');
        $this->get('/g/abc')->assertSee('Opens tomorrow');
        Livewire::test('pages::friend-gift', ['token' => 'abc'])->call('open')->assertHasErrors('gift');

        $this->travelTo('2027-01-02 05:00:00 UTC');
        Livewire::test('pages::friend-gift', ['token' => 'abc'])->call('open')->assertSee('Good luck');
        $this->assertStringStartsWith('2027-01-02 00:00', DB::table('friend_gifts')->value('opened_at'));
    }

    public function test_sign_ups_from_one_address_are_limited(): void
    {
        foreach (range(1, 20) as $i) {
            $this->post(route('register.store'), ['email' => 'bad'])->assertRedirect();
        }

        $this->post(route('register.store'), ['email' => 'bad'])->assertTooManyRequests();
        $this->get(route('login'))->assertOk();
    }

    public function test_forgot_password_does_not_tell_who_has_an_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->postJson(route('password.email'), ['email' => $user->email])->assertOk()->json();
        $unknown = $this->postJson(route('password.email'), ['email' => 'nobody@example.com'])->assertOk()->json();

        $this->assertSame($known, $unknown);
    }

    public function test_pages_carry_security_headers(): void
    {
        $this->get('/')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
    }

    public function test_links_use_https_only_behind_a_trusted_proxy(): void
    {
        $proxy = ['X-Forwarded-Proto' => 'https'];

        $this->get('/login', $proxy)->assertDontSee('action="https://', false);
        config(['trustedproxy.proxies' => '*']);
        $this->get('/login', $proxy)->assertSee('action="https://', false);
    }

    public function test_the_log_has_no_private_values_after_a_database_error(): void
    {
        $file = storage_path('logs/hardening-test.log');
        config(['logging.default' => 'single', 'logging.channels.single.path' => $file]);
        Route::get('/broken', fn () => DB::select('select * from nowhere where note = ?', ['private words']));

        $this->get('/broken')->assertServerError();

        $log = (string) file_get_contents($file);
        unlink($file);
        $this->assertStringContainsString('select * from nowhere where note = ?', $log);
        $this->assertStringNotContainsString('private words', $log);
    }

    public function test_the_seeder_adds_nobody_on_a_live_server(): void
    {
        $this->app['env'] = 'production';
        (new DatabaseSeeder)->run();
        $this->assertDatabaseCount('users', 0);
    }
}

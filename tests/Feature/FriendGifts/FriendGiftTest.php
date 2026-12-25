<?php

namespace Tests\Feature\FriendGifts;

use App\Actions\FriendGifts\SaveFriendGift;
use App\Models\FriendGift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FriendGiftTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-25 09:00:00');
        $this->user = User::factory()->create(['name' => 'Sender']);
    }

    private function gift(string $opensOn = '2026-12-27'): FriendGift
    {
        return app(SaveFriendGift::class)->handle($this->user, ['friend_name' => 'Ali', 'note' => 'Secret dua', 'opens_on' => $opensOn]);
    }

    public function test_a_gift_is_made_with_a_private_link(): void
    {
        $this->actingAs($this->user);

        Livewire::test('pages::friends')->set(['friend_name' => 'Ali', 'note' => 'Secret dua'])
            ->call('give')->assertHasNoErrors()->assertSee('/g/');

        $gift = $this->user->friendGifts()->sole();
        $this->assertSame(32, strlen($gift->token));
        $this->assertSame('2026-12-26', $gift->opens_on->toDateString());
    }

    public function test_bad_input_is_refused(): void
    {
        $this->actingAs($this->user);

        Livewire::test('pages::friends')->set(['friend_name' => ' ', 'note' => '', 'opens_on' => '2026-12-24'])
            ->call('give')->assertHasErrors(['friend_name', 'note', 'opens_on']);
    }

    public function test_the_note_stays_out_of_the_page_until_a_guest_opens_it(): void
    {
        $gift = $this->gift();

        $this->get($gift->url())->assertOk()->assertSee('2 days left')->assertSee('Sender')->assertDontSee('Secret dua');
        Livewire::test('pages::friend-gift', ['token' => $gift->token])->call('open')->assertHasErrors('gift')->assertDontSee('Secret dua');

        $this->travelTo('2026-12-27 08:00:00');
        $this->get($gift->url())->assertDontSee('Secret dua'); // a link preview does not open it
        $this->assertNull($gift->fresh()->opened_at);

        Livewire::test('pages::friend-gift', ['token' => $gift->token])->call('open')->assertSee('Secret dua');
        $this->assertNotNull($gift->fresh()->opened_at);
        $this->get($gift->url())->assertSee('Secret dua');
    }

    public function test_a_removed_or_wrong_link_is_not_found(): void
    {
        $gift = $this->gift();
        $this->actingAs($this->user);
        Livewire::test('pages::friends')->call('delete', $gift->id);

        $this->get($gift->url())->assertNotFound();
        $this->get('/g/nope')->assertNotFound();
    }

    public function test_another_user_cannot_see_or_remove_it(): void
    {
        $gift = $this->gift();
        $this->actingAs(User::factory()->create());

        Livewire::test('pages::friends')->assertDontSee('Secret dua');
        Livewire::test('pages::friends')->call('delete', $gift->id)->assertNotFound();
        $this->assertDatabaseCount('friend_gifts', 1);
    }

    public function test_an_old_error_leaves_after_the_gift_is_sealed(): void
    {
        Livewire::actingAs(User::factory()->create())->test('pages::friends')
            ->call('give')->assertHasErrors('note')
            ->set(['friend_name' => 'Friend', 'note' => 'Dua'])->call('give')->assertHasNoErrors();
    }

    public function test_a_gift_can_be_corrected_until_it_is_opened(): void
    {
        $gift = $this->gift('2026-12-25');
        $token = $gift->token;
        $this->actingAs($this->user);
        $this->travelTo('2026-12-26 09:00:00');

        $editor = Livewire::test('pages::friend-gift-editor')->dispatch('edit-friend-gift', id: $gift->id)
            ->assertSet('note', 'Secret dua')->set('note', 'Better dua')->call('save')->assertHasNoErrors();
        $this->assertSame(['Better dua', $token], [$gift->fresh()->note, $gift->fresh()->token]);

        $editor->set('opens_on', '2026-12-24')->call('save')->assertHasErrors('opens_on');

        $gift->forceFill(['opened_at' => now()])->save();
        $editor->set(['opens_on' => '2026-12-25', 'note' => 'Too late'])->call('save')->assertHasErrors('gift');
        $this->assertSame('Better dua', $gift->fresh()->note);
    }

    public function test_someone_elses_gift_cannot_be_corrected(): void
    {
        $gift = $this->gift();

        Livewire::actingAs(User::factory()->create())->test('pages::friend-gift-editor')
            ->dispatch('edit-friend-gift', id: $gift->id)->assertNotFound();
    }
}

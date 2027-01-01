<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Support\Cartoon;
use App\Support\CartoonArt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = User::factory()->create(['name' => 'Sana Khan']);
        $this->actingAs($this->user);
    }

    public function test_every_account_starts_with_a_cartoon(): void
    {
        $this->get('/today')->assertOk()->assertSee($this->user->avatarUrl())->assertSee($this->user->cartoonUrl('wave'))->assertSee('Make it you')->assertSee('Hi, Sana!');
        $this->get('/settings/avatar')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

        foreach (CartoonArt::POSES as $pose) {
            $this->get("/settings/cartoon/{$pose}")->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        }

        $this->get('/settings/cartoon/dance')->assertNotFound();
        auth()->logout();
        $this->get('/settings/cartoon/wave')->assertRedirect('/login');
        $this->get('/avatar')->assertRedirect('/login');
    }

    public function test_every_choice_draws_a_valid_and_different_picture(): void
    {
        foreach (Cartoon::OPTIONS as $part => $options) {
            // A headwear colour shows only with headwear on.
            $base = Cartoon::from($part === 'hat_color' ? ['hat' => 'cap'] : []);
            $pictures = [];

            foreach ($options as $option) {
                $picture = (new CartoonArt($base->with($part, $option)))->body();
                $this->assertNotFalse(simplexml_load_string($picture), "{$part} {$option}");
                $pictures[] = $picture;
            }

            $this->assertCount(count($options), array_unique($pictures), $part);
        }
    }

    public function test_a_person_makes_and_saves_a_cartoon(): void
    {
        $this->get('/avatar')->assertOk();

        $page = Livewire::test('pages::avatar-maker')
            ->call('choose', 'hair', 'curly')->call('choose', 'glasses', 'round')
            ->call('choose', 'top', '"><script>')->call('choose', 'tail', 'long');
        $this->assertNull($this->user->fresh()->cartoon);

        $page->set('tab', 'extras')->assertDontSee('Headwear colour')->call('choose', 'hat', 'hijab')->assertSee('Headwear colour')
            ->call('save')->assertRedirect(route('dashboard'));

        $saved = $this->user->fresh()->cartoon;
        $this->assertSame(['curly', 'round', 'hijab', 'hoodie'], [$saved['hair'], $saved['glasses'], $saved['hat'], $saved['top']]);
        $this->assertEqualsCanonicalizing(array_keys(Cartoon::OPTIONS), array_keys($saved)); // MySQL sorts the keys of JSON.

        $page->call('surprise')->call('save');
        $this->assertNotSame($saved, $this->user->fresh()->cartoon);
        $this->actingAs($this->user->fresh())->get('/today')->assertDontSee('Make it you');
    }

    public function test_an_own_photo_becomes_a_small_private_square(): void
    {
        Livewire::test('pages::settings.avatar')->set('photo', UploadedFile::fake()->image('me.png', 800, 600))->assertHasNoErrors();

        $first = $this->user->fresh()->avatar_photo;
        $this->assertSame([256, 256], array_slice((array) getimagesizefromstring((string) Storage::get($first)), 0, 2));
        $this->actingAs($this->user->fresh())->get('/settings/avatar')->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        // Another person never gets it, and neither does a guest.
        $this->actingAs(User::factory()->create())->get('/settings/avatar')->assertHeader('Content-Type', 'image/svg+xml');
        auth()->logout();
        $this->get('/settings/avatar')->assertRedirect('/login');

        // The old file goes when the picture changes.
        $this->actingAs($this->user->fresh());
        Livewire::test('pages::settings.avatar')->set('photo', UploadedFile::fake()->image('new.jpg', 300, 500));
        Storage::assertMissing($first);
        $second = $this->user->fresh()->avatar_photo;
        Livewire::actingAs($this->user->fresh())->test('pages::settings.avatar')->call('useCartoon');
        Storage::assertMissing($second);
        $this->assertNull($this->user->fresh()->avatar_photo);
    }

    public function test_only_pictures_are_accepted(): void
    {
        foreach ([UploadedFile::fake()->create('note.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('fake.jpg', 10, 'image/jpeg'), UploadedFile::fake()->image('tiny.png', 10, 10)] as $file) {
            Livewire::test('pages::settings.avatar')->set('photo', $file)->assertHasErrors('photo');
        }

        $this->assertNull($this->user->fresh()->avatar_photo);
        $this->assertSame([], Storage::files('avatars'));
    }

    public function test_the_photo_goes_with_the_account(): void
    {
        Livewire::test('pages::settings.avatar')->set('photo', UploadedFile::fake()->image('me.jpg', 200, 200));
        $photo = $this->user->fresh()->avatar_photo;
        Storage::assertExists($photo);

        $this->user->fresh()->delete();
        Storage::assertMissing($photo);
    }
}

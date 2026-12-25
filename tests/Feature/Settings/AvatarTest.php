<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Support\Avatars;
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
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_every_account_starts_with_a_picture(): void
    {
        foreach (Avatars::NAMES as $name) {
            $this->assertFileExists(public_path("avatars/{$name}.svg"));
        }

        $this->assertContains($this->user->avatarName(), Avatars::NAMES);
        $this->get('/today')->assertOk()->assertSee($this->user->avatarUrl());
        $this->get('/settings/profile')->assertOk()->assertSee('data-test="avatar-fox"', false);
        $this->get('/settings/avatar')->assertNotFound();
    }

    public function test_a_ready_made_picture_can_be_picked(): void
    {
        Livewire::test('pages::settings.avatar')->call('pick', 'owl')->assertHasNoErrors()->assertDispatched('avatar-changed');
        $this->assertStringEndsWith('/avatars/owl.svg', $this->user->fresh()->avatarUrl());

        Livewire::test('pages::settings.avatar')->call('pick', '../secret')->assertHasErrors('avatar');
        $this->assertSame('owl', $this->user->fresh()->avatar);
    }

    public function test_an_own_photo_becomes_a_small_private_square(): void
    {
        Livewire::test('pages::settings.avatar')->set('photo', UploadedFile::fake()->image('me.png', 800, 600))->assertHasNoErrors();

        $first = $this->user->fresh()->avatar_photo;
        $this->assertSame([256, 256], array_slice((array) getimagesizefromstring((string) Storage::get($first)), 0, 2));
        $this->actingAs($this->user->fresh())->get('/settings/avatar')->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        // Another person never gets it, and neither does a guest.
        $this->actingAs(User::factory()->create())->get('/settings/avatar')->assertNotFound();
        auth()->logout();
        $this->get('/settings/avatar')->assertRedirect('/login');

        // The old file goes when the picture changes.
        $this->actingAs($this->user->fresh());
        Livewire::test('pages::settings.avatar')->set('photo', UploadedFile::fake()->image('new.jpg', 300, 500));
        Storage::assertMissing($first);
        $second = $this->user->fresh()->avatar_photo;
        Livewire::actingAs($this->user->fresh())->test('pages::settings.avatar')->call('pick', 'cat');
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

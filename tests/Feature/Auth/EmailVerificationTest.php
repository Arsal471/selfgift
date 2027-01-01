<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_person_opens_the_link_before_using_the_app(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'password', 'password_confirmation' => 'password',
            'timezone' => 'Asia/Dubai',
        ]);

        $user = User::query()->sole();
        $this->assertSame('Asia/Dubai', $user->timezone);
        $this->get('/today')->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk()->assertSee('ali@example.com');

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $mail) use ($user) {
            $this->get($mail->toMail($user)->actionUrl)->assertRedirect();

            return true;
        });

        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $this->get('/today')->assertOk();
    }

    public function test_a_changed_link_is_refused(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get("/email/verify/{$user->id}/".sha1($user->email))->assertForbidden();
        $this->assertFalse($user->refresh()->hasVerifiedEmail());
    }

    public function test_an_unknown_time_zone_does_not_stop_the_sign_up(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'password', 'password_confirmation' => 'password',
            'timezone' => 'Mars/Base',
        ])->assertSessionHasNoErrors();

        $this->assertNull(User::query()->sole()->timezone);
    }
}

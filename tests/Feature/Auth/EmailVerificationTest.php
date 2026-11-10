<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function testVerificationNoticeCanBeRenderedForUnverifiedUsers(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('verification.notice'))
            ->assertOk();
    }

    public function testVerificationNoticeRedirectsVerifiedUsers(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('verification.notice'))
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function testGuestsCannotViewVerificationNotice(): void
    {
        $this->get(route('verification.notice'))->assertRedirect(route('login'));
    }

    public function testEmailCanBeVerifiedWithValidSignedUrl(): void
    {
        Event::fake();
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get($this->verificationUrl($user));

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    public function testEmailIsNotVerifiedWithInvalidHash(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')],
        );

        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function testEmailIsNotVerifiedWithUnsignedUrl(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))
            ->assertRedirect(route('dashboard'));

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function testAlreadyVerifiedUsersDoNotFireVerifiedEventAgain(): void
    {
        Event::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->get($this->verificationUrl($user));

        Event::assertNotDispatched(Verified::class);
    }

    public function testGuestsCannotUseVerificationLink(): void
    {
        $user = User::factory()->unverified()->create();

        $this->get($this->verificationUrl($user))->assertRedirect(route('login'));

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function testVerificationEmailCanBeResent(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function testVerificationEmailIsNotResentToVerifiedUsers(): void
    {
        Notification::fake();

        $this->actingAs(User::factory()->create())->post(route('verification.send'));

        Notification::assertNothingSent();
    }

    private function verificationUrl(User $user): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_sends_a_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', [
            'name' => 'Diego',
            'email' => 'diego@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'birthdate' => now()->subYears(20)->toDateString(),
        ])->assertCreated();

        $user = User::where('email', 'diego@example.com')->firstOrFail();
        Notification::assertSentTo($user, QueuedVerifyEmail::class);
    }

    public function test_an_unverified_user_is_blocked_from_the_main_app_with_a_distinct_flag(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->getJson('/api/groups')
            ->assertForbidden()
            ->assertJson(['email_verification_required' => true]);
    }

    public function test_an_unverified_user_can_still_check_their_own_profile_and_resend(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->getJson('/api/auth/me')->assertOk();
        $this->actingAs($user)->postJson('/api/auth/email/resend')->assertOk();
    }

    public function test_an_unverified_user_can_still_log_out(): void
    {
        // Needs a genuinely issued token (not actingAs()'s TransientToken, which can't be
        // deleted) — mirrors the working pattern in LoginTest, kept in its own test method
        // since mixing actingAs() with a bearer token in one method confuses which guard wins.
        $user = User::factory()->unverified()->create();
        $accessToken = $user->createToken('phpunit');

        $this->withHeader('Authorization', "Bearer {$accessToken->plainTextToken}")
            ->postJson('/api/auth/logout')
            ->assertOk();
    }

    public function test_clicking_the_real_signed_link_verifies_and_unblocks_the_account(): void
    {
        Event::fake([Verified::class]);
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);

        $this->actingAs($user->fresh())->getJson('/api/groups')->assertOk();
    }

    public function test_a_tampered_verification_link_is_rejected_and_does_not_verify(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1('not-the-real-email'),
        ]);

        $this->get($url); // signature itself is valid, but the hash inside doesn't match the account.
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_an_expired_verification_link_is_rejected_by_the_signed_middleware(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->subMinutes(1), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_resend_is_a_no_op_once_already_verified(): void
    {
        Notification::fake();
        $user = User::factory()->create(); // factory default = already verified

        $this->actingAs($user)
            ->postJson('/api/auth/email/resend')
            ->assertOk()
            ->assertJson(['message' => 'Tu email ya estaba verificado.']);

        Notification::assertNothingSent();
    }

    public function test_changing_email_resets_verification_and_sends_a_new_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'old@example.com']);
        $this->assertTrue($user->hasVerifiedEmail());

        $this->actingAs($user)
            ->patchJson('/api/auth/me', ['email' => 'new@example.com'])
            ->assertOk();

        $user = $user->fresh();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, QueuedVerifyEmail::class);
    }
}

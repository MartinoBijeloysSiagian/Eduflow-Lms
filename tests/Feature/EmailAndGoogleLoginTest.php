<?php

namespace Tests\Feature;

use App\Mail\EmailLoginCodeMail;
use App\Models\EmailLoginToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class EmailAndGoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_email_otp_and_magic_link(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@eduflow.test',
        ]);

        // Unregistered email is rejected
        $this->post('/login/email-code', [
            'email' => 'unknown@eduflow.test',
        ])->assertSessionHasErrors('email');

        // Registered email triggers EmailLoginCodeMail
        $this->post('/login/email-code', [
            'email' => 'budi@eduflow.test',
        ])->assertRedirect(route('login.email.verify', ['email' => 'budi@eduflow.test']));

        $capturedOtp = null;
        $capturedMagicUrl = null;

        Mail::assertSent(EmailLoginCodeMail::class, function (EmailLoginCodeMail $mail) use (&$capturedOtp, &$capturedMagicUrl): bool {
            $capturedOtp = $mail->otpCode;
            $capturedMagicUrl = $mail->magicUrl;

            return $mail->hasTo('budi@eduflow.test') && strlen($mail->otpCode) === 6;
        });

        $this->assertNotNull($capturedOtp);
        $this->assertNotNull($capturedMagicUrl);

        // Wrong OTP fails
        $this->post('/login/email-verify', [
            'email' => 'budi@eduflow.test',
            'otp' => '000000',
        ])->assertSessionHasErrors('otp');

        // Correct OTP logs user in
        $this->post('/login/email-verify', [
            'email' => 'budi@eduflow.test',
            'otp' => $capturedOtp,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        // Logout and request a fresh code to test Magic Link
        $this->post('/logout');
        $this->assertGuest();

        Mail::fake();
        $this->post('/login/email-code', ['email' => 'budi@eduflow.test']);

        Mail::assertSent(EmailLoginCodeMail::class, function (EmailLoginCodeMail $mail) use (&$capturedMagicUrl): bool {
            $capturedMagicUrl = $mail->magicUrl;

            return true;
        });

        $this->get($capturedMagicUrl)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        // Re-using same magic link after consumption fails
        $this->post('/logout');
        $this->get($capturedMagicUrl)->assertRedirect('/login')->assertSessionHasErrors('email');
    }

    public function test_api_can_issue_and_verify_email_otp_for_sanctum_token(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'api-otp@eduflow.test',
        ]);

        $this->postJson('/api/v1/auth/email-code', [
            'email' => 'api-otp@eduflow.test',
        ])->assertOk();

        $otp = null;
        Mail::assertSent(EmailLoginCodeMail::class, function (EmailLoginCodeMail $mail) use (&$otp): bool {
            $otp = $mail->otpCode;

            return $mail->hasTo('api-otp@eduflow.test');
        });

        $verifyRes = $this->postJson('/api/v1/auth/email-verify', [
            'email' => 'api-otp@eduflow.test',
            'otp' => $otp,
        ]);

        $verifyRes->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'email']])
            ->assertJsonPath('user.email', 'api-otp@eduflow.test');

        $this->assertNotNull(EmailLoginToken::query()->first()?->used_at);
    }

    public function test_google_oauth_callback_creates_or_links_user_and_logs_in(): void
    {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn('google-uid-12345');
        $googleUser->shouldReceive('getEmail')->andReturn('googleuser@gmail.com');
        $googleUser->shouldReceive('getName')->andReturn('Google Student');

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'googleuser@gmail.com',
            'google_id' => 'google-uid-12345',
            'name' => 'Google Student',
        ]);
    }
}

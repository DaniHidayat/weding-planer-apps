<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_provides_an_email_otp_password_reset_flow(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(route('password.request'), false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertSee('Kirim kode OTP')
            ->assertSee('data-loading-text="Sedang mengirim..."', false)
            ->assertSee('button-loading-spinner', false);
    }

    public function test_password_can_be_reset_with_a_valid_email_otp_once(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'planner@example.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('password_reset_email', $user->email);

        $code = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use ($user, &$code): bool {
            $code = $mail->code;

            return $mail->hasTo($user->email);
        });

        $this->assertNotNull($code);
        $this->assertStringContainsString($code, (new PasswordResetOtpMail($code))->render());
        $otp = PasswordResetOtp::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertTrue(Hash::check($code, $otp->code_hash));

        $this->post(route('password.update'), [
            'code' => '000000',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect(route('password.reset'))
            ->assertSessionHasErrors('code');
        $this->assertSame(1, $otp->fresh()->attempts);

        $this->post(route('password.update'), [
            'code' => $code,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
        $this->assertNotNull($otp->fresh()->consumed_at);
        $this->assertFalse($this->app['session']->has('password_reset_email'));
    }

    public function test_unknown_email_receives_a_generic_response_without_sending_mail(): void
    {
        Mail::fake();

        $this->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('status', 'Jika email terdaftar, kode OTP telah dikirim. Masukkan kode untuk mengatur ulang kata sandi.');

        Mail::assertNothingSent();
    }

    public function test_password_reset_otp_resend_is_blocked_for_five_minutes(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'resend@example.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.reset'));

        $this->get(route('password.reset'))
            ->assertOk()
            ->assertSee('data-resend-countdown', false)
            ->assertSee('data-resend-otp-button', false);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('status', 'Jika email terdaftar, kode OTP telah dikirim. Masukkan kode untuk mengatur ulang kata sandi.');

        $this->assertDatabaseCount('password_reset_otps', 1);
        Mail::assertSent(PasswordResetOtpMail::class, 1);

        $this->travel(5)->minutes();
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.reset'));

        $this->assertDatabaseCount('password_reset_otps', 2);
        Mail::assertSent(PasswordResetOtpMail::class, 2);
    }
}

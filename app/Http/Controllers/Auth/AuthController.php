<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\SendOtp;
use App\Mail\PasswordResetOtpMail;
use App\Models\AuthIdentity;
use App\Models\OtpCode;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AuthController extends Controller
{
    private const SESSION_SECONDS = 604800;

    public function register(Request $request): SymfonyResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create($validated);
            $user->authIdentities()->create([
                'provider' => 'email',
                'provider_uid' => Str::lower($validated['email']),
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $this->startAbsoluteSession($request);
        event(new Registered($user));

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email]], 201);
        }

        $request->session()->flash('ad_tracking_event', 'registration');

        return redirect()->route('verification.notice');
    }

    public function login(Request $request): SymfonyResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc'],
            'password' => ['required', 'string'],
        ]);
        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 8)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam beberapa menit.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $this->startAbsoluteSession($request);
        $request->session()->put('login_ip', $request->ip());
        $request->session()->put('login_user_agent', Str::limit((string) $request->userAgent(), 500, ''));

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $request->user()->id, 'name' => $request->user()->name]]);
        }

        $request->session()->flash('ad_tracking_event', 'login');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['message' => 'Berhasil keluar.'])
            : redirect()->route('home');
    }

    public function showForgotPassword(): InertiaResponse
    {
        return Inertia::render('Auth/ForgotPassword', [
            'email' => old('email', ''),
            'urls' => [
                'home' => route('home'),
                'forgotPassword' => route('password.request'),
                'sendOtp' => route('password.email'),
                'login' => route('login'),
            ],
        ]);
    }

    public function sendPasswordResetOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:190'],
        ]);
        $email = trim($validated['email']);
        $emailKey = 'password-reset:email:'.hash('sha256', Str::lower($email));
        $cooldownKey = $this->passwordResetOtpCooldownKey($email);
        $ipKey = 'password-reset:ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            $request->session()->put('password_reset_email', $email);

            return redirect()->route('password.reset')
                ->with('status', 'Jika email terdaftar, kode OTP telah dikirim. Masukkan kode untuk mengatur ulang kata sandi.');
        }

        if (RateLimiter::tooManyAttempts($emailKey, 3) || RateLimiter::tooManyAttempts($ipKey, 10)) {
            return back()->withInput()->withErrors([
                'email' => 'Terlalu banyak permintaan OTP. Coba lagi dalam beberapa menit.',
            ]);
        }

        RateLimiter::hit($cooldownKey, 300);
        RateLimiter::hit($emailKey, 300);
        RateLimiter::hit($ipKey, 300);
        $user = User::query()->where('email', $email)->first();

        if ($user) {
            $code = (string) random_int(100000, 999999);

            DB::transaction(function () use ($user, $code): void {
                PasswordResetOtp::query()
                    ->where('user_id', $user->id)
                    ->whereNull('consumed_at')
                    ->update(['consumed_at' => now()]);

                PasswordResetOtp::query()->create([
                    'user_id' => $user->id,
                    'code_hash' => Hash::make($code),
                    'expires_at' => now()->addMinutes(10),
                    'attempts' => 0,
                ]);
            });

            Mail::to($user->email)->send(new PasswordResetOtpMail($code));
        }

        $request->session()->put('password_reset_email', $email);

        return redirect()->route('password.reset')
            ->with('status', 'Jika email terdaftar, kode OTP telah dikirim. Masukkan kode untuk mengatur ulang kata sandi.');
    }

    public function showPasswordReset(Request $request): InertiaResponse|RedirectResponse
    {
        $email = $request->session()->get('password_reset_email');

        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request');
        }

        $cooldownSeconds = RateLimiter::availableIn($this->passwordResetOtpCooldownKey($email));

        return Inertia::render('Auth/ResetPassword', [
            'email' => $email,
            'resendAvailableAt' => now()->addSeconds($cooldownSeconds)->timestamp,
            'urls' => [
                'home' => route('home'),
                'updatePassword' => route('password.update'),
                'sendOtp' => route('password.email'),
                'forgotPassword' => route('password.request'),
                'login' => route('login'),
            ],
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $email = $request->session()->get('password_reset_email');

        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $attemptKey = 'password-reset:verify:'.hash('sha256', Str::lower($email));

        if (RateLimiter::tooManyAttempts($attemptKey, 10)) {
            return redirect()->route('password.reset')->withErrors([
                'code' => 'Terlalu banyak percobaan. Minta kode OTP baru untuk melanjutkan.',
            ]);
        }

        $user = User::query()->where('email', $email)->first();
        $verified = $user && DB::transaction(function () use ($user, $validated): bool {
            $otp = PasswordResetOtp::query()
                ->where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->latest('created_at')
                ->lockForUpdate()
                ->first();

            if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5) {
                return false;
            }

            if (! Hash::check($validated['code'], $otp->code_hash)) {
                $otp->increment('attempts');

                return false;
            }

            $now = now();
            PasswordResetOtp::query()
                ->where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => $now]);

            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();

            return true;
        });

        if (! $verified) {
            RateLimiter::hit($attemptKey, 300);

            return redirect()->route('password.reset')->withErrors([
                'code' => 'Kode OTP tidak valid atau kedaluwarsa. Periksa kode atau kirim ulang OTP.',
            ]);
        }

        RateLimiter::clear($attemptKey);
        $request->session()->forget('password_reset_email');

        return redirect()->route('login')
            ->with('status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }

    public function requestOtp(Request $request): JsonResponse
    {
        $validated = $request->validate(['phone' => ['required', 'string', 'max:30']]);
        $phone = $this->normalizePhone($validated['phone']);
        $phoneKey = 'otp:phone:'.hash('sha256', $phone);
        $ipKey = 'otp:ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($phoneKey, 3) || RateLimiter::tooManyAttempts($ipKey, 10)) {
            return response()->json(['message' => 'Terlalu banyak permintaan OTP. Coba lagi dalam beberapa menit.'], 429);
        }

        RateLimiter::hit($phoneKey, 300);
        RateLimiter::hit($ipKey, 300);
        $code = (string) random_int(100000, 999999);

        OtpCode::query()->where('phone', $phone)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        OtpCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
        ]);

        SendOtp::dispatch($phone, $code);

        return response()->json([
            'message' => 'Kode verifikasi dikirim jika nomor dapat dijangkau.',
            'expires_in' => 300,
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'code' => ['required', 'digits:6'],
        ]);
        $phone = $this->normalizePhone($validated['phone']);
        $record = OtpCode::query()
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (! $record || $record->expires_at->isPast() || $record->attempts >= 5) {
            return response()->json(['message' => 'Kode tidak berlaku. Minta kode baru dan coba lagi.'], 422);
        }

        if (! Hash::check($validated['code'], $record->code_hash)) {
            $record->increment('attempts');

            return response()->json(['message' => 'Kode verifikasi salah.'], 422);
        }

        $user = DB::transaction(function () use ($record, $phone): User {
            $record->update(['consumed_at' => now()]);
            $user = User::query()->firstOrCreate(
                ['phone' => $phone],
                ['name' => 'Pengguna baru', 'phone_verified_at' => now()],
            );
            if (! $user->phone_verified_at) {
                $user->forceFill(['phone_verified_at' => now()])->save();
            }
            $user->authIdentities()->firstOrCreate([
                'provider' => 'phone',
                'provider_uid' => $phone,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $this->startAbsoluteSession($request);
        $request->session()->put('login_ip', $request->ip());
        $request->session()->put('login_user_agent', Str::limit((string) $request->userAgent(), 500, ''));

        if ($request->expectsJson()) {
            $intended = $request->session()->pull('url.intended');

            return response()->json([
                'data' => ['id' => $user->id, 'name' => $user->name],
                'redirect_to' => $intended ?? route('dashboard'),
            ]);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function googleRedirect(): RedirectResponse
    {
        if (! $this->googleOAuthConfigured()) {
            return $this->googleOAuthConfigurationError();
        }

        return Socialite::driver('google')->redirect();
    }

    public function googleCallback(Request $request): RedirectResponse|JsonResponse
    {
        if (! $this->googleOAuthConfigured()) {
            return $this->googleOAuthConfigurationError();
        }

        $googleUser = Socialite::driver('google')->user();
        $email = Str::lower((string) $googleUser->getEmail());

        if ($email === '') {
            return redirect()->route('login')->withErrors(['email' => 'Google tidak memberikan alamat email.']);
        }

        $user = DB::transaction(function () use ($googleUser, $email): User {
            $identity = AuthIdentity::query()
                ->where('provider', 'google')
                ->where('provider_uid', $googleUser->getId())
                ->first();

            if ($identity) {
                $user = $identity->user;
            } else {
                $user = User::query()->firstOrNew(['email' => $email]);
                if (! $user->exists) {
                    $user->name = $googleUser->getName() ?: $email;
                    $user->email_verified_at = now();
                    $user->save();
                }

                $user->authIdentities()->firstOrCreate([
                    'provider' => 'google',
                    'provider_uid' => $googleUser->getId(),
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $this->startAbsoluteSession($request);
        $request->session()->flash('ad_tracking_event', $user->wasRecentlyCreated ? 'registration' : 'login');

        return redirect()->intended(route('dashboard'));
    }

    private function googleOAuthConfigured(): bool
    {
        $google = config('services.google', []);

        return filled($google['client_id'] ?? null)
            && filled($google['client_secret'] ?? null)
            && filled($google['redirect'] ?? null);
    }

    private function googleOAuthConfigurationError(): RedirectResponse
    {
        return redirect()->route('login')->withErrors([
            'google' => 'Login dengan Google belum dikonfigurasi. Silakan masuk dengan email atau hubungi administrator.',
        ]);
    }

    private function startAbsoluteSession(Request $request): void
    {
        $request->session()->put('auth_absolute_expires_at', now()->addSeconds(self::SESSION_SECONDS)->timestamp);
    }

    private function passwordResetOtpCooldownKey(string $email): string
    {
        return 'password-reset:cooldown:'.hash('sha256', Str::lower(trim($email)));
    }

    private function normalizePhone(string $input): string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (! preg_match('/^62[0-9]{8,13}$/', $digits)) {
            throw ValidationException::withMessages(['phone' => 'Gunakan nomor HP Indonesia yang valid.']);
        }

        return '+'.$digits;
    }
}

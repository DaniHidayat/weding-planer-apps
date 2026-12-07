@extends('layouts.auth', ['title' => 'Reset Kata Sandi — Bismillah Nikah'])

@section('content')
    <div class="eyebrow">VERIFIKASI EMAIL</div>
    <h1>Buat kata sandi baru</h1>
    <p>Masukkan kode OTP yang dikirim jika email terdaftar, lalu buat kata sandi baru.</p>
    <div class="status">Email tujuan: <strong>{{ $email }}</strong></div>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <div class="field">
            <label for="code">Kode OTP</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
            @error('code')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>
        <div class="field">
            <label for="password">Kata sandi baru (minimal 8 karakter)</label>
            <x-password-input id="password" name="password" autocomplete="new-password" :minlength="8" />
            @error('password')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" :minlength="8" />
        </div>
        <button class="button" type="submit">Ubah kata sandi</button>
    </form>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <input type="hidden" name="email" value="{{ $email }}">
        <button class="button secondary" type="submit" data-resend-otp-button data-loading-button data-loading-text="Sedang mengirim...">
            <span data-loading-label>Kirim ulang kode OTP</span>
            <span class="button-loading-spinner" aria-hidden="true" hidden></span>
        </button>
        <small class="otp-resend-countdown" data-resend-countdown data-available-at="{{ $resendAvailableAt }}" role="timer" aria-live="off"></small>
    </form>
    <div class="footer"><a href="{{ route('password.request') }}">Ganti email</a> · <a href="{{ route('login') }}">Kembali masuk</a></div>
@endsection

@push('scripts')
    <script src="{{ asset('js/password-reset-resend.js') }}?v={{ filemtime(public_path('js/password-reset-resend.js')) }}"></script>
@endpush

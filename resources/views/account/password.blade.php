@extends('layouts.auth', ['title' => $title])

@section('panel-class', 'panel-account-password')

@section('content')
    @php
        $mustChangePassword = auth()->user()->must_change_password;
        $isAdmin = auth()->user()->isAdmin();
    @endphp
    <div class="account-password-page">
        <div class="security-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 3 19 6v5c0 4.5-2.9 8-7 10-4.1-2-7-5.5-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
        </div>
        <div class="eyebrow">KEAMANAN AKUN</div>
        <h1>{{ $mustChangePassword && $isAdmin ? 'Amankan akun administrator' : 'Ubah kata sandi' }}</h1>
        <p class="intro">
            @if ($mustChangePassword && $isAdmin)
                Sebelum masuk ke panel administrator, ganti kata sandi sementara dengan kata sandi baru yang hanya Anda ketahui.
            @elseif ($mustChangePassword)
                Sebelum melanjutkan, buat kata sandi baru yang hanya Anda ketahui.
            @else
                Perbarui kata sandi untuk menjaga akun tetap aman.
            @endif
        </p>

        @if ($mustChangePassword)
            <div class="first-login-note" role="note">
                <span class="note-mark" aria-hidden="true">!</span>
                <span><strong>Langkah keamanan pertama</strong>Kata sandi sementara tidak dapat digunakan lagi setelah Anda menyimpan kata sandi baru.</span>
            </div>
        @endif

        <form method="POST" action="{{ route('account.password.update') }}">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="current_password">{{ $mustChangePassword ? 'Kata sandi sementara saat ini' : 'Kata sandi saat ini' }}</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required aria-describedby="current-password-error">
                @error('current_password')
                    <small id="current-password-error" class="error" role="alert">{{ $message }}</small>
                @enderror
            </div>
            <div class="field">
                <label for="password">Kata sandi baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required aria-describedby="password-guidance">
                @error('password')
                    <small id="password-error" class="error" role="alert">{{ $message }}</small>
                @enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
            </div>
            <div id="password-guidance" class="password-guidance">
                <strong>Pilih kata sandi yang kuat</strong>
                Gunakan minimal 12 karakter dan jangan gunakan kembali kata sandi sementara atau kata sandi dari akun lain.
            </div>
            <button class="button" type="submit">{{ $mustChangePassword && $isAdmin ? 'Simpan & masuk ke panel admin' : 'Simpan kata sandi' }}</button>
        </form>

        @if (! $mustChangePassword)
            <div class="footer"><a href="{{ route('dashboard') }}">Kembali ke aplikasi</a></div>
        @endif
    </div>
@endsection

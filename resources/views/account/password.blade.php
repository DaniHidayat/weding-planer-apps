@extends('layouts.auth', ['title' => $title])

@section('content')
    <div class="eyebrow">KEAMANAN AKUN</div>
    <h1>Ubah kata sandi</h1>
    <p>{{ auth()->user()->must_change_password ? 'Sebelum melanjutkan, buat kata sandi baru yang hanya kamu ketahui.' : 'Gunakan kata sandi baru minimal 12 karakter.' }}</p>
    <form method="POST" action="{{ route('account.password.update') }}">
        @csrf
        @method('PUT')
        <div class="field">
            <label for="current_password">Kata sandi saat ini</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        </div>
        <div class="field">
            <label for="password">Kata sandi baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
        </div>
        <button class="button" type="submit">Simpan kata sandi</button>
    </form>
    @if (! auth()->user()->must_change_password)
        <div class="footer"><a href="{{ route('dashboard') }}">Kembali ke aplikasi</a></div>
    @endif
@endsection

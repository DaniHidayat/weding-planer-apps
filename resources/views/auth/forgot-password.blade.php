@extends('layouts.auth', ['title' => 'Lupa Kata Sandi — Bismillah Nikah'])

@section('content')
    <div class="eyebrow">PEMULIHAN AKUN</div>
    <h1>Lupa kata sandi?</h1>
    <p>Masukkan email akunmu. Kami akan mengirimkan kode OTP untuk membuat kata sandi baru.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required>
        </div>
        @error('email')
            <div class="error">{{ $message }}</div>
        @enderror
        <button class="button" type="submit" data-loading-button data-loading-text="Sedang mengirim...">
            <span data-loading-label>Kirim kode OTP</span>
            <span class="button-loading-spinner" aria-hidden="true" hidden></span>
        </button>
    </form>
    <div class="footer"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></div>
@endsection

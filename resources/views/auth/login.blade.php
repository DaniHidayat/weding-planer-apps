@extends('layouts.auth', ['title' => 'Masuk — Bismillah Nikah'])

@section('content')
    <div class="eyebrow">SELAMAT DATANG KEMBALI</div>
    <h1>Masuk ke rencanamu</h1>
    <p>Lanjutkan menyusun hari istimewa bersama pasangan.</p>
    <a class="button secondary google-button" href="{{ route('google.redirect') }}"><x-google-mark />Lanjutkan dengan Google</a>
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required></div>
        <div class="field"><label for="password">Kata sandi</label><x-password-input id="password" name="password" autocomplete="current-password" /></div>
        <label style="display:flex;align-items:center;gap:8px;font-size:12px"><input type="checkbox" name="remember"> Ingat perangkat ini</label>
        <button class="button" type="submit">Masuk dengan email</button>
    </form>
    <div class="footer"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></div>
    <div class="footer">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></div>
@endsection

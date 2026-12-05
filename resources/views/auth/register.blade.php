@extends('layouts.auth', ['title' => 'Daftar — Bismillah Nikah'])

@section('content')
    <div class="eyebrow">MULAI DENGAN BISMILLAH</div>
    <h1>Buat akunmu</h1>
    <p>Rencana pernikahan kalian tersimpan aman dalam satu tempat.</p>
    <a class="button secondary google-button" href="{{ route('google.redirect') }}"><x-google-mark />Daftar dengan Google</a>
    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <div class="field"><label for="name">Nama</label><input id="name" name="name" autocomplete="name" value="{{ old('name') }}" required></div>
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', request('email')) }}" required></div>
        <div class="field"><label for="password">Kata sandi (minimal 8 karakter)</label><x-password-input id="password" name="password" autocomplete="new-password" :minlength="8" /></div>
        <div class="field"><label for="password_confirmation">Ulangi kata sandi</label><x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" :minlength="8" /></div>
        <button class="button" type="submit">Buat akun</button>
    </form>
    <div class="footer">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></div>
@endsection

@extends('layouts.auth', ['title' => 'Verifikasi email — Bismillah Nikah'])

@section('content')
    <div class="eyebrow">SATU LANGKAH LAGI</div>
    <h1>Verifikasi emailmu</h1>
    <p>Kami sudah mengirim tautan verifikasi ke alamat email yang kamu daftarkan. Buka tautan tersebut untuk melanjutkan.</p>
    <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="button" type="submit">Kirim ulang tautan</button></form>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="button secondary" type="submit">Keluar</button></form>
@endsection

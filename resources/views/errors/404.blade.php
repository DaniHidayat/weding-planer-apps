@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')

@section('icon')
    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4 4"/><path d="M8.5 11h.01M13.5 11h.01"/><path d="M8.8 14.2c1.4 1.2 3 1.2 4.4 0"/></svg>
@endsection

@section('message')
    Halaman yang kamu cari tidak ada, sudah dipindahkan, atau tautannya salah. Coba periksa kembali alamatnya.
@endsection

@section('hint')
    Kamu bisa mulai lagi dari <a href="{{ url('/') }}">beranda</a> atau kembali ke halaman sebelumnya.
@endsection

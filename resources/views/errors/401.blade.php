@extends('errors.layout')

@section('code', '401')
@section('title', 'Perlu Masuk Terlebih Dahulu')

@section('icon')
    <svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 15v2"/></svg>
@endsection

@section('message')
    Halaman ini hanya bisa diakses setelah kamu masuk ke akun. Silakan login terlebih dahulu untuk melanjutkan.
@endsection

@section('hint')
    Belum punya akun? <a href="{{ route('register') }}">Daftar gratis di sini</a>.
@endsection

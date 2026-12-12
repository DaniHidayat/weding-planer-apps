@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Kamu Sudah Berakhir')

@section('icon')
    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
@endsection

@section('message')
    Halaman ini sudah terlalu lama terbuka sehingga sesi keamanan kamu kedaluwarsa. Muat ulang halaman lalu coba lagi.
@endsection

@section('hint')
    Pastikan kamu tidak membuka form yang sama di banyak tab dalam waktu lama.
@endsection

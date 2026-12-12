@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses Ditolak')

@section('icon')
    <svg viewBox="0 0 24 24"><path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6l-7-3Z"/><path d="m9.5 12 1.8 1.8 3.4-3.6"/></svg>
@endsection

@section('message')
    Kamu tidak memiliki izin untuk membuka halaman ini. Akun atau peran kamu saat ini tidak cukup untuk mengaksesnya.
@endsection

@section('hint')
    Merasa ini sebuah kesalahan? Hubungi admin lewat menu bantuan aplikasi.
@endsection

@extends('errors.layout')

@section('code', '429')
@section('title', 'Terlalu Banyak Permintaan')

@section('icon')
    <svg viewBox="0 0 24 24"><path d="M6 3h12M6 21h12"/><path d="M7 3c0 4 5 5 5 9s-5 5-5 9M17 3c0 4-5 5-5 9s5 5 5 9"/></svg>
@endsection

@section('message')
    Kamu mengirim terlalu banyak permintaan dalam waktu singkat. Tunggu beberapa saat, lalu coba lagi.
@endsection

@section('hint')
    Batas ini dipasang untuk menjaga keamanan dan kenyamanan semua pengguna.
@endsection

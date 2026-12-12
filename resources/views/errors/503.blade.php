@extends('errors.layout')

@section('code', '503')
@section('title', 'Sedang Dalam Perawatan')

@section('icon')
    <svg viewBox="0 0 24 24"><path d="M14.5 6.5a4 4 0 0 0 5.1 5.1L21 10l-7-7-1.5 1.5Z"/><path d="m14 8-8.5 8.5a2.1 2.1 0 0 0 3 3L17 11"/><path d="m5 4 3 3"/></svg>
@endsection

@section('message')
    Aplikasi sedang dalam pemeliharaan singkat untuk peningkatan layanan. Kami akan kembali sebentar lagi.
@endsection

@section('hint')
    Terima kasih atas kesabarannya. Coba muat ulang halaman ini beberapa saat kemudian.
@endsection

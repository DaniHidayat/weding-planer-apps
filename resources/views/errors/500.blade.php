@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi Kesalahan Server')

@section('icon')
    <svg viewBox="0 0 24 24"><path d="M12 3 2.8 19.5h18.4L12 3Z"/><path d="M12 9v4M12 17h.01"/></svg>
@endsection

@section('message')
    Maaf, ada kendala di sisi server kami. Tim kami akan segera memeriksanya. Silakan coba lagi beberapa saat lagi.
@endsection

@section('hint')
    Kalau masih gagal, kembali ke <a href="{{ url('/') }}">beranda</a> atau hubungi admin.
@endsection

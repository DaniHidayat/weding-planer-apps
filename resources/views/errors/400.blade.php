@extends('errors.layout')

@section('code', '400')
@section('title', 'Permintaan Tidak Valid')

@section('icon')
    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
@endsection

@section('message')
    Permintaan yang dikirim tidak dapat diproses karena formatnya tidak sesuai. Silakan coba lagi dari awal.
@endsection

@section('hint')
    Jika masalah berlanjut, kembali ke beranda dan ulangi langkah sebelumnya.
@endsection

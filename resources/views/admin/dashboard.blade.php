@extends('layouts.admin', ['pageTitle' => 'Ringkasan'])

@section('content')
    <x-page-heading title="Panel administrator" subtitle="Kelola akun dan data referensi yang dipakai bersama oleh seluruh rencana." />
    <div class="admin-stat-grid">
        <a class="card card-pad admin-stat-card" href="{{ route('admin.users.index') }}"><small>Total akun</small><strong>{{ $counts['users'] }}</strong><span>{{ $counts['customers'] }} customer</span></a>
        <a class="card card-pad admin-stat-card" href="{{ route('admin.master-data.index', 'cities') }}"><small>Kota venue</small><strong>{{ $counts['cities'] }}</strong><span>Data kota tersedia</span></a>
        <a class="card card-pad admin-stat-card" href="{{ route('admin.master-data.index', 'vendors') }}"><small>Katalog vendor</small><strong>{{ $counts['vendors'] }}</strong><span>{{ $counts['vendor_categories'] }} kategori</span></a>
        <a class="card card-pad admin-stat-card" href="{{ route('admin.master-data.index', 'gift-templates') }}"><small>Template seserahan</small><strong>{{ $counts['gift_templates'] }}</strong><span>Master item bersama</span></a>
        <a class="card card-pad admin-stat-card" href="{{ route('admin.master-data.index', 'budget-scenarios') }}"><small>Skenario anggaran</small><strong>{{ $counts['budget_scenarios'] }}</strong><span>Template alokasi budget</span></a>
        <a class="card card-pad admin-stat-card" href="{{ route('admin.settings') }}"><small>Pengaturan</small><strong>Tautan donasi</strong><span>Atur tujuan tombol donasi</span></a>
    </div>
    @if ($counts['cities'] === 0)
        <div class="card card-pad admin-notice"><strong>Langkah awal diperlukan</strong><p>Tambahkan kota venue terlebih dahulu agar customer dapat membuat rencana pernikahan.</p><a class="button button-primary" href="{{ route('admin.master-data.index', 'cities') }}">Tambah kota venue</a></div>
    @endif
@endsection

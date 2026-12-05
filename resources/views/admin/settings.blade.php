@extends('layouts.admin', ['pageTitle' => 'Tautan donasi'])

@section('content')
    <x-page-heading title="Tautan donasi" subtitle="Atur tujuan tombol donasi yang tampil di dashboard customer." />
    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Tujuan donasi</h2>
        <p class="page-subtitle">Gunakan alamat HTTPS untuk halaman donasi atau pembayaran. Perubahan langsung dipakai oleh popup di dashboard.</p>
        <form method="POST" action="{{ route('admin.settings.update') }}" class="admin-inline-form">
            @csrf
            @method('PUT')
            <label for="donation-url">URL donasi
                <input id="donation-url" name="donation_url" type="url" value="{{ old('donation_url', $donationUrl) }}" placeholder="https://..." required>
            </label>
            <button class="button button-primary" type="submit">Simpan tautan</button>
        </form>
        <a class="text-button" href="{{ $donationUrl }}" target="_blank" rel="noopener noreferrer">Buka link saat ini ↗</a>
    </section>
@endsection

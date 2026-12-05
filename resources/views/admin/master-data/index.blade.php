@extends('layouts.admin', ['pageTitle' => $sections[$section]])

@section('content')
    <x-page-heading :title="$sections[$section]" subtitle="Data di sini dipakai bersama oleh seluruh customer." />
    <div class="admin-tabs">
        @foreach ($sections as $key => $label)
            <a class="{{ $section === $key ? 'active' : '' }}" href="{{ route('admin.master-data.index', $key) }}">{{ $label }}</a>
        @endforeach
    </div>

    @if ($section === 'cities')
        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah kota venue</h2>
            <form method="POST" action="{{ route('admin.master-data.store', $section) }}" class="admin-inline-form">
                @csrf
                <label>Nama kota<input name="name" value="{{ old('name') }}" maxlength="120" required></label>
                <button class="button button-primary" type="submit">Tambah kota</button>
            </form>
        </section>
        <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
            <thead><tr><th>Kota</th><th>Dipakai rencana</th><th>Vendor katalog</th><th>Aksi</th></tr></thead>
            <tbody>@forelse ($data as $city)
                <tr><td data-label="Kota"><strong>{{ $city->name }}</strong></td><td data-label="Dipakai rencana">{{ $city->weddings_count }}</td><td data-label="Vendor katalog">{{ $city->vendor_catalog_count }}</td><td data-label="Aksi">
                    <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover"><form method="POST" action="{{ route('admin.master-data.update', [$section, $city->id]) }}">@csrf @method('PUT')<label>Nama kota<input name="name" value="{{ $city->name }}" required></label><div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Simpan</button></div></form></div></details>
                    <form class="inline-delete" method="POST" action="{{ route('admin.master-data.destroy', [$section, $city->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="4" class="empty-state">Belum ada kota venue. Tambahkan kota pertama agar pendaftaran dapat dimulai.</td></tr>@endforelse</tbody>
        </table></div></div>
    @elseif ($section === 'vendor-categories')
        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah kategori vendor</h2>
            <form method="POST" action="{{ route('admin.master-data.store', $section) }}" class="admin-inline-form">@csrf
                <label>Nama kategori<input name="name" value="{{ old('name') }}" maxlength="80" required></label>
                <button class="button button-primary" type="submit">Tambah kategori</button>
            </form>
        </section>
        <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
            <thead><tr><th>Kategori</th><th>Vendor terkait</th><th>Aksi</th></tr></thead>
            <tbody>@forelse ($data as $category)
                <tr><td data-label="Kategori"><strong>{{ $category->name }}</strong></td><td data-label="Vendor terkait">{{ $category->vendors_count }}</td><td data-label="Aksi">
                    <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover"><form method="POST" action="{{ route('admin.master-data.update', [$section, $category->id]) }}">@csrf @method('PUT')<label>Nama kategori<input name="name" value="{{ $category->name }}" required></label><div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Simpan</button></div></form></div></details>
                    <form class="inline-delete" method="POST" action="{{ route('admin.master-data.destroy', [$section, $category->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="3" class="empty-state">Belum ada kategori vendor.</td></tr>@endforelse</tbody>
        </table></div></div>
    @elseif ($section === 'vendors')
        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah vendor rekomendasi</h2>
            <p class="page-subtitle">Vendor ini akan direkomendasikan kepada customer yang memilih kota dan kategori yang sama.</p>
            <form method="POST" action="{{ route('admin.master-data.store', $section) }}" enctype="multipart/form-data">@csrf
                @include('admin.master-data.vendor-form', ['item' => null])
                <button class="button button-primary" type="submit">Tambah vendor</button>
            </form>
        </section>
        <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
            <thead><tr><th>Vendor</th><th>Kota</th><th>Kategori</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>@forelse ($data as $vendor)
                <tr><td data-label="Vendor">@if ($vendor->image_url)<img class="admin-vendor-thumbnail" src="{{ $vendor->image_url }}" alt="Gambar {{ $vendor->name }}">@endif<strong>{{ $vendor->name }}</strong><small class="admin-subline">{{ $vendor->phone ?: 'Tanpa telepon' }} · {{ $vendor->pic ?: 'Tanpa PIC' }}</small></td><td data-label="Kota">{{ $vendor->city->name }}</td><td data-label="Kategori">{{ $vendor->category->name }}</td><td data-label="Status">{{ $vendor->is_active ? 'Aktif' : 'Nonaktif' }}</td><td data-label="Aksi">
                    <button class="button button-quiet button-small" type="button" data-open-dialog="catalog-vendor-edit-{{ $vendor->id }}">Ubah</button>
                    <dialog id="catalog-vendor-edit-{{ $vendor->id }}" class="app-dialog admin-vendor-dialog" aria-labelledby="catalog-vendor-edit-title-{{ $vendor->id }}">
                        <form method="dialog" class="dialog-close-form"><button class="icon-button dialog-close" type="submit" aria-label="Tutup form ubah vendor">×</button></form>
                        <div class="dialog-body">
                            <p class="dialog-eyebrow">KATALOG VENDOR</p>
                            <h2 id="catalog-vendor-edit-title-{{ $vendor->id }}" class="dialog-title">Ubah vendor</h2>
                            <form method="POST" action="{{ route('admin.master-data.update', [$section, $vendor->id]) }}" enctype="multipart/form-data">@csrf @method('PUT')@include('admin.master-data.vendor-form', ['item' => $vendor])<div class="dialog-actions"><button class="button button-quiet" type="button" data-close-dialog>Tutup</button><button class="button button-primary" type="submit">Simpan perubahan</button></div></form>
                        </div>
                    </dialog>
                    <form class="inline-delete" method="POST" action="{{ route('admin.master-data.destroy', [$section, $vendor->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="5" class="empty-state">Belum ada vendor rekomendasi. Kamu tetap dapat menambahkan vendor manual dari halaman customer.</td></tr>@endforelse</tbody>
        </table></div></div>
    @elseif ($section === 'gift-templates')
        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah template seserahan</h2>
            <form method="POST" action="{{ route('admin.master-data.store', $section) }}" class="admin-grid-form">@csrf
                <label>Nama barang<input name="name" required></label><label>Kategori<input name="category" required></label>
                <label>Harga<input name="price" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" required></label><label>Urutan<input name="sort_order" type="number" min="0" value="0"></label>
                <label class="admin-full-width">Tautan pembelian<input name="purchase_url" type="url"></label>
                <button class="button button-primary" type="submit">Tambah template</button>
            </form>
        </section>
        <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
            <thead><tr><th>Barang</th><th>Kategori</th><th>Harga</th><th>Aksi</th></tr></thead>
            <tbody>@forelse ($data as $item)
                <tr><td data-label="Barang"><strong>{{ $item->name }}</strong></td><td data-label="Kategori">{{ $item->category }}</td><td data-label="Harga">Rp{{ number_format($item->price, 0, ',', '.') }}</td><td data-label="Aksi">
                    <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover"><form method="POST" action="{{ route('admin.master-data.update', [$section, $item->id]) }}">@csrf @method('PUT')
                        <label>Nama barang<input name="name" value="{{ $item->name }}" required></label><label>Kategori<input name="category" value="{{ $item->category }}" required></label><label>Harga<input name="price" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" value="{{ number_format((int) $item->price, 0, ',', '.') }}" required></label><label>Urutan<input name="sort_order" type="number" min="0" value="{{ $item->sort_order }}"></label><label>Tautan pembelian<input name="purchase_url" type="url" value="{{ $item->purchase_url }}"></label>
                        <div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Simpan</button></div>
                    </form></div></details>
                    <form class="inline-delete" method="POST" action="{{ route('admin.master-data.destroy', [$section, $item->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="4" class="empty-state">Belum ada template seserahan.</td></tr>@endforelse</tbody>
        </table></div></div>
    @else
        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah skenario anggaran</h2>
            <form method="POST" action="{{ route('admin.master-data.store', $section) }}" class="admin-scenario-form">@csrf
                <label>Nama skenario<input name="name" required></label><label>Total anggaran (Rupiah)<input name="amount" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="1" required></label>
                <label class="admin-full-width">Alokasi per kategori <small>Satu kategori per baris: Nama kategori | Nominal</small><textarea name="items_text" rows="8" placeholder="Venue | 2000000&#10;Catering | 3000000" required></textarea></label>
                <button class="button button-primary" type="submit">Tambah skenario</button>
            </form>
        </section>
        <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
            <thead><tr><th>Skenario</th><th>Jumlah pos</th><th>Aksi</th></tr></thead>
            <tbody>@forelse ($data as $scenario)
                <tr><td data-label="Skenario"><strong>{{ $scenario->name }}</strong><small class="admin-subline">Rp{{ number_format($scenario->amount, 0, ',', '.') }}</small></td><td data-label="Jumlah pos">{{ $scenario->items->count() }}</td><td data-label="Aksi">
                    <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover admin-scenario-popover"><form method="POST" action="{{ route('admin.master-data.update', [$section, $scenario->id]) }}">@csrf @method('PUT')
                        <label>Nama skenario<input name="name" value="{{ $scenario->name }}" required></label><label>Total anggaran<input name="amount" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="1" value="{{ number_format((int) $scenario->amount, 0, ',', '.') }}" required></label>
                        <label>Alokasi per kategori <small>Satu kategori per baris: Nama kategori | Nominal</small><textarea name="items_text" rows="8" required>@foreach ($scenario->items as $item){{ $item->label }} | {{ $item->amount }}{{ $loop->last ? '' : "\n" }}@endforeach</textarea></label>
                        <div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Simpan</button></div>
                    </form></div></details>
                    <form class="inline-delete" method="POST" action="{{ route('admin.master-data.destroy', [$section, $scenario->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="3" class="empty-state">Belum ada skenario anggaran.</td></tr>@endforelse</tbody>
        </table></div></div>
    @endif
@endsection

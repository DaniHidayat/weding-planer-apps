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
            <p class="page-subtitle">Master data mencakup kota dan kabupaten Indonesia beserta koordinatnya. Kota manual juga dapat ditambahkan tanpa koordinat.</p>
            <form method="POST" action="{{ route('admin.master-data.store', $section) }}" class="admin-grid-form">
                @csrf
                <label>Nama kota<input name="name" value="{{ old('name') }}" maxlength="120" required></label>
                <label>Latitude<input name="latitude" type="number" min="-90" max="90" step="any" value="{{ old('latitude') }}" placeholder="Contoh: -6.200000"></label>
                <label>Longitude<input name="longitude" type="number" min="-180" max="180" step="any" value="{{ old('longitude') }}" placeholder="Contoh: 106.816666"></label>
                <button class="button button-primary admin-full-width" type="submit">Tambah kota</button>
            </form>
        </section>
        <x-table-search target="admin-cities-table" aria-label="Cari kota venue" />
        <div class="card data-list"><div class="table-wrap"><table id="admin-cities-table" class="responsive-table">
            <thead><tr><th>Kota / kabupaten</th><th>Koordinat</th><th>Dipakai rencana</th><th>Vendor katalog</th><th>Aksi</th></tr></thead>
            <tbody>@foreach ($data as $city)
                <tr data-table-search-row><td data-label="Kota / kabupaten"><strong>{{ $city->name }}</strong></td><td data-label="Koordinat">@if ($city->latitude !== null && $city->longitude !== null)<span>{{ number_format($city->latitude, 6, '.', '') }}, {{ number_format($city->longitude, 6, '.', '') }}</span>@else — @endif</td><td data-label="Dipakai rencana">{{ $city->weddings_count }}</td><td data-label="Vendor katalog">{{ $city->vendor_catalog_count }}</td><td data-label="Aksi">
                    <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover"><form method="POST" action="{{ route('admin.master-data.update', [$section, $city->id]) }}">@csrf @method('PUT')<label>Nama kota<input name="name" value="{{ $city->name }}" required></label><label>Latitude<input name="latitude" type="number" min="-90" max="90" step="any" value="{{ $city->latitude }}"></label><label>Longitude<input name="longitude" type="number" min="-180" max="180" step="any" value="{{ $city->longitude }}"></label><div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Simpan</button></div></form></div></details>
                    <form class="inline-delete" method="POST" action="{{ route('admin.master-data.destroy', [$section, $city->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                </td></tr>
            @endforeach
            <x-table-empty-state :colspan="5" :has-rows="$data->isNotEmpty()" title="Belum ada kota venue" description="Impor data koordinat atau tambahkan kota secara manual." />
            </tbody>
        </table></div></div>
    @elseif ($section === 'vendor-categories')
        @php
            $systemVendorCategorySlugs = collect(config('vendor_categories', []))->pluck('slug')->all();
        @endphp
        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah kategori vendor</h2>
            <p class="page-subtitle">Sepuluh kategori standar sudah disiapkan dengan field khusus untuk rekomendasi. Kategori standar tidak dapat diubah atau dihapus; kategori tambahan tetap bisa dikelola.</p>
            <form method="POST" action="{{ route('admin.master-data.store', $section) }}" class="admin-inline-form">@csrf
                <label>Nama kategori<input name="name" value="{{ old('name') }}" maxlength="80" required></label>
                <button class="button button-primary" type="submit">Tambah kategori</button>
            </form>
        </section>
        <x-table-search target="admin-vendor-categories-table" aria-label="Cari kategori vendor" />
        <div class="card data-list"><div class="table-wrap"><table id="admin-vendor-categories-table" class="responsive-table">
            <thead><tr><th>Urutan</th><th>Kategori</th><th>Field khusus</th><th>Vendor terkait</th><th>Aksi</th></tr></thead>
            <tbody>@foreach ($data as $category)
                @php
                    $isSystemCategory = in_array($category->slug, $systemVendorCategorySlugs, true);
                @endphp
                <tr data-table-search-row><td data-label="Urutan">{{ $category->sort_order ?: '—' }}</td><td data-label="Kategori"><strong>{{ $category->name }}</strong><small class="admin-subline">{{ $category->slug ?: 'kategori tambahan' }}</small></td><td data-label="Field khusus">{{ count($category->field_schema ?? []) }} field</td><td data-label="Vendor terkait">{{ $category->vendors_count }}</td><td data-label="Aksi">
                    @if ($isSystemCategory)
                        <span class="admin-vendor-status published">Standar</span>
                    @else
                        <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover"><form method="POST" action="{{ route('admin.master-data.update', [$section, $category->id]) }}">@csrf @method('PUT')<label>Nama kategori<input name="name" value="{{ $category->name }}" required></label><div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Simpan</button></div></form></div></details>
                        <form class="inline-delete" method="POST" action="{{ route('admin.master-data.destroy', [$section, $category->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                    @endif
                </td></tr>
            @endforeach
            <x-table-empty-state :colspan="5" :has-rows="$data->isNotEmpty()" title="Belum ada kategori vendor" description="Kategori standar tersedia setelah database di-seed." />
            </tbody>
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
        <x-table-search target="admin-vendors-table" aria-label="Cari vendor katalog" />
        <div class="card data-list"><div class="table-wrap"><table id="admin-vendors-table" class="responsive-table">
            <thead><tr><th>Vendor</th><th>Kota / kategori</th><th>Harga mulai</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>@foreach ($data as $vendor)
                <tr data-table-search-row><td data-label="Vendor">@if ($vendor->image_url)<img class="admin-vendor-thumbnail" src="{{ $vendor->image_url }}" alt="Gambar {{ $vendor->name }}">@endif<strong>{{ $vendor->name }}</strong>@if ($vendor->tagline)<small class="admin-subline">{{ $vendor->tagline }}</small>@endif<small class="admin-subline">{{ $vendor->phone ?: 'Tanpa telepon' }} · {{ $vendor->pic ?: 'Tanpa PIC' }}</small></td><td data-label="Kota / kategori">{{ $vendor->city->name }}<small class="admin-subline">{{ $vendor->category->name }}</small></td><td data-label="Harga mulai">@if ($vendor->price_min !== null)Rp{{ number_format($vendor->price_min, 0, ',', '.') }}@if ($vendor->price_unit) / {{ $vendor->price_unit }}@endif @else — @endif</td><td data-label="Status"><span class="admin-vendor-status {{ $vendor->status }}">{{ ['draft' => 'Draft', 'published' => 'Dipublikasikan', 'archived' => 'Diarsipkan'][$vendor->status] ?? 'Draft' }}</span>@if ($vendor->is_verified)<small class="admin-subline">Terverifikasi</small>@endif @if ($vendor->is_featured)<small class="admin-subline">Unggulan</small>@endif</td><td data-label="Aksi">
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
            @endforeach
            <x-table-empty-state :colspan="5" :has-rows="$data->isNotEmpty()" title="Belum ada vendor rekomendasi" description="Tambahkan vendor agar dapat direkomendasikan kepada customer." />
            </tbody>
        </table></div></div>
    @elseif ($section === 'gift-templates')
        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah template seserahan</h2>
            <form method="POST" action="{{ route('admin.master-data.store', $section) }}" class="admin-grid-form">@csrf
                <label>Nama barang<input name="name" required></label><label>Kategori<input name="category" required></label>
                <label>Harga<span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input name="price" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" required></span></label><label>Urutan<input name="sort_order" type="number" min="0" value="0"></label>
                @include('admin.master-data.partials.purchase-links', ['links' => [], 'useOld' => true])
                <button class="button button-primary" type="submit">Tambah template</button>
            </form>
        </section>
        <x-table-search target="admin-gift-templates-table" aria-label="Cari template seserahan" />
        <div class="card data-list"><div class="table-wrap"><table id="admin-gift-templates-table" class="responsive-table">
            <thead><tr><th>Barang</th><th>Kategori</th><th>Harga</th><th>Aksi</th></tr></thead>
            <tbody>@foreach ($data as $item)
                <tr data-table-search-row><td data-label="Barang"><strong>{{ $item->name }}</strong></td><td data-label="Kategori">{{ $item->category }}</td><td data-label="Harga">Rp{{ number_format($item->price, 0, ',', '.') }}</td><td data-label="Aksi">
                    <button class="button button-quiet button-small" type="button" data-open-dialog="gift-template-edit-{{ $item->id }}">Ubah</button>
                    <dialog id="gift-template-edit-{{ $item->id }}" class="app-dialog admin-gift-template-dialog" aria-labelledby="gift-template-edit-title-{{ $item->id }}">
                        <form method="dialog" class="dialog-close-form"><button class="icon-button dialog-close" type="submit" aria-label="Tutup form ubah template">×</button></form>
                        <div class="dialog-body">
                            <p class="dialog-eyebrow">MASTER DATA SESERAHAN</p>
                            <h2 id="gift-template-edit-title-{{ $item->id }}" class="dialog-title">Ubah template seserahan</h2>
                            <p class="dialog-desc">Perbarui detail barang dan tautan toko yang akan direkomendasikan.</p>
                            <form method="POST" action="{{ route('admin.master-data.update', [$section, $item->id]) }}" class="admin-grid-form">@csrf @method('PUT')
                                <label>Nama barang<input name="name" value="{{ $item->name }}" required></label>
                                <label>Kategori<input name="category" value="{{ $item->category }}" required></label>
                                <label>Harga<span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input name="price" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" value="{{ number_format((int) $item->price, 0, ',', '.') }}" required></span></label>
                                <label>Urutan<input name="sort_order" type="number" min="0" value="{{ $item->sort_order }}"></label>
                                @include('admin.master-data.partials.purchase-links', ['links' => $item->purchaseLinks()])
                                <div class="dialog-actions admin-full-width"><button class="button button-quiet" type="button" data-close-dialog>Batal</button><button class="button button-primary" type="submit">Simpan perubahan</button></div>
                            </form>
                        </div>
                    </dialog>
                    <form class="inline-delete" method="POST" action="{{ route('admin.master-data.destroy', [$section, $item->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                </td></tr>
            @endforeach
            <x-table-empty-state :colspan="4" :has-rows="$data->isNotEmpty()" title="Belum ada template seserahan" description="Tambahkan template untuk mengisi daftar seserahan customer." />
            </tbody>
        </table></div></div>
    @else
        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah skenario anggaran</h2>
            <form method="POST" action="{{ route('admin.master-data.store', $section) }}" class="admin-scenario-form">@csrf
                <label>Nama skenario<input name="name" required></label><label>Total anggaran<span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input name="amount" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="1" required></span></label>
                <label class="admin-full-width">Alokasi per kategori <small>Satu kategori per baris: Nama kategori | Nominal</small><textarea name="items_text" rows="8" placeholder="Venue | 2000000&#10;Catering | 3000000" required></textarea></label>
                <button class="button button-primary" type="submit">Tambah skenario</button>
            </form>
        </section>
        <x-table-search target="admin-budget-scenarios-table" aria-label="Cari skenario anggaran" />
        <div class="card data-list"><div class="table-wrap"><table id="admin-budget-scenarios-table" class="responsive-table">
            <thead><tr><th>Skenario</th><th>Jumlah pos</th><th>Aksi</th></tr></thead>
            <tbody>@foreach ($data as $scenario)
                <tr data-table-search-row><td data-label="Skenario"><strong>{{ $scenario->name }}</strong><small class="admin-subline">Rp{{ number_format($scenario->amount, 0, ',', '.') }}</small></td><td data-label="Jumlah pos">{{ $scenario->items->count() }}</td><td data-label="Aksi">
                    <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover admin-scenario-popover"><form method="POST" action="{{ route('admin.master-data.update', [$section, $scenario->id]) }}">@csrf @method('PUT')
                        <label>Nama skenario<input name="name" value="{{ $scenario->name }}" required></label><label>Total anggaran<span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input name="amount" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="1" value="{{ number_format((int) $scenario->amount, 0, ',', '.') }}" required></span></label>
                        <label>Alokasi per kategori <small>Satu kategori per baris: Nama kategori | Nominal</small><textarea name="items_text" rows="8" required>@foreach ($scenario->items as $item){{ $item->label }} | {{ $item->amount }}{{ $loop->last ? '' : "\n" }}@endforeach</textarea></label>
                        <div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Simpan</button></div>
                    </form></div></details>
                    <form class="inline-delete" method="POST" action="{{ route('admin.master-data.destroy', [$section, $scenario->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                </td></tr>
            @endforeach
            <x-table-empty-state :colspan="3" :has-rows="$data->isNotEmpty()" title="Belum ada skenario anggaran" description="Tambahkan skenario untuk membantu customer menyusun anggaran." />
            </tbody>
        </table></div></div>
    @endif
@endsection

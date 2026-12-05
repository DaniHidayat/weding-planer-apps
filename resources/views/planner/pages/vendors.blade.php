@extends('layouts.planner')

@section('content')
    <x-page-heading title="Kontak vendor" subtitle="Cari rekomendasi berdasarkan kota mana pun atau kelola vendor pilihanmu.">
        @if ($vendorTab === 'mine')
            <x-slot:action><details class="inline-form"><summary class="button button-primary">＋ Tambah manual</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'vendors', 'fields' => $forms['vendors'], 'item' => null])</div></details></x-slot:action>
        @endif
    </x-page-heading>

    <nav class="vendor-tabs" aria-label="Daftar vendor">
        <a class="{{ $vendorTab === 'recommendations' ? 'active' : '' }}" href="{{ route('planner.vendors', ['tab' => 'recommendations', 'city_id' => $recommendationCityId]) }}" @if ($vendorTab === 'recommendations') aria-current="page" @endif>
            Rekomendasi <span>{{ $recommendedVendors->count() }}</span>
        </a>
        <a class="{{ $vendorTab === 'mine' ? 'active' : '' }}" href="{{ route('planner.vendors', ['tab' => 'mine', 'city_id' => $recommendationCityId]) }}" @if ($vendorTab === 'mine') aria-current="page" @endif>
            Vendor saya <span>{{ $items->count() }}</span>
        </a>
    </nav>

    @if ($vendorTab === 'recommendations')
        @if ($cities->isNotEmpty())
            <section class="vendor-recommendations">
                <div class="vendor-city-picker">
                    <label for="vendor-city-list-search">Cari kota rekomendasi</label>
                    <input id="vendor-city-list-search" type="search" placeholder="Ketik nama kota..." autocomplete="off" aria-controls="vendor-city-options" aria-expanded="false" data-city-list-search>
                    <div id="vendor-city-options" class="vendor-city-options" role="listbox" aria-label="Pilih kota rekomendasi" hidden>
                        @if ($wedding->venue_city_id)
                            <a class="vendor-city-option {{ (string) $recommendationCityId === (string) $wedding->venue_city_id ? 'active' : '' }}" role="option" aria-selected="{{ (string) $recommendationCityId === (string) $wedding->venue_city_id ? 'true' : 'false' }}" href="{{ route('planner.vendors', ['tab' => 'recommendations']) }}" data-city-option>
                                <span>{{ $wedding->venueCity?->name }}</span><small>Kota venue</small>
                            </a>
                        @endif
                        @foreach ($cities as $city)
                            @if ($city->id !== $wedding->venue_city_id)
                                <a class="vendor-city-option {{ (string) $recommendationCityId === (string) $city->id ? 'active' : '' }}" role="option" aria-selected="{{ (string) $recommendationCityId === (string) $city->id ? 'true' : 'false' }}" href="{{ route('planner.vendors', ['tab' => 'recommendations', 'city_id' => $city->id]) }}" data-city-option>
                                    <span>{{ $city->name }}</span>
                                </a>
                            @endif
                        @endforeach
                        <p class="vendor-city-empty" data-city-list-empty hidden>Tidak ada kota yang cocok.</p>
                    </div>
                </div>
                @if ($recommendationCity)
                    <div class="section-head">
                        <div><div class="tiny-label">REKOMENDASI MASTER VENDOR</div><h2 class="section-title">{{ $recommendationCity->name }}</h2></div>
                        <span class="status-badge">{{ $recommendedVendors->count() }} vendor</span>
                    </div>
                    <form method="GET" action="{{ route('planner.vendors') }}" class="vendor-category-filter">
                        <input type="hidden" name="tab" value="recommendations">
                        <input type="hidden" name="city_id" value="{{ $recommendationCity->id }}">
                        <label for="vendor-category-filter">Kategori</label>
                        <select id="vendor-category-filter" name="category" onchange="this.form.requestSubmit()">
                        <option value="">Semua kategori</option>
                        @foreach ($vendorCategories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                        </select>
                        @if (request('category'))<a class="button button-quiet button-small" href="{{ route('planner.vendors', ['tab' => 'recommendations', 'city_id' => $recommendationCity->id]) }}">Hapus filter</a>@endif
                    </form>
                    @if ($recommendedVendors->isEmpty())
                        <div class="card empty-state">
                            @if (request('category'))
                                <strong>Tidak ada rekomendasi untuk kategori ini</strong>
                                <p>Coba kategori lain atau lihat semua vendor di {{ $recommendationCity->name }}.</p>
                                <a class="button button-quiet" href="{{ route('planner.vendors', ['tab' => 'recommendations', 'city_id' => $recommendationCity->id]) }}">Lihat semua kategori</a>
                            @else
                                <strong>Belum ada rekomendasi di kota ini</strong>
                                <p>Vendor master akan muncul setelah admin menambahkan data yang sesuai.</p>
                            @endif
                        </div>
                    @else
                        <div class="recommendation-grid">
                            @foreach ($recommendedVendors as $recommendation)
                                <article class="card recommendation-card">
                                    @if ($recommendation->image_url)
                                        <img class="recommendation-image" src="{{ $recommendation->image_url }}" alt="Gambar {{ $recommendation->name }}" loading="lazy">
                                    @endif
                                    <div><span class="recommendation-category">{{ $recommendation->category->name }}</span><h3>{{ $recommendation->name }}</h3>
                                        @if ($recommendation->phone)<p>{{ $recommendation->phone }}</p>@endif
                                        @if ($recommendation->pic)<p>PIC: {{ $recommendation->pic }}</p>@endif
                                        @if ($recommendation->note)<p>{{ $recommendation->note }}</p>@endif
                                    </div>
                                    <div class="recommendation-actions">
                                        @if ($recommendation->website_url)<a class="button button-quiet button-small" href="{{ $recommendation->website_url }}" target="_blank" rel="noopener noreferrer">Lihat kontak ↗</a>@endif
                                        <form method="POST" action="{{ route('planner.vendor-recommendations.store', $recommendation->id) }}">@csrf<button class="button button-primary button-small" type="submit">＋ Ambil vendor</button></form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="card empty-state"><strong>Pilih kota untuk melihat rekomendasi</strong><p>Pilihan ini hanya untuk pencarian dan tidak mengubah kota venue wedding.</p></div>
                @endif
            </section>
        @else
            <div class="card empty-state"><strong>Belum ada pilihan kota</strong><p>Minta admin menambahkan kota di data master terlebih dahulu.</p></div>
        @endif
    @else
        <div class="summary-strip">
            <div class="card summary-item"><small>Semua vendor</small><strong>{{ $items->count() }}</strong></div>
            <div class="card summary-item"><small>Fix kerja sama</small><strong>{{ $items->where('status', 'fix')->count() }}</strong></div>
            <div class="card summary-item"><small>Dalam negosiasi</small><strong>{{ $items->where('status', 'negotiation')->count() }}</strong></div>
            <div class="card summary-item"><small>Kandidat</small><strong>{{ $items->where('status', 'candidate')->count() }}</strong></div>
        </div>
        <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
            <thead><tr><th>Nama vendor</th><th>Telepon</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($items as $vendor)
                    <tr>
                        <td data-label="Vendor"><div class="budget-row-title"><i class="budget-color"></i><div><strong>{{ $vendor->name }}</strong><small>{{ $vendor->category }} · PIC {{ $vendor->pic ?: 'belum ditentukan' }}</small></div></div></td>
                        <td data-label="Telepon">@if ($vendor->phone)<a href="tel:{{ $vendor->phone }}">{{ $vendor->phone }}</a>@if ($vendor->website_url)<br><a href="{{ $vendor->website_url }}" target="_blank" rel="noopener noreferrer">Tautan vendor ↗</a>@endif @else — @endif</td>
                        <td data-label="Status"><x-status-badge :status="$vendor->status" /></td>
                        <td data-label="Catatan">{{ $vendor->note ?: '—' }}</td>
                        <td data-label="Aksi">
                            @if ($vendor->phone)
                                <a class="button button-quiet button-small" href="tel:{{ $vendor->phone }}">Telepon</a>
                                @php($whatsapp = preg_replace('/\D+/', '', $vendor->phone))
                                @if (str_starts_with($whatsapp, '0')) @php($whatsapp = '62'.substr($whatsapp, 1)) @endif
                                <a class="button button-quiet button-small" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                            @endif
                            <button class="button button-quiet button-small" type="button" data-open-dialog="vendor-edit-{{ $vendor->id }}">Ubah</button>
                            <dialog id="vendor-edit-{{ $vendor->id }}" class="app-dialog vendor-edit-dialog" aria-labelledby="vendor-edit-title-{{ $vendor->id }}">
                                <form method="dialog" class="dialog-close-form" data-native-navigation>
                                    <button class="icon-button dialog-close" type="submit" aria-label="Tutup form ubah vendor">×</button>
                                </form>
                                <div class="dialog-body">
                                    <p class="dialog-eyebrow">VENDOR PILIHAN</p>
                                    <h2 id="vendor-edit-title-{{ $vendor->id }}" class="dialog-title">Ubah vendor</h2>
                                    @include('planner.partials.resource-form', ['resource' => 'vendors', 'fields' => $forms['vendors'], 'item' => $vendor])
                                </div>
                            </dialog>
                            <form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'vendors', 'id' => $vendor->id, 'tab' => 'mine', 'city_id' => $recommendationCityId]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><strong>Belum ada vendor pilihan</strong><p>Ambil dari tab Rekomendasi atau tambahkan vendor secara manual.</p><a class="button button-quiet" href="{{ route('planner.vendors', ['tab' => 'recommendations', 'city_id' => $recommendationCityId]) }}">Lihat rekomendasi</a></div></td></tr>
                @endforelse
            </tbody>
        </table></div></div>
    @endif
@endsection

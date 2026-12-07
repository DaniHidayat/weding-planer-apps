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
        @include('planner.partials.vendor-recommendations')
    @else
        <div class="summary-strip">
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 10 12 4l9 6v10H3V10Z"></path>
                        <path d="M9 20v-6h6v6M3 10h18"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Semua vendor</small><strong>{{ $items->count() }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="m8 12 2.5 2.5L16 9"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Fix kerja sama</small><strong>{{ $items->where('status', 'fix')->count() }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon vendor-negotiation" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-6.5A7.5 7.5 0 1 1 20 11.5Z"></path>
                        <path d="M8 11h8M8 14h5"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Dalam negosiasi</small><strong>{{ $items->where('status', 'negotiation')->count() }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon vendor-candidate" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Kandidat</small><strong>{{ $items->where('status', 'candidate')->count() }}</strong></div>
            </div>
        </div>
        <x-table-search target="my-vendors-table" aria-label="Cari vendor saya" />
        <div class="card data-list"><div class="table-wrap"><table id="my-vendors-table" class="responsive-table">
            <thead><tr><th>Nama vendor</th><th>Telepon</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach ($items as $vendor)
                    <tr data-table-search-row>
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
                                    @include('planner.partials.resource-form', ['resource' => 'vendors', 'fields' => $forms['vendors'], 'item' => $vendor, 'showHeading' => false])
                                </div>
                            </dialog>
                            <form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'vendors', 'id' => $vendor->id, 'tab' => 'mine', 'city_id' => $recommendationCityId]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                        </td>
                    </tr>
                @endforeach
                <x-table-empty-state
                    :colspan="5"
                    :has-rows="$items->isNotEmpty()"
                    title="Belum ada vendor pilihan"
                    description="Ambil dari tab Rekomendasi atau tambahkan vendor secara manual."
                >
                    <a class="button button-quiet" href="{{ route('planner.vendors', ['tab' => 'recommendations', 'city_id' => $recommendationCityId]) }}">Lihat rekomendasi</a>
                </x-table-empty-state>
            </tbody>
        </table></div></div>
    @endif
@endsection

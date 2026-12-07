@extends('layouts.planner')

@section('content')
    <x-page-heading title="List seserahan" subtitle="Kebutuhan terpilih, dengan anggaran yang selalu terlihat.">
        <x-slot:action>
            <button class="button button-primary" type="button" data-open-dialog="add-gift-item-dialog" aria-haspopup="dialog" aria-controls="add-gift-item-dialog">＋ Tambah barang</button>
            <dialog id="add-gift-item-dialog" class="app-dialog resource-edit-dialog" aria-labelledby="add-gift-item-title">
                <form method="dialog" class="dialog-close-form" data-native-navigation>
                    <button class="icon-button dialog-close" type="submit" aria-label="Tutup form tambah barang">×</button>
                </form>
                <div class="dialog-body resource-edit-dialog-body">
                    <p class="dialog-eyebrow">LIST SESERAHAN</p>
                    <h2 id="add-gift-item-title" class="dialog-title">Tambah barang seserahan</h2>
                    <p class="dialog-desc">Lengkapi detail barang dan tambahkan tautan toko jika dibutuhkan.</p>
                    @include('planner.partials.resource-form', ['resource' => 'gift-items', 'fields' => $forms['gift-items'], 'item' => null, 'showHeading' => false])
                </div>
            </dialog>
        </x-slot:action>
    </x-page-heading>
    @php
        $estimate = (int) $items->sum('price');
        $purchased = (int) $items->where('status', 'done')->sum('price');
        $done = $items->where('status', 'done')->count();
        $progress = $items->count() ? (int) round($done / $items->count() * 100) : 0;
    @endphp
    <div class="summary-strip">
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon estimate" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="6" width="18" height="14" rx="2"></rect>
                    <path d="M16 14h5M3 10h18M7 6V4h10v2"></path>
                    <circle cx="16" cy="14" r="1"></circle>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Total estimasi</small><strong><x-money :value="$estimate" /></strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon purchased" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 8h14l1 12H4L5 8Z"></path>
                    <path d="M9 9V6a3 3 0 0 1 6 0v3"></path>
                    <path d="m9 15 2 2 4-4"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Sudah dibeli</small><strong><x-money :value="$purchased" /></strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon completed" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="m8 12 2.5 2.5L16 9"></path>
                </svg>
            </span>
            <div class="summary-item-copy">
                <small>Barang selesai</small>
                <strong>{{ $done }} / {{ $items->count() }}</strong>
                <div class="summary-progress" role="progressbar" aria-label="Barang selesai" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
                    <span class="summary-progress-fill" style="width: {{ $progress }}%"></span>
                </div>
                <span class="summary-item-detail">{{ $items->count() - $done }} barang perlu disiapkan</span>
            </div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon progress" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19V5M4 19h17"></path>
                    <path d="m7 15 4-4 3 2 6-7"></path>
                    <path d="M16 6h4v4"></path>
                </svg>
            </span>
            <div class="summary-item-copy">
                <small>Progres</small>
                <strong>{{ $progress }}%</strong>
                <div class="summary-progress" role="progressbar" aria-label="Progres seserahan" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
                    <span class="summary-progress-fill" style="width: {{ $progress }}%"></span>
                </div>
                <span class="summary-item-detail">{{ $done }} dari {{ $items->count() }} barang selesai</span>
            </div>
        </div>
    </div>
    <x-table-search target="gift-items-table" aria-label="Cari barang seserahan" />
    <div class="card data-list"><div class="table-wrap">
        <table id="gift-items-table" class="responsive-table">
        <thead><tr><th>Barang</th><th>Rekomendasi Pembelian</th><th>Kategori</th><th>Estimasi</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
            @foreach ($items as $item)
                <tr data-table-search-row>
                    <td data-label="Barang"><div class="budget-row-title"><i class="budget-color"></i><div><strong>{{ $item->name }}</strong></div></div></td>
                    <td data-label="Rekomendasi Pembelian">@include('planner.partials.gift-purchase-links-dialog', ['item' => $item, 'links' => $item->purchaseLinks()])</td>
                    <td data-label="Kategori">{{ $item->category }}</td><td data-label="Estimasi"><strong><x-money :value="$item->price" /></strong></td><td data-label="Status"><x-status-badge :status="$item->status" /></td>
                    <td data-label="Aksi">@include('planner.partials.resource-edit-dialog', ['resource' => 'gift-items', 'fields' => $forms['gift-items'], 'item' => $item])<form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'gift-items', 'id' => $item->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form></td>
                </tr>
            @endforeach
            <x-table-empty-state
                :colspan="6"
                :has-rows="$items->isNotEmpty()"
                title="Belum ada barang seserahan"
                description="Mulai susun daftar seserahan kalian."
            />
        </tbody>
    </table></div></div>
@endsection

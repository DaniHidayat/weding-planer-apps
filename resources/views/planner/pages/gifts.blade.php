@extends('layouts.planner')

@section('content')
    <x-page-heading title="List seserahan" subtitle="Kebutuhan terpilih, dengan anggaran yang selalu terlihat.">
        <x-slot:action><details class="inline-form"><summary class="button button-primary">＋ Tambah barang</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'gift-items', 'fields' => $forms['gift-items'], 'item' => null])</div></details></x-slot:action>
    </x-page-heading>
    @php
        $estimate = (int) $items->sum('price');
        $purchased = (int) $items->where('status', 'done')->sum('price');
        $done = $items->where('status', 'done')->count();
    @endphp
    <div class="summary-strip">
        <div class="card summary-item"><small>Total estimasi</small><strong><x-money :value="$estimate" /></strong></div>
        <div class="card summary-item"><small>Sudah dibeli</small><strong><x-money :value="$purchased" /></strong></div>
        <div class="card summary-item"><small>Barang selesai</small><strong>{{ $done }} / {{ $items->count() }}</strong></div>
        <div class="card summary-item"><small>Progres</small><strong>{{ $items->count() ? (int) round($done / $items->count() * 100) : 0 }}%</strong></div>
    </div>
    <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
        <thead><tr><th>Barang</th><th>Rekomendasi Pembelian</th><th>Kategori</th><th>Estimasi</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
            @forelse ($items as $item)
                <tr>
                    <td data-label="Barang"><div class="budget-row-title"><i class="budget-color"></i><div><strong>{{ $item->name }}</strong></div></div></td>
                    <td data-label="Rekomendasi Pembelian">@if ($item->purchase_url)<a class="gift-purchase-link" href="{{ $item->purchase_url }}" target="_blank" rel="noopener noreferrer" aria-label="Buka link pembelian {{ $item->name }}" title="{{ $item->purchase_url }}">Link pembelian ↗</a>@else—@endif</td>
                    <td data-label="Kategori">{{ $item->category }}</td><td data-label="Estimasi"><strong><x-money :value="$item->price" /></strong></td><td data-label="Status"><x-status-badge :status="$item->status" /></td>
                    <td data-label="Aksi"><details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'gift-items', 'fields' => $forms['gift-items'], 'item' => $item])</div></details><form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'gift-items', 'id' => $item->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><strong>Belum ada barang seserahan</strong><p>Mulai susun daftar seserahan kalian.</p></div></td></tr>
            @endforelse
        </tbody>
    </table></div></div>
@endsection

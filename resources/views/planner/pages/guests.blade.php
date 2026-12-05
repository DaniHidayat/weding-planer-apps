@extends('layouts.planner')

@section('content')
    <x-page-heading title="Daftar tamu" subtitle="Hitung undangan dari kedua keluarga dan rencanakan kapasitas acara.">
        <x-slot:action><details class="inline-form"><summary class="button button-primary">＋ Tambah tamu</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'guests', 'fields' => $forms['guests'], 'item' => null])</div></details></x-slot:action>
    </x-page-heading>
    <div class="guest-summary">
        <div class="card summary-item"><small>Total undangan</small><strong>{{ $items->sum('pax') }} orang</strong></div>
        <div class="card summary-item"><small>Sisi {{ $wedding->groom_name }}</small><strong>{{ $items->where('side', 'groom')->sum('pax') }} orang</strong></div>
        <div class="card summary-item"><small>Sisi {{ $wedding->bride_name }}</small><strong>{{ $items->where('side', 'bride')->sum('pax') }} orang</strong></div>
        <div class="card summary-item"><small>Kelompok tamu</small><strong>{{ $items->count() }}</strong></div>
    </div>
    <div class="section-head"><h2 class="section-title">Jumlah per kategori</h2><span class="small muted">Dihitung dari jumlah orang tiap undangan</span></div>
    <div class="guest-category-grid">
        @foreach (['teman' => 'Teman', 'kolega' => 'Kolega', 'keluarga' => 'Keluarga', 'tetangga' => 'Tetangga', 'teman_orang_tua' => 'Teman orang tua', 'vip' => 'VIP'] as $category => $label)
            <div class="card guest-category"><div>{{ $label }}<strong>{{ $items->where('category', $category)->sum('pax') }}</strong></div></div>
        @endforeach
    </div>
    <div class="toolbar guest-toolbar">
        <form class="toolbar-left guest-search-form" method="GET"><label class="form-field"><span class="tiny-label">CARI TAMU</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau nomor HP"></label><button class="button button-quiet button-small" type="submit">Cari</button></form>
        <div class="toolbar-right">
            <a class="button button-quiet button-small" href="{{ url('/api/v1/guests/export') }}">⇩ Ekspor CSV</a>
            <details class="inline-form"><summary class="button button-quiet button-small">⇧ Impor CSV</summary><div class="form-popover">
                <p class="small muted">Kolom CSV: Nama, sisi (groom/bride), kategori (teman/kolega/keluarga/tetangga/teman_orang_tua/vip), nomor HP, jumlah orang, catatan.</p>
                <form method="POST" action="{{ route('planner.guests.import') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-field"><label for="guest-csv-file">Pilih file CSV</label><input id="guest-csv-file" type="file" name="file" accept=".csv,text/csv" required></div>
                    <div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Impor data</button></div>
                </form>
            </div></details>
        </div>
    </div>
    @if (session('import_failures'))
        <div class="budget-warning"><span>!</span><div>Beberapa baris CSV tidak dapat diimpor:
            <ul>@foreach (session('import_failures') as $failure)<li>Baris {{ $failure['line'] }}: {{ implode(', ', $failure['errors']) }}</li>@endforeach</ul>
        </div></div>
    @endif
    @php
        $query = mb_strtolower(trim((string) request('q')));
        $visibleGuests = $query === '' ? $items : $items->filter(fn ($guest) => str_contains(mb_strtolower($guest->name.' '.$guest->phone), $query));
    @endphp
    <div class="card data-list guest-list"><div class="table-wrap"><table class="responsive-table">
        <thead><tr><th>Nama / keluarga</th><th>Sisi</th><th>Kategori</th><th>Jumlah</th><th>Nomor HP</th><th>Aksi</th></tr></thead>
        <tbody>
            @forelse ($visibleGuests as $guest)
                <tr>
                    <td data-label="Nama tamu"><strong>{{ $guest->name }}</strong></td>
                    <td data-label="Sisi">{{ $guest->side === 'bride' ? $wedding->bride_name : $wedding->groom_name }}</td>
                    <td data-label="Kategori">{{ ucfirst(str_replace('_', ' ', $guest->category)) }}</td>
                    <td data-label="Jumlah orang"><strong>{{ $guest->pax }} orang</strong></td>
                    <td data-label="Kontak">{{ $guest->phone ?: '—' }}</td>
                    <td data-label="Aksi"><details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'guests', 'fields' => $forms['guests'], 'item' => $guest])</div></details><form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'guests', 'id' => $guest->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><strong>Belum ada tamu</strong><p>Tambahkan nama atau keluarga untuk mulai menyusun daftar tamu.</p></div></td></tr>
            @endforelse
        </tbody>
    </table></div></div>
@endsection

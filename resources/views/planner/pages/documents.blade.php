@extends('layouts.planner')

@section('content')
    <x-page-heading title="List administrasi" subtitle="Checklist dokumen penting, agar urusan menjelang hari-H lebih tenang.">
        <x-slot:action><details class="inline-form"><summary class="button button-primary">＋ Tambah dokumen</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'admin-documents', 'fields' => $forms['admin-documents'], 'item' => null])</div></details></x-slot:action>
    </x-page-heading>
    @php($done = $items->where('status', 'done')->count())
    <div class="summary-strip">
        <div class="card summary-item"><small>Dokumen siap</small><strong>{{ $done }} / {{ $items->count() }}</strong></div>
        <div class="card summary-item"><small>Belum selesai</small><strong>{{ $items->count() - $done }}</strong></div>
        <div class="card summary-item"><small>Progres</small><strong>{{ $items->count() ? (int) round($done / $items->count() * 100) : 0 }}%</strong></div>
        <div class="card summary-item"><small>Estimasi biaya</small><strong><x-money :value="$items->sum('amount')" /></strong></div>
    </div>
    <section class="card checklist">
        @forelse ($items as $item)
            <div class="checklist-row">
                <span class="task-check {{ $item->status === 'done' ? 'checked' : '' }}">{{ $item->status === 'done' ? '✓' : '' }}</span>
                <div class="checklist-copy"><strong>{{ $item->name }}</strong><small>{{ $item->note ?: 'Tambahkan catatan atau biaya jika diperlukan.' }}</small></div>
                @if ($item->amount)<span class="checklist-meta"><x-money :value="$item->amount" /></span>@endif
                <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'admin-documents', 'fields' => $forms['admin-documents'], 'item' => $item])</div></details>
                <form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'admin-documents', 'id' => $item->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
            </div>
        @empty
            <div class="empty-state"><strong>Belum ada dokumen</strong><p>Tambahkan checklist dokumen yang diperlukan.</p></div>
        @endforelse
    </section>
    <details class="card accordion"><summary>Panduan singkat persiapan dokumen nikah</summary><p>Mulai dari RT/RW dan kelurahan untuk memperoleh surat pengantar (N1, N2, N4), lalu siapkan KTP, Kartu Keluarga, akta kelahiran, dan pas foto. Persyaratan dapat berbeda antarwilayah; konfirmasi langsung ke KUA setempat.</p></details>
@endsection

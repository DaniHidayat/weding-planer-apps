@extends('layouts.planner')

@section('content')
    <x-page-heading title="List administrasi" subtitle="Checklist dokumen penting, agar urusan menjelang hari-H lebih tenang.">
        <x-slot:action><details class="inline-form"><summary class="button button-primary">＋ Tambah dokumen</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'admin-documents', 'fields' => $forms['admin-documents'], 'item' => null])</div></details></x-slot:action>
    </x-page-heading>
    @php($done = $items->where('status', 'done')->count())
    <div class="summary-strip">
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon completed" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7 3h7l4 4v14H7z"></path>
                    <path d="M14 3v5h5M9 14l2 2 4-4"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Dokumen siap</small><strong>{{ $done }} / {{ $items->count() }}</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon progress" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="5" y="4" width="14" height="17" rx="2"></rect>
                    <path d="M9 8h6M9 12h3"></path>
                    <circle cx="16" cy="16" r="3"></circle>
                    <path d="M16 14.5V16l1 1"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Belum selesai</small><strong>{{ $items->count() - $done }}</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M12 3v9h9"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Progres</small><strong>{{ $items->count() ? (int) round($done / $items->count() * 100) : 0 }}%</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon purchased" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="6" width="18" height="14" rx="2"></rect>
                    <path d="M3 10h18M7 6V4h10v2"></path>
                    <circle cx="16" cy="15" r="1"></circle>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Estimasi biaya</small><strong><x-money :value="$items->sum('amount')" /></strong></div>
        </div>
    </div>
    <section class="card checklist">
        @forelse ($items as $item)
            <div class="checklist-row">
                <span class="task-check {{ $item->status === 'done' ? 'checked' : '' }}">{{ $item->status === 'done' ? '✓' : '' }}</span>
                <div class="checklist-copy"><strong>{{ $item->name }}</strong><small>{{ $item->note ?: 'Tambahkan catatan atau biaya jika diperlukan.' }}</small></div>
                @if ($item->amount)<span class="checklist-meta"><x-money :value="$item->amount" /></span>@endif
                @include('planner.partials.resource-edit-dialog', ['resource' => 'admin-documents', 'fields' => $forms['admin-documents'], 'item' => $item])
                <form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'admin-documents', 'id' => $item->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
            </div>
        @empty
            <div class="empty-state"><strong>Belum ada dokumen</strong><p>Tambahkan checklist dokumen yang diperlukan.</p></div>
        @endforelse
    </section>
    <details class="card accordion"><summary>Panduan singkat persiapan dokumen nikah</summary><p>Mulai dari RT/RW dan kelurahan untuk memperoleh surat pengantar (N1, N2, N4), lalu siapkan KTP, Kartu Keluarga, akta kelahiran, dan pas foto. Persyaratan dapat berbeda antarwilayah; konfirmasi langsung ke KUA setempat.</p></details>
@endsection

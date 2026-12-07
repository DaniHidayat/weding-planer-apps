@extends('layouts.planner')

@section('content')
    <x-page-heading title="Rundown acara" subtitle="Susun alur acara dengan jelas untuk keluarga, MC, dan vendor.">
        <x-slot:action>
            <button class="button button-quiet" type="button" data-print-page>Ekspor PDF</button>
            <a class="button button-quiet" href="{{ route('planner.rundown', ['event' => request('event', 'lamaran'), 'mode' => 'hari-h']) }}">Mode Hari-H</a>
            <details class="inline-form"><summary class="button button-primary">＋ Tambah susunan</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'rundown-items', 'fields' => $forms['rundown-items'], 'item' => null])</div></details>
        </x-slot:action>
    </x-page-heading>
    @php
        $eventFilter = request('event', 'lamaran');
        $visibleItems = $items->where('event_type', $eventFilter);
        $eventLabels = ['lamaran' => 'Lamaran', 'akad_resepsi' => 'Akad & resepsi'];
        $eventLabel = $eventLabels[$eventFilter] ?? 'Semua acara';
    @endphp
    <header class="rundown-print-heading">
        <p>BISMILLAH NIKAH</p>
        <h1>Rundown {{ $eventLabel }}</h1>
        <strong>{{ $wedding->bride_name }} & {{ $wedding->groom_name }}</strong>
        <span>{{ $wedding->wedding_date?->translatedFormat('j F Y') ?? 'Tanggal belum ditentukan' }}</span>
    </header>
    <div class="event-tabs">
        @foreach (['lamaran' => 'Lamaran', 'akad_resepsi' => 'Akad & resepsi'] as $value => $label)
            <a class="event-tab {{ $eventFilter === $value ? 'active' : '' }}" href="{{ route('planner.rundown', ['event' => $value]) }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="summary-strip">
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="5" y="4" width="14" height="16" rx="2"></rect>
                    <path d="M9 8h6M9 12h6M9 16h4"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Jumlah susunan</small><strong>{{ $visibleItems->count() }}</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="m8 12 2.5 2.5L16 9"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Selesai</small><strong>{{ $visibleItems->where('is_done', true)->count() }}</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M12 7v5l3 2"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Belum dimulai</small><strong>{{ $visibleItems->where('is_done', false)->count() }}</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="8" r="3"></circle>
                    <path d="M3.5 19a5.5 5.5 0 0 1 11 0M16 5.5a3 3 0 0 1 0 5.8M17 14a4.5 4.5 0 0 1 3.5 4.4"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>PIC terlibat</small><strong>{{ $visibleItems->pluck('pic')->filter()->unique()->count() }}</strong></div>
        </div>
    </div>
    @if (request('mode') === 'hari-h')
        @php($nextItem = $visibleItems->first(fn ($item) => ! $item->is_done))
        <div class="welcome-note"><div><strong>{{ $nextItem ? 'Berikutnya: '.($nextItem->start_time ? substr($nextItem->start_time, 0, 5).' — ' : '').$nextItem->title : 'Semua susunan acara telah selesai.' }}</strong><p>{{ $nextItem ? 'Penanggung jawab: '.($nextItem->pic ?: 'Belum ditentukan') : 'Terima kasih sudah menyiapkan hari istimewa ini.' }}</p></div><span>◷</span></div>
    @endif
    <section class="card rundown-print-list">
        @forelse ($visibleItems as $item)
            <div class="run-item">
                <div class="run-time">{{ $item->start_time ? substr($item->start_time, 0, 5) : '—' }}@if ($item->end_time)–{{ substr($item->end_time, 0, 5) }}@endif</div>
                <div class="run-line"></div>
                <div class="run-copy"><strong>{{ $item->title }}</strong><small>{{ $item->pic ?: 'PIC belum ditentukan' }}{{ $item->description ? ' · '.$item->description : '' }}</small></div>
                <div class="table-actions">
                    <x-status-badge :status="$item->is_done ? 'done' : 'todo'" />
                    @include('planner.partials.resource-edit-dialog', ['resource' => 'rundown-items', 'fields' => $forms['rundown-items'], 'item' => $item])
                    <form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'rundown-items', 'id' => $item->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                </div>
            </div>
        @empty
            <div class="empty-state"><strong>Belum ada susunan acara</strong><p>Tambahkan item pertama untuk mulai menyusun rundown.</p></div>
        @endforelse
    </section>
    <div class="welcome-note"><div><strong>{{ $visibleItems->where('is_done', true)->count() }} dari {{ $visibleItems->count() }} susunan selesai</strong><p>Gunakan checklist ini saat gladi atau pada hari acara.</p></div><span>☷</span></div>
@endsection

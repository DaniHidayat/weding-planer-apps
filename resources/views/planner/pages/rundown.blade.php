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
        <div class="card summary-item"><small>Jumlah susunan</small><strong>{{ $visibleItems->count() }}</strong></div>
        <div class="card summary-item"><small>Selesai</small><strong>{{ $visibleItems->where('is_done', true)->count() }}</strong></div>
        <div class="card summary-item"><small>Belum dimulai</small><strong>{{ $visibleItems->where('is_done', false)->count() }}</strong></div>
        <div class="card summary-item"><small>PIC terlibat</small><strong>{{ $visibleItems->pluck('pic')->filter()->unique()->count() }}</strong></div>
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
                    <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'rundown-items', 'fields' => $forms['rundown-items'], 'item' => $item])</div></details>
                    <form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'rundown-items', 'id' => $item->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                </div>
            </div>
        @empty
            <div class="empty-state"><strong>Belum ada susunan acara</strong><p>Tambahkan item pertama untuk mulai menyusun rundown.</p></div>
        @endforelse
    </section>
    <div class="welcome-note"><div><strong>{{ $visibleItems->where('is_done', true)->count() }} dari {{ $visibleItems->count() }} susunan selesai</strong><p>Gunakan checklist ini saat gladi atau pada hari acara.</p></div><span>☷</span></div>
@endsection

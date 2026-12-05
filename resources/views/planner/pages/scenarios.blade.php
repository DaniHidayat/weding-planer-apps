@extends('layouts.planner')

@section('content')
    <x-page-heading title="Skenario budget" subtitle="Pilih alokasi yang paling sesuai dengan cerita dan prioritas kalian." />
    @if ($scenarios->isEmpty())
        <div class="card empty-state"><strong>Belum ada skenario</strong><p>Jalankan seeder budget untuk menambahkan template.</p></div>
    @else
        @php
            $selectedId = (string) request('scenario', $scenarios->first()['id']);
            $selected = $scenarios->firstWhere('id', $selectedId) ?? $scenarios->first();
            $compareIds = request()->input('compare', [$scenarios->first()['id'], $scenarios->last()['id']]);
            $compared = $scenarios->whereIn('id', array_map('strval', (array) $compareIds));
        @endphp
        <section class="scenario-picker" aria-labelledby="scenario-picker-title">
            <div class="scenario-picker-heading">
                <div>
                    <h2 id="scenario-picker-title" class="section-title">Pilih total anggaran</h2>
                    <p class="page-subtitle">Pilih satu nominal untuk melihat rincian alokasinya.</p>
                </div>
                <span class="status-badge">{{ $scenarios->count() }} pilihan</span>
            </div>
            <nav class="scenario-tabs" aria-label="Pilihan skenario budget">
            @foreach ($scenarios as $scenario)
                @php
                    $scenarioAmountLabel = 'Rp'.number_format((int) $scenario['amount'], 0, ',', '.');
                    $scenarioLabel = $scenario['name'] === 'Skenario '.$scenarioAmountLabel
                        ? 'Skenario budget'
                        : $scenario['name'];
                @endphp
                <a class="scenario-tab {{ $selected['id'] === $scenario['id'] ? 'active' : '' }}" href="{{ route('planner.scenarios', ['scenario' => $scenario['id'], 'compare' => $compareIds]) }}" data-scenario-option @if ($selected['id'] === $scenario['id']) aria-current="page" @endif>
                    <span class="scenario-tab-name">{{ $scenarioLabel }}</span>
                    <strong class="scenario-tab-amount"><x-money :value="$scenario['amount']" /></strong>
                    <span class="scenario-tab-status">{{ $selected['id'] === $scenario['id'] ? 'Sedang dipilih' : 'Lihat rincian' }}</span>
                </a>
            @endforeach
            </nav>
        </section>
        <section class="card scenario-card">
            <div>
                <div class="section-head"><div><div class="tiny-label">RINCIAN ALOKASI</div><h2 class="section-title">{{ $selected['name'] }}</h2></div><span class="status-badge done">{{ count($selected['items']) }} pos</span></div>
                @foreach ($selected['items'] as $index => $item)
                    <div class="scenario-item"><span class="scenario-number">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span><strong>{{ $item->label }}</strong><small><x-money :value="$item->amount" /></small><div class="scenario-bar"><span style="width: {{ $selected['amount'] ? $item->amount / $selected['amount'] * 100 : 0 }}%"></span></div></div>
                @endforeach
                <div class="divider"></div>
                <div class="budget-total-row"><strong>Total alokasi</strong><strong><x-money :value="$selected['amount']" /></strong></div>
            </div>
            <aside class="scenario-summary">
                <div class="tiny-label">TOTAL ANGGARAN TERPILIH</div>
                <div class="scenario-amount"><x-money :value="$selected['amount']" /></div>
                <p class="page-subtitle scenario-disclaimer">Menerapkan <strong>{{ $selected['name'] }}</strong> akan mengganti item anggaran saat ini dan menghapus catatan pembayarannya. Daftar seserahan template hanya ditambahkan saat pertama kali diterapkan.</p>
                <form method="POST" action="{{ route('planner.scenarios.apply', ['scenario' => $selected['id']]) }}">
                    @csrf
                    <label class="scenario-confirm"><input type="checkbox" required> Saya paham item anggaran dan catatan pembayaran saat ini akan diganti.</label>
                    <button class="button button-primary" type="submit">✦ Terapkan ke anggaran</button>
                </form>
            </aside>
        </section>
        <section class="compare-section">
            <div class="section-head"><h2 class="section-title">Bandingkan skenario</h2><span class="small muted">Pilih hingga dua nominal</span></div>
            <form method="GET" class="toolbar">
                <input type="hidden" name="scenario" value="{{ $selected['id'] }}">
                @foreach ([0, 1] as $slot)
                    <select class="filter-select" name="compare[]" aria-label="Pilih skenario pembanding">
                        @foreach ($scenarios as $scenario)
                            <option value="{{ $scenario['id'] }}" @selected((string) ($compareIds[$slot] ?? '') === (string) $scenario['id'])>{{ $scenario['name'] }}</option>
                        @endforeach
                    </select>
                @endforeach
                <button class="button button-quiet" type="submit">Bandingkan</button>
            </form>
            <div class="compare-grid">
                @foreach ($compared as $scenario)
                    <article class="compare-card"><div class="tiny-label">SKENARIO</div><strong>{{ $scenario['name'] }}</strong><small>{{ count($scenario['items']) }} kategori · <x-money :value="$scenario['amount']" /></small></article>
                @endforeach
            </div>
        </section>
    @endif
@endsection

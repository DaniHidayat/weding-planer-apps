@extends('layouts.planner')

@section('content')
    <x-page-heading title="Target tabungan" subtitle="Setiap setoran kecil membawa kalian semakin dekat.">
        <x-slot:action>
            <details class="inline-form">
                <summary class="button button-primary">＋ Catat setoran</summary>
                <div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'savings-entries', 'fields' => $forms['savings-entries'], 'item' => null])</div>
            </details>
        </x-slot:action>
    </x-page-heading>
    @php
        $saved = (int) $items->sum('amount');
        $target = (int) $wedding->savings_target;
        $remaining = max(0, $target - $saved);
        $percent = $target ? min(100, (int) round($saved / $target * 100)) : 0;
        $monthsLeft = max(1, (int) ceil(now()->diffInDays($wedding->wedding_date ?? now()->addMonth()) / 30));
    @endphp
    <section class="card savings-hero">
        <div class="savings-progress">
            <div class="savings-ring" style="--progress:{{ $percent * 3.6 }}deg"><span>{{ $percent }}%</span></div>
            <div class="savings-copy"><div class="tiny-label">SUDAH TERKUMPUL</div><strong><x-money :value="$saved" /></strong><p>dari target <x-money :value="$target" /><br>{{ $remaining ? 'Masih perlu Rp'.number_format($remaining, 0, ',', '.').'.' : 'Target tabungan tercapai. Alhamdulillah!' }}</p></div>
        </div>
        <div class="savings-needed"><small>Rata-rata yang perlu disisihkan</small><strong>Rp{{ number_format((int) ceil($remaining / $monthsLeft / 1000) * 1000, 0, ',', '.') }}<small> / bulan</small></strong><small>Perkiraan {{ $monthsLeft }} bulan menuju hari-H</small></div>
    </section>
    <div class="side-comparison">
        @foreach (['groom' => $wedding->groom_name, 'bride' => $wedding->bride_name] as $side => $name)
            @php($sideTotal = (int) $items->where('owner_side', $side)->sum('amount'))
            <div class="card side-card"><div class="side-card-head"><span class="side-person"><i class="person-dot {{ $side === 'bride' ? 'bride' : '' }}"></i>{{ $name }}</span><span class="tiny-label">TERKUMPUL</span></div><strong><x-money :value="$sideTotal" /></strong><div class="progress-track" style="margin-top:12px"><div class="progress-fill {{ $side === 'bride' ? 'rose' : '' }}" style="width:{{ $target ? min(100, $sideTotal / $target * 100) : 0 }}%"></div></div></div>
        @endforeach
    </div>
    <div class="section-head"><h2 class="section-title">Riwayat setoran</h2><span class="small muted">{{ $items->count() }} transaksi</span></div>
    <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
        <thead><tr><th>Tanggal</th><th>Disetor oleh</th><th>Nominal</th><th>Aksi</th></tr></thead>
        <tbody>
            @forelse ($items as $item)
                <tr><td data-label="Tanggal">{{ $item->month?->translatedFormat('F Y') }}</td><td data-label="Disetor oleh">{{ $item->owner_side === 'bride' ? $wedding->bride_name : $wedding->groom_name }}</td><td data-label="Nominal"><strong><x-money :value="$item->amount" /></strong></td><td data-label="Aksi"><details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'savings-entries', 'fields' => $forms['savings-entries'], 'item' => $item])</div></details><form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'savings-entries', 'id' => $item->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form></td></tr>
            @empty
                <tr><td colspan="4"><div class="empty-state"><strong>Belum ada setoran</strong><p>Catat setoran pertama untuk memulai progres.</p></div></td></tr>
            @endforelse
        </tbody>
    </table></div></div>
@endsection

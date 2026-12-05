@extends('layouts.planner')

@section('content')
    <x-page-heading title="Anggaran pernikahan" subtitle="Semua biaya dan pembayaran, tersusun tanpa hitungan yang membingungkan.">
        <x-slot:action>
            <details class="inline-form">
                <summary class="button button-primary">＋ Tambah anggaran</summary>
                <div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'budget-items', 'fields' => $forms['budget-items'], 'item' => null])</div>
            </details>
        </x-slot:action>
    </x-page-heading>
    @php
        $totalDue = (int) $budgetItems->sum('amount_due');
        $totalPaid = (int) $budgetItems->sum(fn ($item) => $item->payments->sum('amount'));
        $eventFilter = request('event', 'all');
        $visibleItems = $eventFilter === 'all' ? $items : $items->where('event', $eventFilter);
    @endphp
    <div class="summary-strip">
        <div class="card summary-item"><small>Total tagihan</small><strong><x-money :value="$totalDue" /></strong></div>
        <div class="card summary-item"><small>Sudah dibayar</small><strong><x-money :value="$totalPaid" /></strong></div>
        <div class="card summary-item"><small>Sisa tagihan</small><strong><x-money :value="$totalDue - $totalPaid" /></strong></div>
        <div class="card summary-item"><small>Target anggaran</small><strong><x-money :value="$wedding->total_budget" /></strong></div>
    </div>
    @if ($totalDue > $wedding->total_budget)
        <div class="budget-warning"><span>!</span><span>Total anggaran melewati target sebesar <strong><x-money :value="$totalDue - $wedding->total_budget" /></strong>. Tinjau kembali pos yang masih bisa disesuaikan.</span></div>
    @endif
    <div class="section-head" style="margin-top:22px"><h2 class="section-title">Rincian pengeluaran</h2><span class="small muted">{{ $visibleItems->count() }} item tercatat</span></div>
    <div class="event-tabs">
        @foreach (['all' => 'Semua acara', 'lamaran' => 'Lamaran', 'akad' => 'Akad', 'resepsi' => 'Resepsi'] as $value => $label)
            <a class="event-tab {{ $eventFilter === $value ? 'active' : '' }}" href="{{ route('planner.budget', ['event' => $value]) }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="card data-list">
        <div class="table-wrap">
            <table class="responsive-table">
                <thead><tr><th>Item / acara</th><th>Tagihan</th><th>Sudah dibayar</th><th>Sisa</th><th>Jatuh tempo</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($visibleItems as $item)
                        @php
                            $paid = (int) $item->payments->sum('amount');
                            $remaining = (int) $item->amount_due - $paid;
                            $pct = $item->amount_due ? min(100, (int) round($paid / $item->amount_due * 100)) : 0;
                            $isSettled = $item->amount_due > 0 && $paid >= $item->amount_due;
                        @endphp
                        <tr>
                            <td data-label="Item / acara"><div class="budget-row-title"><i class="budget-color"></i><div><strong class="completed-item-title {{ $isSettled ? 'is-completed' : '' }}">{{ $item->name }}</strong><small>{{ $item->category }} · {{ ucfirst($item->event) }}{{ $item->vendor ? ' · '.$item->vendor->name : '' }}</small></div></div></td>
                            <td data-label="Tagihan"><x-money :value="$item->amount_due" /></td>
                            <td data-label="Sudah dibayar"><div class="progress-cell"><div class="progress-track"><div class="progress-fill" style="width: {{ $pct }}%"></div></div><small>{{ $pct }}%</small></div><strong><x-money :value="$paid" /></strong></td>
                            <td data-label="Sisa"><strong><x-money :value="$remaining" /></strong></td>
                            <td data-label="Jatuh tempo">{{ $item->due_date?->translatedFormat('j M Y') ?? '—' }}</td>
                            <td data-label="Aksi" class="row-actions">
                                <details class="inline-form"><summary class="button button-quiet button-small">＋ Bayar</summary><div class="form-popover">
                                    <form method="POST" action="{{ route('planner.payments.store', $item->id) }}">
                                        @csrf
                                        <div class="form-grid">
                                            <div class="form-field"><label for="type-{{ $item->id }}">Jenis pembayaran</label><select id="type-{{ $item->id }}" name="type" required><option value="dp">DP</option><option value="termin">Termin</option><option value="lunas">Lunas</option></select></div>
                                            <div class="form-field"><label for="amount-{{ $item->id }}">Nominal (Rupiah)</label><input id="amount-{{ $item->id }}" name="amount" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="1000" required></div>
                                            <div class="form-field"><label for="date-{{ $item->id }}">Tanggal</label><input id="date-{{ $item->id }}" name="paid_at" type="date" value="{{ now()->toDateString() }}" required></div>
                                            <div class="form-field full"><label for="note-{{ $item->id }}">Catatan</label><textarea id="note-{{ $item->id }}" name="note"></textarea></div>
                                        </div>
                                        <div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Simpan pembayaran</button></div>
                                    </form>
                                </div></details>
                                <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'budget-items', 'fields' => $forms['budget-items'], 'item' => $item])</div></details>
                                <form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'budget-items', 'id' => $item->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                                @if ($item->payments->isNotEmpty())
                                    <button class="text-button" type="button" data-open-dialog="payment-history-{{ $item->id }}">Riwayat</button>
                                    <dialog id="payment-history-{{ $item->id }}" class="app-dialog payment-history-dialog" aria-labelledby="payment-history-title-{{ $item->id }}">
                                        <div class="dialog-body">
                                            <div class="payment-history-heading">
                                                <div>
                                                    <p class="dialog-eyebrow">RINCIAN TRANSAKSI</p>
                                                    <h2 id="payment-history-title-{{ $item->id }}" class="dialog-title">Riwayat pembayaran</h2>
                                                </div>
                                                <form method="dialog" class="payment-history-close" data-native-navigation>
                                                    <button class="icon-button dialog-close" type="submit" aria-label="Tutup riwayat pembayaran">×</button>
                                                </form>
                                            </div>
                                            <p class="dialog-desc">{{ $item->name }} · {{ ucfirst($item->event) }}</p>
                                            <div class="payment-history-list">
                                                @foreach ($item->payments as $payment)
                                                    <div class="payment-history-row">
                                                        <div class="payment-history-details">
                                                            <span class="payment-history-type">{{ strtoupper($payment->type) }}</span>
                                                            <time datetime="{{ $payment->paid_at?->toDateString() }}">{{ $payment->paid_at?->translatedFormat('j M Y') ?? 'Tanggal tidak tersedia' }}</time>
                                                        </div>
                                                        <strong><x-money :value="$payment->amount" /></strong>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </dialog>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><strong>Belum ada anggaran</strong><p>Tambahkan item pertama atau terapkan skenario budget.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

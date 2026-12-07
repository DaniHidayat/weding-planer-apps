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
        $paidItems = $budgetItems->filter(fn ($item) => (int) $item->payments->sum('amount') >= (int) $item->amount_due)->count();
        $unpaidItems = $budgetItems->count() - $paidItems;
        $paymentProgress = $totalDue > 0 ? min(100, (int) round($totalPaid / $totalDue * 100)) : 0;
        $targetBudget = (int) $wedding->total_budget;
        $targetProgress = $targetBudget > 0 ? (int) round($totalDue / $targetBudget * 100) : null;
        $targetProgressBar = $targetProgress === null ? 0 : min(100, $targetProgress);
        $isOverTarget = $targetBudget > 0 && $totalDue > $targetBudget;
        $eventFilter = request('event', 'all');
        $visibleItems = $eventFilter === 'all' ? $items : $items->where('event', $eventFilter);
    @endphp
    <div class="summary-strip">
        <div class="card summary-item">
            <small>Total tagihan</small>
            <strong><x-money :value="$totalDue" /></strong>
            <span class="summary-item-detail">{{ $budgetItems->count() }} item pengeluaran di semua acara</span>
        </div>
        <div class="card summary-item">
            <small>Sudah dibayar</small>
            <strong><x-money :value="$totalPaid" /></strong>
            <div class="summary-progress" role="progressbar" aria-label="Persentase pembayaran anggaran" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $paymentProgress }}">
                <span class="summary-progress-fill" style="width: {{ $paymentProgress }}%"></span>
            </div>
            <span class="summary-item-detail">{{ $paymentProgress }}% terbayar · {{ $paidItems }} item lunas</span>
        </div>
        <div class="card summary-item">
            <small>Sisa tagihan</small>
            <strong><x-money :value="$totalDue - $totalPaid" /></strong>
            <span class="summary-item-detail">{{ $unpaidItems }} item belum lunas</span>
        </div>
        <div class="card summary-item">
            <small>Target anggaran</small>
            <strong><x-money :value="$targetBudget" /></strong>
            @if ($targetProgress === null)
                <span class="summary-item-detail">Target belum diatur</span>
            @else
                <div class="summary-progress" role="progressbar" aria-label="Anggaran digunakan dari target" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $targetProgressBar }}" aria-valuetext="{{ $targetProgress }}% dari target">
                    <span class="summary-progress-fill {{ $isOverTarget ? 'is-over' : '' }}" style="width: {{ $targetProgressBar }}%"></span>
                </div>
                <span class="summary-item-detail">{{ $isOverTarget ? 'Melebihi target' : 'Terpakai' }} {{ $targetProgress }}%{{ $isOverTarget ? ' · Rp'.number_format($totalDue - $targetBudget, 0, ',', '.').' di atas target' : '' }}</span>
            @endif
        </div>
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
    <x-table-search target="budget-items-table" aria-label="Cari anggaran" />
    <div class="card data-list">
        <div class="table-wrap">
            <table id="budget-items-table" class="responsive-table">
                <thead><tr><th>Item / acara</th><th>Tagihan</th><th>Sudah dibayar</th><th>Sisa</th><th>Jatuh tempo</th><th>Aksi</th></tr></thead>
                <tbody>
                    @foreach ($visibleItems as $item)
                        @php
                            $paid = (int) $item->payments->sum('amount');
                            $remaining = (int) $item->amount_due - $paid;
                            $pct = $item->amount_due ? min(100, (int) round($paid / $item->amount_due * 100)) : 0;
                            $isSettled = $item->amount_due > 0 && $paid >= $item->amount_due;
                        @endphp
                        <tr data-table-search-row>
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
                                            <div class="form-field"><label for="amount-{{ $item->id }}">Nominal</label><span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input id="amount-{{ $item->id }}" name="amount" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="1000" required></span></div>
                                            <div class="form-field"><label for="date-{{ $item->id }}">Tanggal</label><input id="date-{{ $item->id }}" name="paid_at" type="date" value="{{ now()->toDateString() }}" required></div>
                                            <div class="form-field full"><label for="note-{{ $item->id }}">Catatan</label><textarea id="note-{{ $item->id }}" name="note"></textarea></div>
                                        </div>
                                        <div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Simpan pembayaran</button></div>
                                    </form>
                                </div></details>
                                @include('planner.partials.resource-edit-dialog', ['resource' => 'budget-items', 'fields' => $forms['budget-items'], 'item' => $item])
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
                    @endforeach
                    <x-table-empty-state
                        :colspan="6"
                        :has-rows="$visibleItems->isNotEmpty()"
                        title="Belum ada anggaran"
                        description="Tambahkan item pertama atau terapkan skenario budget."
                    />
                </tbody>
            </table>
        </div>
    </div>
@endsection

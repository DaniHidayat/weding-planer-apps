@extends('layouts.admin', ['pageTitle' => 'Order Premium'])

@section('content')
    <x-page-heading title="Order Premium" subtitle="Pantau pembayaran Premium otomatis lewat Midtrans dan periksa ulang status transaksi bila notifikasi belum masuk." />

    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Pembayaran Premium otomatis</h2>
        <p class="page-subtitle">Tombol cek ulang mengambil status terbaru langsung dari Midtrans Status API lalu memprosesnya dengan logika yang sama seperti webhook. Aktivasi manual tetap dapat dilakukan dari menu Status Premium.</p>
    </section>

    <form method="GET" action="{{ route('admin.pro-orders.index') }}" class="admin-user-filter admin-pro-filter">
        <input name="q" value="{{ $search }}" placeholder="Cari order ID, transaksi, nama, atau email" aria-label="Cari order" maxlength="100">
        <select name="status" aria-label="Filter status">
            <option value="">Semua status</option>
            @foreach ($statuses as $statusOption)
                <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ ucfirst($statusOption) }}</option>
            @endforeach
        </select>
        <button class="button button-primary" type="submit">Filter</button>
        @if ($search !== '' || $status !== '')
            <a class="button button-quiet" href="{{ route('admin.pro-orders.index') }}">Reset</a>
        @endif
    </form>

    <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
        <thead><tr><th>Order</th><th>Rencana &amp; Pengguna</th><th>Nominal &amp; Mode</th><th>Status</th><th>Waktu</th><th>Aksi</th></tr></thead>
        <tbody>@forelse ($orders as $order)
            @php
                $badgeClass = match ($order->status) {
                    'paid' => 'pro',
                    'pending' => 'in_progress',
                    'failed', 'refunded' => 'overdue',
                    default => 'todo',
                };
                $raw = is_array($order->raw_notification) ? $order->raw_notification : null;
                $rawStatus = strtolower((string) ($raw['transaction_status'] ?? ''));
            @endphp
            <tr>
                <td data-label="Order">
                    <strong>{{ $order->order_id }}</strong>
                    @if ($order->transaction_id)
                        <small class="admin-subline">Transaksi Midtrans: {{ $order->transaction_id }}</small>
                    @endif
                    @if ($order->payment_type)
                        <small class="admin-subline">Metode: {{ $order->payment_type }}</small>
                    @endif
                </td>
                <td data-label="Rencana &amp; Pengguna">
                    @if ($order->wedding)
                        <strong>{{ $order->wedding->groom_name }} &amp; {{ $order->wedding->bride_name }}</strong>
                    @else
                        <strong>Rencana tidak ditemukan</strong>
                    @endif
                    @if ($order->user)
                        <small class="admin-subline">{{ $order->user->name }} &middot; {{ $order->user->email ?: 'Tanpa email' }}</small>
                    @else
                        <small class="admin-subline">Pengguna tidak ditemukan</small>
                    @endif
                </td>
                <td data-label="Nominal &amp; Mode">
                    <strong>Rp {{ number_format((int) $order->amount, 0, ',', '.') }}</strong>
                    <small class="admin-subline">Mode {{ $order->mode }}</small>
                </td>
                <td data-label="Status">
                    <div class="admin-pro-cell">
                        <span class="status-badge {{ $badgeClass }}">{{ ucfirst($order->status) }}</span>
                        @if ($rawStatus === 'partial_refund')
                            <small class="admin-subline">Partial refund tercatat &mdash; perlu ditinjau</small>
                        @endif
                        @if ($raw)
                            <details>
                                <summary>Lihat notifikasi terakhir</summary>
                                <pre class="admin-pro-raw">{{ json_encode($raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                            </details>
                        @endif
                    </div>
                </td>
                <td data-label="Waktu">
                    <small class="admin-subline">Dibuat {{ $order->created_at?->translatedFormat('j F Y, H:i') ?? '-' }}</small>
                    @if ($order->paid_at)
                        <small class="admin-subline">Dibayar {{ $order->paid_at->translatedFormat('j F Y, H:i') }}</small>
                    @else
                        <small class="admin-subline">Belum ada waktu pembayaran</small>
                    @endif
                </td>
                <td data-label="Aksi">
                    <div class="admin-pro-actions">
                        <form method="POST" action="{{ route('admin.pro-orders.recheck', $order) }}">
                            @csrf
                            <button class="button button-primary button-small" type="submit">Cek ulang</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <x-table-empty-state
                :colspan="6"
                title="Order tidak ditemukan"
                :description="$search !== '' || $status !== '' ? 'Tidak ada order yang cocok dengan filter tersebut.' : 'Belum ada order pembayaran Premium otomatis.'"
            />
        @endforelse</tbody>
    </table></div></div>
    <div class="admin-pagination">{{ $orders->links('admin.partials.pagination') }}</div>
@endsection

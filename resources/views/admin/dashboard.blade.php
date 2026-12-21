@extends('layouts.admin', ['pageTitle' => 'Ringkasan'])

@section('content')
    <section class="admin-dashboard-header">
        <div>
            <p class="admin-dashboard-eyebrow">ADMINISTRASI</p>
            <h1>Ringkasan operasional</h1>
            <p>Pantau pertumbuhan akun, rencana pernikahan, dan master data dalam satu tampilan.</p>
        </div>
        <div class="admin-dashboard-status">
            <span class="admin-live-status"><i></i> Sistem aktif</span>
            <time datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('d M Y') }}</time>
        </div>
    </section>

    <section class="admin-kpi-grid" aria-label="Ringkasan data utama">
        <a class="admin-kpi-card" href="{{ route('admin.users.index') }}">
            <span class="admin-kpi-icon blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <span class="admin-kpi-copy"><small>Total akun</small><strong>{{ number_format($counts['users']) }}</strong><em>{{ number_format($counts['customers']) }} customer</em></span>
            <span class="admin-kpi-arrow" aria-hidden="true">→</span>
        </a>
        <article class="admin-kpi-card">
            <span class="admin-kpi-icon rose" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78Z"/></svg>
            </span>
            <span class="admin-kpi-copy"><small>Total rencana</small><strong>{{ number_format($analytics['stats']['weddings']) }}</strong><em>{{ number_format($analytics['stats']['upcoming_90_days']) }} dalam 90 hari</em></span>
        </article>
        <a class="admin-kpi-card" href="{{ route('admin.master-data.index', 'cities') }}">
            <span class="admin-kpi-icon green" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
            </span>
            <span class="admin-kpi-copy"><small>Kota venue</small><strong>{{ number_format($counts['cities']) }}</strong><em>{{ number_format($analytics['stats']['cities_in_use']) }} digunakan</em></span>
            <span class="admin-kpi-arrow" aria-hidden="true">→</span>
        </a>
        <a class="admin-kpi-card" href="{{ route('admin.master-data.index', 'vendors') }}">
            <span class="admin-kpi-icon gold" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"/></svg>
            </span>
            <span class="admin-kpi-copy"><small>Katalog vendor</small><strong>{{ number_format($counts['vendors']) }}</strong><em>{{ number_format($counts['vendor_categories']) }} kategori</em></span>
            <span class="admin-kpi-arrow" aria-hidden="true">→</span>
        </a>
        <a class="admin-kpi-card" href="{{ route('admin.master-data.index', 'gift-templates') }}">
            <span class="admin-kpi-icon purple" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="10" width="18" height="11" rx="2"/><path d="M12 10v11M2 7h20v3H2zM12 7C9.2 7 7 6 7 4.5S9 2 12 7Zm0 0c2.8 0 5-1 5-2.5S15 2 12 7Z"/></svg>
            </span>
            <span class="admin-kpi-copy"><small>Template seserahan</small><strong>{{ number_format($counts['gift_templates']) }}</strong><em>Master item bersama</em></span>
            <span class="admin-kpi-arrow" aria-hidden="true">→</span>
        </a>
        <a class="admin-kpi-card" href="{{ route('admin.master-data.index', 'budget-scenarios') }}">
            <span class="admin-kpi-icon gold" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h2M14 11h2M8 15h2M14 15h2"/></svg>
            </span>
            <span class="admin-kpi-copy"><small>Skenario anggaran</small><strong>{{ number_format($counts['budget_scenarios']) }}</strong><em>Template alokasi budget</em></span>
            <span class="admin-kpi-arrow" aria-hidden="true">→</span>
        </a>
    </section>

    <section class="admin-dashboard-section" aria-labelledby="quick-actions-title">
        <div class="admin-section-heading">
            <div><h2 id="quick-actions-title">Akses cepat</h2><p>Tindakan yang paling sering digunakan oleh administrator.</p></div>
        </div>
        <div class="admin-quick-grid">
            <a href="{{ route('admin.users.index') }}" class="admin-quick-action"><span>Kelola pengguna</span><small>Tambah atau perbarui akun</small><b>→</b></a>
            <a href="{{ route('admin.master-data.index', 'vendors') }}" class="admin-quick-action"><span>Kelola vendor</span><small>Perbarui katalog vendor</small><b>→</b></a>
            <a href="{{ route('admin.master-data.index', 'cities') }}" class="admin-quick-action"><span>Tambah kota venue</span><small>Perluas pilihan lokasi</small><b>→</b></a>
            <a href="{{ route('admin.settings') }}" class="admin-quick-action"><span>Pengaturan situs</span><small>Atur tautan dan informasi</small><b>→</b></a>
        </div>
    </section>

    <section class="admin-dashboard-section" aria-labelledby="admin-analytics-title">
        <div class="admin-section-heading">
            <div><h2 id="admin-analytics-title">Analitik aplikasi</h2><p>Ringkasan pertumbuhan akun dan rencana pernikahan.</p></div>
            <span class="admin-period-pill">6 bulan terakhir</span>
        </div>

        <div class="admin-insight-grid">
            <article class="admin-insight-card">
                <small>Total rencana</small><strong>{{ number_format($analytics['stats']['weddings']) }}</strong>
            </article>
            <article class="admin-insight-card">
                <small>Tanggal terisi</small><strong>{{ number_format($analytics['stats']['dated_weddings']) }}</strong>
            </article>
            <article class="admin-insight-card">
                <small>Pernikahan dalam 90 hari</small><strong>{{ number_format($analytics['stats']['upcoming_90_days']) }}</strong>
            </article>
            <article class="admin-insight-card">
                <small>Kota venue digunakan</small><strong>{{ number_format($analytics['stats']['cities_in_use']) }}</strong>
            </article>
        </div>

        <div class="admin-analytics-grid">
            <section class="admin-analytics-panel">
                <div class="admin-analytics-panel-heading">
                    <div><h3>Pertumbuhan akun & rencana</h3><p>Customer baru dan rencana yang dibuat per bulan.</p></div>
                </div>
                <div class="admin-chart-legend" aria-hidden="true">
                    <span><i class="customer-legend"></i>Akun customer</span>
                    <span><i class="wedding-legend"></i>Rencana</span>
                </div>
                <div class="admin-monthly-chart" role="list">
                    @foreach ($analytics['growth'] as $month)
                        <div class="admin-month-column" role="listitem" aria-label="{{ $month['label'] }}: {{ $month['customers'] }} akun baru, {{ $month['weddings'] }} rencana baru">
                            <div class="admin-month-bars" aria-hidden="true">
                                <span class="admin-month-bar customers" style="height: {{ $month['customer_height'] }}%"></span>
                                <span class="admin-month-bar weddings" style="height: {{ $month['wedding_height'] }}%"></span>
                            </div>
                            <strong>{{ $month['label'] }}</strong>
                            <small>{{ $month['customers'] }} / {{ $month['weddings'] }}</small>
                        </div>
                    @endforeach
                </div>
                <p class="admin-chart-footnote">Angka: akun baru / rencana dibuat.</p>
            </section>

            <section class="admin-analytics-panel">
                <div class="admin-analytics-panel-heading">
                    <div><h3>Jadwal pernikahan</h3><p>Tanggal pernikahan enam bulan ke depan.</p></div>
                </div>
                <div class="admin-analytics-list" role="list">
                    @foreach ($analytics['upcoming_months'] as $month)
                        <div class="admin-analytics-row" role="listitem" aria-label="{{ $month['label'] }}: {{ $month['count'] }} pernikahan">
                            <div class="admin-analytics-row-heading"><span>{{ $month['label'] }}</span><strong>{{ $month['count'] }}</strong></div>
                            <div class="admin-analytics-track" aria-hidden="true"><span style="width: {{ $month['width'] }}%"></span></div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="admin-analytics-panel admin-analytics-panel-wide">
                <div class="admin-analytics-panel-heading">
                    <div><h3>Kota venue populer</h3><p>Lima kota dengan rencana pernikahan terbanyak.</p></div>
                </div>
                <div class="admin-city-grid">
                    @forelse ($analytics['top_cities'] as $city)
                        <div class="admin-analytics-row admin-city-row" aria-label="{{ $city->name }}: {{ $city->wedding_count }} rencana">
                            <div class="admin-analytics-row-heading"><span>{{ $city->name }}</span><strong>{{ $city->wedding_count }}</strong></div>
                            <div class="admin-analytics-track" aria-hidden="true"><span style="width: {{ $city->width }}%"></span></div>
                        </div>
                    @empty
                        <p class="admin-analytics-empty">Belum ada rencana dengan kota venue yang dipilih.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </section>

    @if ($counts['cities'] === 0)
        <div class="admin-notice">
            <div><strong>Langkah awal diperlukan</strong><p>Tambahkan kota venue terlebih dahulu agar customer dapat membuat rencana pernikahan.</p></div>
            <a class="button button-primary" href="{{ route('admin.master-data.index', 'cities') }}">Tambah kota venue</a>
        </div>
    @endif
@endsection

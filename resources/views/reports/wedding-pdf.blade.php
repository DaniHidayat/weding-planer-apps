@php
    $rupiah = function (int $amount): string {
        $sign = $amount < 0 ? '-' : '';

        return $sign.'Rp '.number_format(abs($amount), 0, ',', '.');
    };
    $hasSections = $sections !== [];
    $emptyText = 'Belum ada data';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pernikahan</title>
    <style>
        @page { margin: 34px 36px 58px; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #2b302f; font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; line-height: 1.5; }
        h1, h2, h3, p { margin: 0; }
        .cover { padding: 150px 24px 0; text-align: center; }
        .cover.cover-break { page-break-after: always; }
        .cover-eyebrow { margin-bottom: 18px; color: #7d8a84; font-size: 10px; font-weight: bold; letter-spacing: 2.4px; text-transform: uppercase; }
        .cover h1 { color: #263a33; font-size: 31px; font-weight: normal; line-height: 1.25; word-wrap: break-word; }
        .cover h1 .amp { color: #b08d57; }
        .cover-date { margin-top: 20px; color: #3f4c47; font-size: 14px; }
        .cover-city { margin-top: 4px; color: #6b7772; font-size: 12px; }
        .cover-rule { width: 72px; height: 2px; margin: 28px auto; background: #b08d57; }
        .cover-meta { color: #7d8a84; font-size: 9.5px; }
        .report-section { margin-bottom: 24px; page-break-inside: auto; }
        .section-title { margin-bottom: 12px; padding-bottom: 6px; border-bottom: 1px solid #d9e0dc; color: #263a33; font-size: 16px; font-weight: normal; }
        .section-title .section-number { display: inline-block; width: 26px; color: #b08d57; font-size: 10px; font-weight: bold; letter-spacing: 1px; vertical-align: middle; }
        .sub-title { margin: 14px 0 6px; color: #46534e; font-size: 10px; font-weight: bold; }
        .empty { padding: 10px 12px; border: 1px dashed #cfd8d3; border-radius: 6px; background: #f7f9f8; color: #7d8a84; font-size: 9.5px; }
        .summary-table { width: 100%; margin-bottom: 6px; border-collapse: separate; border-spacing: 8px 0; table-layout: fixed; }
        .summary-table td { width: 33.33%; padding: 10px 12px; border: 1px solid #dfe6e2; border-radius: 6px; background: #f7f9f8; vertical-align: top; }
        .summary-label { display: block; margin-bottom: 3px; color: #7d8a84; font-size: 8px; letter-spacing: .4px; text-transform: uppercase; }
        .summary-value { display: block; color: #263a33; font-size: 12px; font-weight: bold; word-wrap: break-word; }
        table.data { width: 100%; border-collapse: collapse; table-layout: auto; }
        table.data thead { display: table-header-group; }
        table.data th { padding: 6px 8px; border-bottom: 1px solid #b9c6c0; background: #eef3f1; color: #3f4c47; font-size: 8.5px; font-weight: bold; letter-spacing: .3px; text-align: left; text-transform: uppercase; }
        table.data td { padding: 6px 8px; border-bottom: 1px solid #e3e9e6; font-size: 9px; text-align: left; vertical-align: top; word-wrap: break-word; }
        table.data tbody tr { page-break-inside: avoid; }
        table.data tr.total-row td { border-top: 1px solid #b9c6c0; background: #f7f9f8; font-weight: bold; }
        table.data th.num, table.data td.num { text-align: right; white-space: nowrap; }
        .muted { color: #7d8a84; }
        .report-footer-note { margin-top: 18px; color: #8b9691; font-size: 8px; text-align: center; }
    </style>
</head>
<body>
    <div class="cover{{ $hasSections ? ' cover-break' : '' }}">
        <p class="cover-eyebrow">Laporan Persiapan Pernikahan</p>
        <h1>{{ $cover['groom_name'] }} <span class="amp">&amp;</span> {{ $cover['bride_name'] }}</h1>
        <p class="cover-date">{{ $cover['wedding_date_label'] }}</p>
        <p class="cover-city">{{ $cover['city'] }}</p>
        <div class="cover-rule"></div>
        <p class="cover-meta">Dibuat pada {{ $cover['generated_at_label'] }}</p>
    </div>

    @if (in_array('budget', $sections, true) && $budget !== null)
        <section class="report-section">
            <h2 class="section-title"><span class="section-number">01</span> Anggaran</h2>
            @if (! $budget['has_data'])
                <p class="empty">{{ $emptyText }}</p>
            @else
                <table class="summary-table">
                    <tr>
                        <td>
                            <span class="summary-label">Total tagihan</span>
                            <span class="summary-value">{{ $rupiah($budget['amount_due']) }}</span>
                        </td>
                        <td>
                            <span class="summary-label">Sudah dibayar</span>
                            <span class="summary-value">{{ $rupiah($budget['total_paid']) }}</span>
                        </td>
                        <td>
                            <span class="summary-label">Sisa tagihan</span>
                            <span class="summary-value">{{ $rupiah($budget['remaining']) }}</span>
                        </td>
                    </tr>
                </table>

                <h3 class="sub-title">Rincian per acara</h3>
                <table class="data">
                    <thead>
                        <tr>
                            <th>Acara</th>
                            <th class="num">Total tagihan</th>
                            <th class="num">Sudah dibayar</th>
                            <th class="num">Sisa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($budget['by_event'] as $event)
                            <tr>
                                <td>{{ $event['event_label'] }}</td>
                                <td class="num">{{ $rupiah($event['amount_due']) }}</td>
                                <td class="num">{{ $rupiah($event['total_paid']) }}</td>
                                <td class="num">{{ $rupiah($event['remaining']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endif

    @if (in_array('vendors', $sections, true) && $vendors !== null)
        <section class="report-section">
            <h2 class="section-title"><span class="section-number">02</span> Vendor</h2>
            @if (! $vendors['has_data'])
                <p class="empty">{{ $emptyText }}</p>
            @else
                <table class="data">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Nama</th>
                            <th>Telepon</th>
                            <th>PIC</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($vendors['rows'] as $vendor)
                            <tr>
                                <td>{{ $vendor['category'] }}</td>
                                <td>{{ $vendor['name'] }}</td>
                                <td>{{ $vendor['phone'] ?? '-' }}</td>
                                <td>{{ $vendor['pic'] ?? '-' }}</td>
                                <td>{{ $vendor['status_label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endif

    @if (in_array('guests', $sections, true) && $guests !== null)
        <section class="report-section">
            <h2 class="section-title"><span class="section-number">03</span> Tamu</h2>
            @if (! $guests['has_data'])
                <p class="empty">{{ $emptyText }}</p>
            @else
                <h3 class="sub-title">Ringkasan per sisi</h3>
                <table class="data">
                    <thead>
                        <tr>
                            <th>Sisi</th>
                            <th class="num">Jumlah tamu</th>
                            <th class="num">Total orang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($guests['by_side'] as $side)
                            <tr>
                                <td>{{ $side['label'] }}</td>
                                <td class="num">{{ number_format($side['guests'], 0, ',', '.') }}</td>
                                <td class="num">{{ number_format($side['pax'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="total-row">
                            <td>Total</td>
                            <td class="num">{{ number_format($guests['total_guests'], 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($guests['total_pax'], 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>

                <h3 class="sub-title">Ringkasan per kategori</h3>
                <table class="data">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="num">Jumlah tamu</th>
                            <th class="num">Total orang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($guests['by_category'] as $category)
                            <tr>
                                <td>{{ $category['label'] }}</td>
                                <td class="num">{{ number_format($category['guests'], 0, ',', '.') }}</td>
                                <td class="num">{{ number_format($category['pax'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="total-row">
                            <td>Total</td>
                            <td class="num">{{ number_format($guests['total_guests'], 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($guests['total_pax'], 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>

                @if ($guests['list_included'])
                    <h3 class="sub-title">Daftar nama tamu</h3>
                    @if ($guests['list'] === [])
                        <p class="empty">{{ $emptyText }}</p>
                    @else
                        <table class="data">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Sisi</th>
                                    <th>Kategori</th>
                                    <th class="num">Jumlah orang</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($guests['list'] as $guest)
                                    <tr>
                                        <td>{{ $guest['name'] }}</td>
                                        <td>{{ $guest['side_label'] }}</td>
                                        <td>{{ $guest['category_label'] }}</td>
                                        <td class="num">{{ $guest['pax'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                @endif
            @endif
        </section>
    @endif

    @if (in_array('rundown', $sections, true) && $rundown !== null)
        <section class="report-section">
            <h2 class="section-title"><span class="section-number">04</span> Rundown</h2>
            @if (! $rundown['has_data'])
                <p class="empty">{{ $emptyText }}</p>
            @else
                @foreach ($rundown['groups'] as $group)
                    <h3 class="sub-title">{{ $group['event_label'] }}</h3>
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Jam</th>
                                <th>Acara</th>
                                <th>PIC</th>
                                <th>Keterangan</th>
                                <th>Highlights</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($group['items'] as $item)
                                <tr>
                                    <td>{{ $item['time'] }}</td>
                                    <td>{{ $item['title'] }}</td>
                                    <td>{{ $item['pic'] ?? '-' }}</td>
                                    <td>{{ $item['description'] ?? '-' }}</td>
                                    <td>{{ $item['highlights'] !== '' ? $item['highlights'] : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach
            @endif
        </section>
    @endif

    <p class="report-footer-note">Laporan dibuat otomatis dari data rencana pernikahan.</p>
</body>
</html>

@extends('layouts.planner')

@section('content')
    @php
        $days = $metrics['countdown'];
        $taskProgress = $metrics['tasks_total'] ? (int) round($metrics['tasks_done'] / $metrics['tasks_total'] * 100) : 0;
        $budgetProgress = $metrics['budget_due'] ? (int) round($metrics['budget_paid'] / $metrics['budget_due'] * 100) : 0;
        $savingsProgress = $wedding->savings_target ? min(100, (int) round($metrics['savings'] / $wedding->savings_target * 100)) : 0;
        $documentProgress = $metrics['documents_total'] ? (int) round($metrics['documents_done'] / $metrics['documents_total'] * 100) : 0;
        $selectedCityId = old('venue_city_id', $wedding->venue_city_id);
        $selectedCity = $cities->firstWhere('id', (string) $selectedCityId);
        $selectedCityName = $selectedCity?->name ?? '';
    @endphp
    <x-page-heading title="Ruang persiapanmu" subtitle="Sedikit demi sedikit, menuju hari yang paling berarti.">
        <x-slot:action>
            @can('update', $wedding)
                <button class="button button-quiet" type="button" data-open-dialog="wedding-edit-dialog">✎ Edit detail</button>
                <dialog id="wedding-edit-dialog" class="app-dialog resource-edit-dialog wedding-edit-dialog" aria-labelledby="wedding-edit-title">
                    <form method="dialog" class="dialog-close-form" data-native-navigation>
                        <button class="icon-button dialog-close" type="submit" aria-label="Tutup form edit detail">×</button>
                    </form>
                    <div class="dialog-body">
                        <p class="dialog-eyebrow">DETAIL RENCANA PERNIKAHAN</p>
                        <h2 id="wedding-edit-title" class="dialog-title">Edit detail pernikahan</h2>
                        <p class="dialog-desc">Pastikan informasi pasangan, kota venue, dan target persiapan sudah sesuai.</p>
                        <form method="POST" action="{{ route('planner.wedding.update') }}" data-city-combobox-form>
                            @csrf
                            @method('PATCH')
                            <div class="form-grid">
                                <div class="form-field"><label for="bride_name">Nama calon pengantin wanita</label><input id="bride_name" name="bride_name" value="{{ old('bride_name', $wedding->bride_name) }}" required></div>
                                <div class="form-field"><label for="groom_name">Nama calon pengantin pria</label><input id="groom_name" name="groom_name" value="{{ old('groom_name', $wedding->groom_name) }}" required></div>
                                <div class="form-field"><label for="wedding_date">Tanggal pernikahan</label><input id="wedding_date" name="wedding_date" type="date" value="{{ old('wedding_date', $wedding->wedding_date?->format('Y-m-d')) }}"></div>
                                <div class="form-field city-search-field">
                                    <label for="venue-city-search">Kota venue</label>
                                    <div class="city-combobox" data-city-combobox>
                                        <input
                                            id="venue-city-search"
                                            type="search"
                                            value="{{ $selectedCityName }}"
                                            placeholder="Cari nama kota..."
                                            autocomplete="off"
                                            role="combobox"
                                            aria-autocomplete="list"
                                            aria-haspopup="listbox"
                                            aria-expanded="false"
                                            aria-controls="venue-city-options"
                                            data-city-combobox-input
                                            required
                                        >
                                        <input type="hidden" name="venue_city_id" value="{{ $selectedCityId }}" data-city-combobox-value>
                                        <div id="venue-city-options" class="city-combobox-options" role="listbox" aria-label="Hasil pencarian kota" data-city-combobox-options hidden>
                                            <p class="city-combobox-message" data-city-combobox-prompt hidden>Ketik minimal 1 karakter untuk mencari kota.</p>
                                            @foreach ($cities as $city)
                                                <button
                                                    class="city-combobox-option"
                                                    type="button"
                                                    role="option"
                                                    aria-selected="{{ (string) $selectedCityId === (string) $city->id ? 'true' : 'false' }}"
                                                    data-city-combobox-option
                                                    data-value="{{ $city->id }}"
                                                    data-label="{{ $city->name }}"
                                                >{{ $city->name }}</button>
                                            @endforeach
                                            <p class="city-combobox-message" data-city-combobox-empty hidden>Tidak ada kota yang cocok.</p>
                                        </div>
                                    </div>
                                    @error('venue_city_id')<small class="form-field-error">{{ $message }}</small>@enderror
                                </div>
                                <div class="form-field"><label for="total_budget">Target anggaran</label><span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input id="total_budget" name="total_budget" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" value="{{ number_format((int) old('total_budget', $wedding->total_budget), 0, ',', '.') }}" required></span></div>
                                <div class="form-field"><label for="savings_target">Target tabungan</label><span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input id="savings_target" name="savings_target" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" value="{{ number_format((int) old('savings_target', $wedding->savings_target), 0, ',', '.') }}" required></span></div>
                            </div>
                            <div class="dialog-actions">
                                <button class="button button-quiet" type="button" data-cancel-details>Batal</button>
                                <button class="button button-primary" type="submit">Simpan detail</button>
                            </div>
                        </form>
                    </div>
                </dialog>
                @if ($errors->hasAny(['bride_name', 'groom_name', 'wedding_date', 'venue_city_id', 'total_budget', 'savings_target']))
                    <script>
                        document.getElementById('wedding-edit-dialog')?.showModal();
                    </script>
                @endif
            @endcan
        </x-slot:action>
    </x-page-heading>

    @if (session('timeline_reschedule_available'))
        <aside class="timeline-reschedule-prompt" role="status">
            <div>
                <strong>Tanggal pernikahan berubah</strong>
                <p>Jadwalkan ulang tugas yang belum selesai sampai tanggal pernikahan yang baru? Tugas yang sudah selesai tetap.</p>
            </div>
            <div class="timeline-reschedule-actions">
                <form method="POST" action="{{ route('planner.timeline.reschedule') }}">
                    @csrf
                    <button class="button button-primary button-small" type="submit">Jadwalkan ulang</button>
                </form>
                <a class="button button-quiet button-small" href="{{ route('planner.timeline') }}">Biarkan dulu</a>
            </div>
        </aside>
    @endif

    <section class="hero-card">
        <div class="hero-copy">
            <div class="hero-kicker">Perjalanan menuju hari bahagia</div>
            <div class="hero-title">{{ $wedding->bride_name }} <span style="color:#b18b5b">&</span> {{ $wedding->groom_name }}</div>
            <p class="hero-subtitle">Satu perjalanan, banyak momen indah yang sedang disiapkan.</p>
            <div class="hero-date">▦ &nbsp;{{ $wedding->wedding_date?->translatedFormat('j F Y') ?? 'Tanggal belum ditentukan' }}</div>
        </div>
        <div class="countdown-box">
            <span class="countdown-number">{{ $days === null ? '—' : max(0, $days) }}</span>
            <span class="countdown-label">{{ $days !== null && $days < 0 ? 'Bersama' : 'Hari lagi' }}</span>
            <span class="countdown-small">{{ $days !== null && $days < 0 ? 'Hari bahagia telah tiba' : 'menuju hari bahagia' }}</span>
        </div>
    </section>

    <div class="stats-grid">
        <x-stat-card label="Anggaran terpakai" :value="'Rp'.number_format($metrics['budget_paid'], 0, ',', '.')" :hint="'Rp'.number_format(max(0, $metrics['budget_due'] - $metrics['budget_paid']), 0, ',', '.').' tersisa'" :percent="$budgetProgress" icon="▤" />
        <x-stat-card label="Tabungan terkumpul" :value="'Rp'.number_format($metrics['savings'], 0, ',', '.')" :hint="'Target Rp'.number_format($wedding->savings_target, 0, ',', '.')" :percent="$savingsProgress" tone="gold" icon="◉" />
        <x-stat-card label="Persiapan selesai" :value="$metrics['tasks_done'].' / '.$metrics['tasks_total']" :hint="($metrics['tasks_total'] - $metrics['tasks_done']).' tugas tersisa'" :percent="$taskProgress" tone="blue" icon="◷" />
        <x-stat-card label="Dokumen siap" :value="$metrics['documents_done'].' / '.$metrics['documents_total']" :hint="($metrics['documents_total'] - $metrics['documents_done']).' dokumen tersisa'" :percent="$documentProgress" tone="rose" icon="▧" />
    </div>

    <div class="dashboard-grid">
        <section class="card card-pad">
            <div class="section-head"><h2 class="section-title">Yang perlu dikerjakan</h2><a class="text-button" href="{{ route('planner.timeline') }}">Lihat semua →</a></div>
            <div class="task-list">
                @forelse ($timelineTasks->where('status', '!=', 'done')->take(4) as $task)
                    @php($diff = $task->end_date ? now()->startOfDay()->diffInDays($task->end_date, false) : null)
                    <div class="task-row">
                        <span class="task-check {{ $task->status === 'done' ? 'checked' : '' }}">{{ $task->status === 'done' ? '✓' : '' }}</span>
                        <div class="task-copy"><strong>{{ $task->title }}</strong><small>{{ $task->assignee ?? 'Belum ada PIC' }} · {{ $task->end_date?->translatedFormat('j M Y') ?? 'Belum dijadwalkan' }}</small></div>
                        <span class="task-due {{ $diff !== null && $diff < 0 ? 'overdue' : '' }}">{{ $diff === null ? '—' : ($diff < 0 ? 'Terlambat' : ($diff === 0 ? 'Hari ini' : 'H-'.$diff)) }}</span>
                    </div>
                @empty
                    <div class="empty-state"><strong>Semua tugas selesai!</strong><p>Ambil waktu sejenak untuk merayakan progresmu.</p></div>
                @endforelse
            </div>
        </section>
        <section class="card card-pad">
            <div class="section-head"><h2 class="section-title">Ringkasan anggaran</h2><a class="text-button" href="{{ route('planner.budget') }}">Detail →</a></div>
            <div class="budget-overview">
                <div class="budget-total-row"><div><strong><x-money :value="$metrics['budget_due']" /></strong><small>Total tagihan · {{ $budgetItems->count() }} item</small></div>@if ($metrics['budget_due'] > $wedding->total_budget)<span class="status-badge overdue">Melebihi target</span>@else<span class="status-badge done">Dalam target</span>@endif</div>
                <div class="budget-legends">
                    @foreach (['lamaran' => 'Lamaran', 'akad' => 'Akad', 'resepsi' => 'Resepsi'] as $event => $label)
                        <div class="legend-row"><span class="legend-name"><i class="dot"></i>{{ $label }}</span><span class="legend-value"><x-money :value="$metrics['budget_by_event']->get($event, 0)" /></span></div>
                    @endforeach
                </div>
                <div class="divider"></div>
                <div class="budget-total-row"><div><strong><x-money :value="$metrics['budget_paid']" /></strong><small>Sudah dibayarkan</small></div><strong>{{ $budgetProgress }}%</strong></div>
                <div class="progress-track"><div class="progress-fill" style="width: {{ $budgetProgress }}%"></div></div>
            </div>
        </section>
    </div>

    <div class="welcome-note"><div><strong>Tarik napas, kamu sudah melangkah jauh.</strong><p>{{ $metrics['gifts_done'] }} dari {{ $metrics['gifts_total'] }} seserahan siap · {{ $metrics['guests_total'] }} tamu sudah masuk daftar.</p></div><span>✳</span></div>
    @include('components.adsense-unit', ['placement' => 'dashboard'])
    <dialog id="dashboard-donation-prompt" class="app-dialog donation-dialog" aria-labelledby="donation-title" aria-describedby="donation-copy">
        <div class="donation-card">
            <form method="dialog" class="donation-close-form" data-native-navigation>
                <button class="icon-button dialog-close" type="submit" aria-label="Tutup ajakan donasi">×</button>
            </form>
            <div class="donation-mark" aria-hidden="true">♡</div>
            <p class="donation-eyebrow">DUKUNG PERJALANAN KAMI</p>
            <h2 id="donation-title" class="donation-title">Bantu kami terus bertumbuh</h2>
            <p id="donation-copy" class="donation-copy">Jika Bismillah Wedding Planner membantu persiapan kalian, dukunganmu berarti untuk pengembangan fitur yang lebih bermanfaat.</p>
            <div class="donation-actions">
                <a class="donation-link" href="{{ $donationUrl }}" target="_blank" rel="noopener noreferrer" data-dismiss-donation>Donasi sekarang <span aria-hidden="true">↗</span></a>
                <form method="dialog" data-native-navigation>
                    <button class="donation-later" type="submit">Nanti</button>
                </form>
            </div>
            <p class="donation-note">Ajakan ini hanya muncul sekali setiap 24 jam.</p>
        </div>
    </dialog>
@endsection

@extends('layouts.planner')

@section('content')
    <x-page-heading title="Timeline persiapan" subtitle="Langkah demi langkah, dengan waktu yang lebih terencana.">
        <x-slot:action>
            <details class="inline-form">
                <summary class="button button-primary">＋ Tambah tugas</summary>
                <div class="form-popover">
                    @include('planner.partials.resource-form', ['resource' => 'timeline-tasks', 'fields' => $forms['timeline-tasks'], 'item' => null])
                </div>
            </details>
        </x-slot:action>
    </x-page-heading>

    @php
        $statusFilter = request('status', 'all');
        $timelineSearch = $timelineSearch ?? '';
        $timelineView = request('view', 'list');
        $filteredTasks = $matchingItems;
        $progress = $timelineStats['total'] ? (int) round($timelineStats['done'] / $timelineStats['total'] * 100) : 0;
        $firstScheduledTask = $timelineFirstScheduledTask ?? $items->first(fn ($task) => $task->start_date !== null);
        $filteredTaskCount = method_exists($filteredTasks, 'total') ? $filteredTasks->total() : $filteredTasks->count();
        $timelineStartDate = request('start_date')
            ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d', request('start_date'))
            : ($firstScheduledTask?->start_date ?? now());
        $displayWeek = (int) request('week', 1);
        $weekCount = 8;
        $dayCount = $weekCount * 7;
        $weekStart = $timelineStartDate->copy()->startOfWeek(\Carbon\Carbon::SUNDAY)->addDay()->addWeeks($displayWeek - 1);
        $calendarDays = collect(range(0, $dayCount - 1))->map(fn ($offset) => $weekStart->copy()->addDays($offset));
        $weekdayLabels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Mgg'];
        $scheduledTasks = $timelineView === 'gantt'
            ? $items->filter(fn ($task) => $task->start_date !== null && $task->end_date !== null)
            : collect();
        $durationTotal = $scheduledTasks->isEmpty()
            ? 0
            : (int) $scheduledTasks->sum(fn ($task) => $task->start_date->diffInDays($task->end_date)) + 1;
        $viewQueryParams = ['status' => $statusFilter];
        if ($timelineSearch !== '') {
            $viewQueryParams['q'] = $timelineSearch;
        }
        $listViewParams = array_merge($viewQueryParams, ['view' => 'list']);
        $ganttViewParams = array_merge($viewQueryParams, [
            'view' => 'gantt',
            'start_date' => $timelineStartDate->format('Y-m-d'),
            'week' => $displayWeek,
        ]);
        $currentViewParams = $timelineView === 'gantt' ? $ganttViewParams : $listViewParams;
        $clearSearchParams = $currentViewParams;
        unset($clearSearchParams['q']);
    @endphp

    <div class="summary-strip">
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon completed" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="m8 12 2.5 2.5L16 9"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Tugas selesai</small><strong>{{ $timelineStats['done'] }} / {{ $timelineStats['total'] }}</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon progress" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19V5M4 19h17"></path>
                    <path d="m7 15 4-4 3 2 6-7"></path>
                    <path d="M16 6h4v4"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Progres keseluruhan</small><strong>{{ $progress }}%</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon next" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M12 7v5l3 2"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Tugas berikutnya</small><strong>{{ $timelineStats['total'] - $timelineStats['done'] }}</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon displayed" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 5h16M4 12h16M4 19h16"></path>
                    <circle cx="7" cy="5" r="1"></circle>
                    <circle cx="7" cy="12" r="1"></circle>
                    <circle cx="7" cy="19" r="1"></circle>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Tugas ditampilkan</small><strong>{{ $filteredTaskCount }}</strong></div>
        </div>
    </div>
    <div class="toolbar timeline-toolbar">
        <form class="toolbar-left timeline-filter-form" method="GET">
            <input type="hidden" name="view" value="{{ $timelineView }}">
            @if ($timelineView === 'gantt')
                <input type="hidden" name="start_date" value="{{ $timelineStartDate->format('Y-m-d') }}">
                <input type="hidden" name="week" value="{{ $displayWeek }}">
            @endif
            <label class="search-field">
                <svg class="timeline-search-icon" width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                    <circle cx="8.5" cy="8.5" r="5.5"></circle>
                    <path d="m13 13 4 4"></path>
                </svg>
                <input type="search" name="q" value="{{ $timelineSearch }}" maxlength="100" placeholder="Cari tugas atau catatan" aria-label="Cari tugas timeline">
            </label>
            <label class="form-field"><span class="tiny-label">FILTER STATUS</span>
                <select class="filter-select" name="status">
                    @foreach (['all' => 'Semua status', 'todo' => 'Belum', 'in_progress' => 'Proses', 'done' => 'Selesai'] as $value => $label)
                        <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button button-quiet button-small" type="submit">Cari</button>
            @if ($timelineSearch !== '')
                <a class="button button-quiet button-small" href="{{ route('planner.timeline', $clearSearchParams) }}">Hapus pencarian</a>
            @endif
        </form>
        <div class="toolbar-right">
            <a class="button button-quiet button-small" href="{{ route('planner.timeline', $listViewParams) }}" data-native-navigation>Daftar</a>
            <a class="button button-quiet button-small" href="{{ route('planner.timeline', $ganttViewParams) }}">Mingguan</a>
        </div>
    </div>
    @if ($timelineView === 'gantt')
        <form class="card gantt-settings" method="GET">
            <input type="hidden" name="view" value="gantt">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            @if ($timelineSearch !== '')
                <input type="hidden" name="q" value="{{ $timelineSearch }}">
            @endif
            <label class="gantt-setting">
                <span>Tanggal dimulai</span>
                <input type="date" name="start_date" value="{{ $timelineStartDate->format('Y-m-d') }}">
            </label>
            <div class="gantt-setting">
                <span>Wedding</span>
                <strong>{{ $wedding->bride_name }} &amp; {{ $wedding->groom_name }}</strong>
            </div>
            <label class="gantt-setting">
                <span>Tampilkan minggu</span>
                <input type="number" name="week" min="1" max="520" value="{{ $displayWeek }}">
            </label>
            <button class="button button-primary button-small" type="submit">Tampilkan</button>
            <nav class="gantt-week-navigation" aria-label="Navigasi minggu">
                @if ($displayWeek > 1)
                    <a class="button button-quiet button-small" href="{{ route('planner.timeline', array_merge($ganttViewParams, ['week' => $displayWeek - 1])) }}" aria-label="Minggu sebelumnya">‹</a>
                @else
                    <span class="button button-quiet button-small is-disabled" aria-disabled="true">‹</span>
                @endif
                <span class="gantt-week-range">Minggu {{ $displayWeek }}–{{ $displayWeek + $weekCount - 1 }}</span>
                @if ($displayWeek < 520)
                    <a class="button button-quiet button-small" href="{{ route('planner.timeline', array_merge($ganttViewParams, ['week' => $displayWeek + 1])) }}" aria-label="Minggu berikutnya">›</a>
                @else
                    <span class="button button-quiet button-small is-disabled" aria-disabled="true">›</span>
                @endif
            </nav>
            <div class="gantt-duration-total"><small>Durasi keseluruhan</small><strong>{{ $durationTotal }} Hari</strong></div>
        </form>

        <div class="card gantt-container">
            <div class="gantt-table-scroll" tabindex="0" aria-label="Timeline Gantt mingguan, geser untuk melihat seluruh tanggal">
                <table class="weekly-timeline-table">
                    <colgroup>
                        <col class="weekly-col-task">
                        <col class="weekly-col-start">
                        <col class="weekly-col-end">
                        <col class="weekly-col-duration">
                        <col class="weekly-col-status">
                        <col class="weekly-col-check">
                        @foreach ($calendarDays as $calendarDay)
                            <col class="weekly-col-day">
                        @endforeach
                    </colgroup>
                    <thead>
                        <tr class="weekly-week-row">
                            <th class="weekly-task-heading" rowspan="4" scope="col">Persiapan</th>
                            <th rowspan="4" scope="col">Start Date</th>
                            <th rowspan="4" scope="col">End Date</th>
                            <th rowspan="4" scope="col">Durasi</th>
                            <th rowspan="4" scope="col">Status</th>
                            <th rowspan="4" scope="col" aria-label="Tandai selesai">✓</th>
                            @foreach ($calendarDays->chunk(7) as $weekOffset => $weekDays)
                                <th colspan="7" scope="colgroup">Minggu {{ $displayWeek + $weekOffset }}</th>
                            @endforeach
                        </tr>
                        <tr class="weekly-date-row">
                            @foreach ($calendarDays->chunk(7) as $weekDays)
                                <th colspan="7">{{ $weekDays->first()->translatedFormat('j M Y') }}</th>
                            @endforeach
                        </tr>
                        <tr class="weekly-number-row">
                            @foreach ($calendarDays as $calendarDay)
                                <th class="{{ $calendarDay->isToday() ? 'is-today' : '' }}">{{ $calendarDay->format('j') }}</th>
                            @endforeach
                        </tr>
                        <tr class="weekly-day-row">
                            @foreach ($calendarDays as $calendarDay)
                                <th class="{{ $calendarDay->isToday() ? 'is-today' : '' }}">{{ $weekdayLabels[$calendarDay->dayOfWeekIso - 1] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filteredTasks as $task)
                            @php
                                $taskStartDate = $task->start_date?->copy()->startOfDay();
                                $taskEndDate = $task->end_date?->copy()->startOfDay();
                                $taskDuration = $taskStartDate && $taskEndDate ? (int) $taskStartDate->diffInDays($taskEndDate) : null;
                            @endphp
                            <tr>
                                <th class="weekly-task-cell" scope="row">
                                    <span class="completed-item-title {{ $task->status === 'done' ? 'is-completed' : '' }}">{{ $task->title }}</span>
                                </th>
                                <td>{{ $taskStartDate?->translatedFormat('j M Y') ?? '—' }}</td>
                                <td>{{ $taskEndDate?->translatedFormat('j M Y') ?? '—' }}</td>
                                <td>{{ $taskDuration === null ? '—' : $taskDuration.' Hari' }}</td>
                                <td><x-status-badge :status="$task->status" /></td>
                                <td class="weekly-completion-cell">
                                    <form class="timeline-completion-form" method="POST" action="{{ route('planner.resources.update', array_merge(['resource' => 'timeline-tasks', 'id' => $task->id], $ganttViewParams)) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $task->status === 'done' ? 'in_progress' : 'done' }}">
                                        <button class="timeline-completion-toggle {{ $task->status === 'done' ? 'is-checked' : '' }}" type="submit" role="checkbox" aria-checked="{{ $task->status === 'done' ? 'true' : 'false' }}" aria-label="{{ $task->status === 'done' ? 'Tandai belum selesai: ' : 'Tandai selesai: ' }}{{ $task->title }}">
                                            <span aria-hidden="true">{{ $task->status === 'done' ? '✓' : '' }}</span>
                                        </button>
                                    </form>
                                </td>
                                @foreach ($calendarDays as $calendarDay)
                                    @php
                                        $isScheduled = $taskStartDate && $taskEndDate
                                            && $calendarDay->greaterThanOrEqualTo($taskStartDate)
                                            && $calendarDay->lessThanOrEqualTo($taskEndDate);
                                        $isRangeStart = $isScheduled && $calendarDay->isSameDay($taskStartDate);
                                        $isRangeEnd = $isScheduled && $calendarDay->isSameDay($taskEndDate);
                                    @endphp
                                    <td class="weekly-day-cell {{ $calendarDay->isToday() ? 'is-today' : '' }}">
                                        @if ($isScheduled)
                                            <span class="weekly-schedule-block {{ $task->status }} {{ $isRangeStart ? 'is-range-start' : '' }} {{ $isRangeEnd ? 'is-range-end' : '' }}"></span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <x-table-empty-state
                                :colspan="6 + $dayCount"
                                cell-class="weekly-empty-cell"
                                :title="$timelineSearch !== '' ? 'Data tidak ada' : 'Belum ada tugas pada filter ini'"
                                :description="$timelineSearch !== '' ? 'Tidak ada tugas yang cocok. Coba kata kunci lain atau hapus pencarian.' : 'Tambahkan tugas untuk mulai menyusun timeline.'"
                            />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card data-list" data-infinite-scroll>
            <div class="table-wrap">
                <table class="responsive-table">
                    <thead><tr><th>Tugas</th><th>Jadwal</th><th>Penanggung jawab</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody data-infinite-list data-next-page="{{ $filteredTasks->nextPageUrl() }}">
                        @forelse ($filteredTasks as $task)
                            <tr data-infinite-item>
                                <td data-label="Tugas">
                                    <div class="timeline-task-row">
                                        <form class="timeline-completion-form" method="POST" action="{{ route('planner.resources.update', array_merge(['resource' => 'timeline-tasks', 'id' => $task->id], $listViewParams)) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $task->status === 'done' ? 'in_progress' : 'done' }}">
                                            <button class="timeline-completion-toggle timeline-list-completion-toggle {{ $task->status === 'done' ? 'is-checked' : '' }}" type="submit" role="checkbox" aria-checked="{{ $task->status === 'done' ? 'true' : 'false' }}" aria-label="{{ $task->status === 'done' ? 'Tandai belum selesai: ' : 'Tandai selesai: ' }}{{ $task->title }}">
                                                <span aria-hidden="true">{{ $task->status === 'done' ? '✓' : '' }}</span>
                                            </button>
                                        </form>
                                        <div class="budget-row-title"><i class="budget-color"></i><div><strong class="completed-item-title {{ $task->status === 'done' ? 'is-completed' : '' }}">{{ $task->title }}</strong><small>{{ $task->notes ?: 'Persiapan pernikahan' }}</small></div></div>
                                    </div>
                                </td>
                                <td data-label="Jadwal">{{ $task->start_date?->translatedFormat('j M Y') ?? '—' }} – {{ $task->end_date?->translatedFormat('j M Y') ?? '—' }}</td>
                                <td data-label="Penanggung jawab">{{ ['groom' => 'Calon pengantin pria', 'bride' => 'Calon pengantin wanita', 'family' => 'Keluarga', 'other' => 'Lainnya'][$task->assignee] ?? '—' }}</td>
                                <td data-label="Status"><x-status-badge :status="$task->status" /></td>
                                <td data-label="Aksi">
                                    @include('planner.partials.resource-edit-dialog', ['resource' => 'timeline-tasks', 'fields' => $forms['timeline-tasks'], 'item' => $task])
                                    <form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'timeline-tasks', 'id' => $task->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                                </td>
                            </tr>
                        @empty
                            <x-table-empty-state
                                :colspan="5"
                                :title="$timelineSearch !== '' ? 'Data tidak ada' : 'Belum ada tugas pada filter ini'"
                                :description="$timelineSearch !== '' ? 'Tidak ada tugas yang cocok. Coba kata kunci lain atau hapus pencarian.' : 'Tambahkan tugas untuk mulai menyusun timeline.'"
                            />
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('components.infinite-scroll-sentinel', ['paginator' => $filteredTasks])
        </div>
    @endif
@endsection

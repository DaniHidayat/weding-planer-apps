@extends('layouts.planner')

@section('content')
    <x-page-heading title="Playlist pernikahan" subtitle="Pilih lagu untuk menemani setiap momen istimewa.">
        <x-slot:action>
            <button class="button button-quiet" type="button" data-print-page>Ekspor PDF</button>
            <details class="inline-form">
                <summary class="button button-primary">＋ Tambah lagu</summary>
                <div class="form-popover">
                    <form method="POST" action="{{ route('planner.resources.store', ['resource' => 'playlist-songs']) }}" data-playlist-search-form>
                        @csrf
                        <div class="form-field playlist-search-field">
                            <label for="playlist-song-query">Cari judul lagu di YouTube</label>
                            <div class="playlist-search-control">
                                <input id="playlist-song-query" type="search" maxlength="100" placeholder="Contoh: A Thousand Years" autocomplete="off" data-youtube-query>
                                <button class="button button-quiet" type="button" data-youtube-search data-search-url="{{ route('planner.playlist.search') }}">Cari</button>
                            </div>
                            <small class="form-hint playlist-search-status" role="status" aria-live="polite" data-youtube-search-status></small>
                        </div>
                        <div class="playlist-search-results" aria-live="polite" data-youtube-search-results></div>
                        <div class="playlist-song-preview" data-youtube-selected-preview hidden>
                            <img src="" alt="" loading="lazy" data-youtube-selected-thumbnail>
                            <div>
                                <small>Lagu dipilih</small>
                                <strong data-youtube-selected-title></strong>
                                <span data-youtube-selected-artist></span>
                            </div>
                        </div>
                        <input name="title" type="hidden" data-youtube-song-title>
                        <input name="artist" type="hidden" data-youtube-song-artist>
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="playlist-song-moment">Momen</label>
                                <select id="playlist-song-moment" name="moment" required>
                                    <option value="">Pilih momen</option>
                                    <option value="akad">Akad</option>
                                    <option value="masuk">Masuk</option>
                                    <option value="makan">Resepsi</option>
                                    <option value="penutup">Penutup</option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="playlist-song-url">Link YouTube</label>
                                <input id="playlist-song-url" name="url" type="url" placeholder="Terisi otomatis" readonly data-youtube-song-url>
                            </div>
                        </div>
                        <div class="dialog-actions">
                            <button class="button button-quiet" type="button" data-cancel-details>Batal</button>
                            <button class="button button-primary" type="submit" disabled data-youtube-song-submit>Simpan lagu</button>
                        </div>
                    </form>
                </div>
            </details>
        </x-slot:action>
    </x-page-heading>
    <div class="summary-strip">
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 18V5l12-2v13"></path>
                    <circle cx="6" cy="18" r="3"></circle>
                    <circle cx="18" cy="16" r="3"></circle>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Total lagu</small><strong>{{ $items->count() }}</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="5" width="16" height="16" rx="2"></rect>
                    <path d="M8 3v4M16 3v4M4 10h16M8 14h3M8 17h3"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Momen terisi</small><strong>{{ $items->pluck('moment')->unique()->count() }}</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="12" r="5"></circle>
                    <circle cx="15" cy="12" r="5"></circle>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Akad</small><strong>{{ $items->where('moment', 'akad')->count() }}</strong></div>
        </div>
        <div class="card summary-item summary-item-with-icon">
            <span class="summary-item-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M3 21v-2a6 6 0 0 1 12 0v2M19 8v6M16 11h6"></path>
                </svg>
            </span>
            <div class="summary-item-copy"><small>Resepsi</small><strong>{{ $items->where('moment', 'makan')->count() }}</strong></div>
        </div>
    </div>
    <header class="playlist-print-heading">
        <p>BISMILLAH NIKAH</p>
        <h1>Playlist Pernikahan</h1>
        <strong>{{ $wedding->bride_name }} & {{ $wedding->groom_name }}</strong>
        <span>{{ $wedding->wedding_date?->translatedFormat('j F Y') ?? 'Tanggal belum ditentukan' }}</span>
    </header>
    <div data-playlist-order-root data-reorder-url="{{ url('/api/v1/playlist-songs/reorder') }}">
        @if ($items->isNotEmpty())
            <p class="playlist-order-hint">Geser ikon titik ke momen lain untuk pindah kategori. Garis hijau menunjukkan posisi lagu.</p>
        @endif
        <p class="playlist-order-status" role="status" aria-live="polite" data-playlist-order-status hidden></p>
    @foreach (['akad' => 'Akad', 'masuk' => 'Masuk', 'makan' => 'Resepsi', 'penutup' => 'Penutup'] as $moment => $label)
        @php($songs = $items->where('moment', $moment))
        <section class="playlist-moment" data-playlist-moment="{{ $moment }}" @if ($songs->isEmpty()) hidden data-empty-moment @endif>
            <div class="section-head"><h2 class="section-title">{{ $label }}</h2><span class="small muted" data-moment-count>{{ $songs->count() }} lagu</span></div>
            <div class="card playlist-song-list" data-playlist-list data-moment="{{ $moment }}">
                @foreach ($songs as $song)
                    <div class="song-row" data-song-id="{{ $song->id }}" data-moment="{{ $moment }}">
                        <button class="playlist-drag-handle" type="button" aria-label="Geser lagu {{ $song->title }}" title="Geser untuk mengubah urutan" aria-keyshortcuts="ArrowUp ArrowDown" data-playlist-drag-handle>
                            <svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="5" cy="4" r="1.2"/><circle cx="11" cy="4" r="1.2"/><circle cx="5" cy="8" r="1.2"/><circle cx="11" cy="8" r="1.2"/><circle cx="5" cy="12" r="1.2"/><circle cx="11" cy="12" r="1.2"/></svg>
                        </button>
                        <span class="song-number" data-song-number>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        @php($thumbnailUrl = $song->youtubeThumbnailUrl())
                        <div class="playlist-song-thumbnail">
                            @if ($thumbnailUrl)
                                <img src="{{ $thumbnailUrl }}" alt="" loading="lazy">
                            @else
                                <span aria-hidden="true">♫</span>
                            @endif
                        </div>
                        <div class="song-copy"><strong>{{ $song->title }}</strong><small>{{ $song->artist }}</small></div>
                        @if ($song->url)<a class="button button-quiet button-small" href="{{ $song->url }}" target="_blank" rel="noopener noreferrer">Buka lagu</a>@endif
                        <div class="table-actions">
                            @include('planner.partials.resource-edit-dialog', ['resource' => 'playlist-songs', 'fields' => $forms['playlist-songs'], 'item' => $song])
                            <form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'playlist-songs', 'id' => $song->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                        </div>
                    </div>
                @endforeach
                <div class="playlist-empty-drop" data-playlist-empty-drop @if ($songs->isNotEmpty()) hidden @endif>Lepas di sini untuk memindahkan lagu ke {{ $label }}</div>
            </div>
        </section>
    @endforeach
        @if ($items->isEmpty())
            <div class="card empty-state"><div class="empty-icon">♫</div><strong>Playlist masih kosong</strong><p>Tambahkan lagu favorit untuk momen akad, masuk, atau resepsi.</p></div>
        @endif
    </div>
@endsection

@section('page-scripts')
    <script>
        (() => {
            const root = document.querySelector('[data-playlist-order-root]');
            if (!root) return;

            const status = root.querySelector('[data-playlist-order-status]');
            let activeDrag = null;

            const getLists = () => [...root.querySelectorAll('[data-playlist-list]')];
            const getSections = () => [...root.querySelectorAll('[data-playlist-moment]')];
            const getOrder = () => getLists().map((list) => ({
                list,
                ids: [...list.querySelectorAll('[data-song-id]')].map((row) => row.dataset.songId),
            }));
            const hasChanged = (previous) => previous.some(({ list, ids }) => {
                const current = [...list.querySelectorAll('[data-song-id]')].map((row) => row.dataset.songId);
                return ids.some((id, index) => current[index] !== id);
            });
            const updateNumbers = () => getLists().forEach((list) => {
                list.querySelectorAll('[data-song-number]').forEach((number, index) => {
                    number.textContent = String(index + 1).padStart(2, '0');
                });
            });
            const updateSections = (showEmpty = false) => getSections().forEach((section) => {
                const list = section.querySelector('[data-playlist-list]');
                const rows = [...list.querySelectorAll('[data-song-id]')];
                const emptyDrop = list.querySelector('[data-playlist-empty-drop]');
                const isEmpty = rows.length === 0;
                section.hidden = isEmpty && !showEmpty;
                emptyDrop.hidden = !isEmpty || !showEmpty;
                section.querySelector('[data-moment-count]').textContent = `${rows.length} lagu`;
            });
            const restoreOrder = (previous) => previous.forEach(({ list, ids }) => {
                ids.forEach((id) => {
                    const row = root.querySelector(`[data-song-id="${CSS.escape(id)}"]`);
                    if (row) {
                        row.dataset.moment = list.dataset.moment;
                        list.append(row);
                    }
                });
            });
            const setSaving = (saving) => {
                root.dataset.saving = String(saving);
                root.querySelectorAll('[data-playlist-drag-handle]').forEach((handle) => {
                    handle.disabled = saving;
                });
            };
            const showStatus = (message, isError = false) => {
                status.hidden = false;
                status.textContent = message;
                if (isError) status.dataset.error = 'true';
                else status.removeAttribute('data-error');
            };
            const clearDropTarget = () => {
                if (!activeDrag) return;
                activeDrag.dropTarget?.classList.remove('is-drop-target', 'is-drop-before', 'is-drop-after');
                activeDrag.dropTargetList?.classList.remove('is-drop-list', 'is-drop-empty');
                activeDrag.dropTarget = null;
                activeDrag.dropTargetList = null;
                activeDrag.dropAfter = false;
                activeDrag.dropEmpty = false;
            };
            const movePreview = (event) => {
                if (!activeDrag?.preview) return;
                const preview = activeDrag.preview;
                preview.style.left = `${Math.min(event.clientX + 16, window.innerWidth - preview.offsetWidth - 12)}px`;
                preview.style.top = `${Math.min(event.clientY + 16, window.innerHeight - preview.offsetHeight - 12)}px`;
            };

            const saveOrder = async (previous) => {
                if (!hasChanged(previous)) return;

                setSaving(true);
                showStatus('Menyimpan urutan lagu...');
                try {
                    const response = await fetch(root.dataset.reorderUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            items: [...root.querySelectorAll('[data-song-id]')].map((row, sort_order) => ({
                                id: row.dataset.songId,
                                sort_order,
                                moment: row.closest('[data-playlist-list]').dataset.moment,
                            })),
                        }),
                    });
                    let payload;
                    try {
                        payload = await response.json();
                    } catch {
                        throw new Error('Server tidak dapat menyimpan urutan. Coba muat ulang halaman.');
                    }
                    if (!response.ok) throw new Error(payload.message || 'Urutan lagu gagal disimpan.');
                    showStatus('Urutan lagu berhasil disimpan.');
                } catch (error) {
                    restoreOrder(previous);
                    updateNumbers();
                    updateSections();
                    showStatus(`Urutan gagal disimpan. Urutan sebelumnya dipulihkan. ${error.message}`, true);
                } finally {
                    setSaving(false);
                }
            };

            const finishDrag = (event, cancelled = false) => {
                if (!activeDrag || activeDrag.pointerId !== event.pointerId) return;
                const { row, previous, dropTarget, dropTargetList, dropAfter, dropEmpty, preview } = activeDrag;
                clearDropTarget();
                row.classList.remove('is-dragging');
                row.removeAttribute('aria-grabbed');
                activeDrag = null;
                preview.remove();
                root.classList.remove('is-dragging');
                if (cancelled) {
                    restoreOrder(previous);
                    updateNumbers();
                    updateSections();
                    status.hidden = true;
                    return;
                }
                if (dropTargetList?.isConnected) {
                    if (dropEmpty) {
                        dropTargetList.insertBefore(row, dropTargetList.querySelector('[data-playlist-empty-drop]'));
                    } else if (dropTarget?.isConnected && dropTarget.parentElement === dropTargetList) {
                        dropTargetList.insertBefore(row, dropAfter ? dropTarget.nextElementSibling : dropTarget);
                    }
                    row.dataset.moment = dropTargetList.dataset.moment;
                }
                updateNumbers();
                updateSections();
                if (!hasChanged(previous)) {
                    status.hidden = true;
                    return;
                }
                void saveOrder(previous);
            };

            root.addEventListener('pointerdown', (event) => {
                const handle = event.target.closest('[data-playlist-drag-handle]');
                if (!handle || root.dataset.saving === 'true' || (event.pointerType === 'mouse' && event.button !== 0)) return;
                const row = handle.closest('[data-song-id]');
                const list = row?.parentElement;
                if (!row || !list?.matches('[data-playlist-list]')) return;

                event.preventDefault();
                handle.setPointerCapture(event.pointerId);
                const preview = document.createElement('div');
                preview.className = 'playlist-drag-preview';
                preview.setAttribute('aria-hidden', 'true');
                preview.textContent = row.querySelector('.song-copy strong')?.textContent || 'Memindahkan lagu';
                document.body.append(preview);
                row.classList.add('is-dragging');
                row.setAttribute('aria-grabbed', 'true');
                activeDrag = { row, list, pointerId: event.pointerId, previous: getOrder(), preview, dropTarget: null, dropTargetList: null, dropAfter: false, dropEmpty: false };
                root.classList.add('is-dragging');
                updateSections(true);
                movePreview(event);
                showStatus('Geser lagu; garis hijau menunjukkan posisi barunya.');
            });

            root.addEventListener('pointermove', (event) => {
                if (!activeDrag || activeDrag.pointerId !== event.pointerId) return;
                movePreview(event);
                const hovered = document.elementFromPoint(event.clientX, event.clientY);
                const targetList = hovered?.closest('[data-playlist-list]');
                let target = hovered?.closest('[data-song-id]');
                if (!targetList || !root.contains(targetList) || target === activeDrag.row) {
                    clearDropTarget();
                    return;
                }
                const rows = [...targetList.querySelectorAll('[data-song-id]')];
                if (!target && rows.length === 0) {
                    clearDropTarget();
                    activeDrag.dropTargetList = targetList;
                    activeDrag.dropEmpty = true;
                    targetList.classList.add('is-drop-empty');
                    return;
                }
                const dropAfter = target
                    ? event.clientY > target.getBoundingClientRect().top + target.getBoundingClientRect().height / 2
                    : true;
                target ??= rows[rows.length - 1];
                if (activeDrag.dropTarget !== target || activeDrag.dropTargetList !== targetList) {
                    clearDropTarget();
                    activeDrag.dropTarget = target;
                    activeDrag.dropTargetList = targetList;
                    targetList.classList.add('is-drop-list');
                    target.classList.add('is-drop-target');
                }
                activeDrag.dropTarget.classList.remove('is-drop-before', 'is-drop-after');
                activeDrag.dropTarget.classList.add(dropAfter ? 'is-drop-after' : 'is-drop-before');
                activeDrag.dropAfter = dropAfter;
                activeDrag.dropEmpty = false;
            });

            root.addEventListener('pointerup', (event) => finishDrag(event));
            root.addEventListener('pointercancel', (event) => finishDrag(event, true));

            root.addEventListener('keydown', (event) => {
                const handle = event.target.closest('[data-playlist-drag-handle]');
                if (!handle || root.dataset.saving === 'true' || !['ArrowUp', 'ArrowDown'].includes(event.key)) return;
                const row = handle.closest('[data-song-id]');
                const list = row?.parentElement;
                if (!row || !list?.matches('[data-playlist-list]')) return;

                const rows = [...list.querySelectorAll('[data-song-id]')];
                const index = rows.indexOf(row);
                const target = event.key === 'ArrowUp' ? rows[index - 1] : rows[index + 1];
                if (!target) return;

                event.preventDefault();
                const previous = getOrder();
                list.insertBefore(row, event.key === 'ArrowUp' ? target : target.nextElementSibling);
                updateNumbers();
                void saveOrder(previous);
            });
        })();
    </script>
@endsection

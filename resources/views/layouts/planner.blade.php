<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f7f2">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Rencanakan hari istimewamu dengan tenang bersama Bismillah Nikah.">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <title>{{ $pageTitle }} — Bismillah Nikah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/wedding-planner.css') }}?v={{ filemtime(public_path('css/wedding-planner.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/toast-alerts.css') }}?v={{ filemtime(public_path('css/toast-alerts.css')) }}">
    @include('components.ad-tracking-head')
</head>
<body class="{{ $page === 'rundown' ? 'rundown-print-mode' : ($page === 'playlist' ? 'playlist-print-mode' : '') }}">
    @php
        $navigation = [
            ['page' => 'dashboard', 'name' => 'Dashboard', 'icon' => '⌂', 'group' => 'WORKSPACE'],
            ['page' => 'timeline', 'name' => 'Timeline', 'icon' => '◷', 'group' => 'WORKSPACE'],
            ['page' => 'scenarios', 'name' => 'Skenario budget', 'icon' => '◈', 'group' => 'KEUANGAN'],
            ['page' => 'budget', 'name' => 'Anggaran', 'icon' => '▤', 'group' => 'KEUANGAN'],
            ['page' => 'savings', 'name' => 'Target tabungan', 'icon' => '◉', 'group' => 'KEUANGAN'],
            ['page' => 'gifts', 'name' => 'Seserahan', 'icon' => '♧', 'group' => 'PERSIAPAN'],
            ['page' => 'documents', 'name' => 'Administrasi', 'icon' => '▧', 'group' => 'PERSIAPAN'],
            ['page' => 'vendors', 'name' => 'Vendor', 'icon' => '✳', 'group' => 'PERSIAPAN'],
            ['page' => 'guests', 'name' => 'Daftar tamu', 'icon' => '♙', 'group' => 'HARI-H'],
            ['page' => 'rundown', 'name' => 'Rundown acara', 'icon' => '☷', 'group' => 'HARI-H'],
            ['page' => 'playlist', 'name' => 'Playlist', 'icon' => '♫', 'group' => 'HARI-H'],
        ];
    @endphp
    <div class="app-shell" id="planner-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="Bismillah Nikah, beranda">
                <span class="brand-mark">bn</span>
                <span class="brand-copy"><strong>Bismillah</strong><small>WEDDING PLANNER</small></span>
            </a>
            <div class="wedding-switcher">
                <div class="couple-avatar">{{ mb_substr($wedding->bride_name, 0, 1) }}<span>&</span>{{ mb_substr($wedding->groom_name, 0, 1) }}</div>
                <div class="switcher-copy"><strong>{{ $wedding->bride_name }} & {{ $wedding->groom_name }}</strong><small>Rencana pernikahan</small></div>
            </div>
            <nav class="side-nav" aria-label="Navigasi utama">
                @php($currentGroup = null)
                @foreach ($navigation as $item)
                    @if ($currentGroup !== $item['group'])
                        @php($currentGroup = $item['group'])
                        <p class="nav-caption {{ $loop->first ? '' : 'nav-caption-spaced' }}">{{ $currentGroup }}</p>
                    @endif
                    <a class="nav-link {{ $page === $item['page'] ? 'active' : '' }}" href="{{ $item['page'] === 'dashboard' ? route('dashboard') : route('planner.'.$item['page']) }}">
                        <span class="nav-icon">{{ $item['icon'] }}</span>{{ $item['name'] }}
                        @if ($item['page'] === 'timeline')
                            <span class="nav-count">{{ $metrics['tasks_total'] - $metrics['tasks_done'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
            <div class="sidebar-bottom">
                <div class="profile-button">
                    <span class="profile-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span><strong>{{ auth()->user()->name }}</strong><small>Pemilik rencana</small></span>
                </div>
                <div class="account-links">
                    <a href="{{ route('devices.index') }}" data-native-navigation>Perangkat yang login</a>
                    <form method="POST" action="{{ route('logout') }}" data-native-navigation data-reset-donation-prompt>@csrf<button type="submit" aria-label="Logout dari akun">Logout</button></form>
                </div>
            </div>
        </aside>

        <main class="main-area">
            <header class="topbar">
                <span class="mobile-menu icon-button" aria-hidden="true">bn</span>
                <div class="breadcrumb"><span>Workspace</span><span class="crumb-separator">/</span><strong>{{ $pageTitle }}</strong></div>
                <div class="topbar-actions">
                    <span class="today-label">{{ now()->translatedFormat('j M Y') }}</span>
                    <a class="top-avatar" href="{{ route('devices.index') }}" aria-label="Perangkat login" data-native-navigation>{{ mb_substr(auth()->user()->name, 0, 1) }}</a>
                </div>
            </header>
            @include('components.toast-alerts')
            <section class="page-content">
                @yield('content')
            </section>
            <footer class="app-footer"><span>Direncanakan dengan hati <span class="heart">♥</span></span><span>Data tersimpan di akunmu</span></footer>
        </main>
    </div>

    @php($mobileMorePages = ['savings', 'scenarios', 'gifts', 'documents', 'vendors', 'guests', 'rundown', 'playlist'])
    <nav class="mobile-nav" id="planner-mobile-nav" aria-label="Navigasi mobile">
        @foreach (['dashboard' => ['⌂', 'Beranda'], 'timeline' => ['◷', 'Timeline'], 'budget' => ['▤', 'Anggaran']] as $mobilePage => $mobileItem)
            <a class="mobile-nav-link {{ $page === $mobilePage ? 'active' : '' }}" href="{{ $mobilePage === 'dashboard' ? route('dashboard') : route('planner.'.$mobilePage) }}"><span>{{ $mobileItem[0] }}</span>{{ $mobileItem[1] }}</a>
        @endforeach
        <details class="mobile-more">
            <summary class="mobile-nav-link {{ in_array($page, $mobileMorePages, true) ? 'active' : '' }}"><span>•••</span>Lainnya</summary>
            <div class="mobile-more-panel">
                @foreach ($mobileMorePages as $mobilePage)
                    <a class="{{ $page === $mobilePage ? 'active' : '' }}" href="{{ route('planner.'.$mobilePage) }}">{{ $navigation[array_search($mobilePage, array_column($navigation, 'page'))]['name'] }}</a>
                @endforeach
                <form class="mobile-logout-form" method="POST" action="{{ route('logout') }}" data-native-navigation data-reset-donation-prompt>
                    @csrf
                    <button type="submit" aria-label="Logout dari akun">Logout</button>
                </form>
            </div>
        </details>
    </nav>

    <div class="page-transition-loader" id="page-transition-loader" role="status" aria-live="polite" hidden>
        <span class="page-transition-spinner" aria-hidden="true"></span>
        <span id="page-transition-message">Memuat halaman...</span>
    </div>

    <dialog id="delete-confirm-dialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-confirm-title" aria-describedby="delete-confirm-message">
        <div class="delete-confirm-body">
            <span class="delete-confirm-icon" aria-hidden="true">!</span>
            <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
            <h2 id="delete-confirm-title" class="dialog-title">Hapus data ini?</h2>
            <p id="delete-confirm-message" class="delete-confirm-message">Data yang dihapus tidak dapat dipulihkan. Pastikan Anda ingin melanjutkan.</p>
            <div class="dialog-actions delete-confirm-actions">
                <button class="button button-quiet" type="button" data-cancel-delete>Batal</button>
                <button class="button button-delete-confirm" type="button" data-confirm-delete>Ya, hapus</button>
            </div>
        </div>
    </dialog>

    @if ($aiAssistantEnabled)
        <button type="button" class="ai-assistant-trigger" data-open-ai-assistant aria-label="Buka AI Assistant">
            <span aria-hidden="true">✦</span>
            <span>AI Assistant</span>
        </button>
    @endif

    @if ($aiAssistantEnabled)
    <dialog id="ai-assistant-dialog" class="app-dialog ai-assistant-dialog" aria-labelledby="ai-assistant-title" data-ai-assistant-preview-url="{{ route('planner.agent.preview') }}">
        <div class="ai-assistant-body">
            <div class="ai-assistant-heading">
                <div>
                    <p class="dialog-eyebrow">ASISTEN PERENCANAAN</p>
                    <h2 id="ai-assistant-title" class="dialog-title">Apa yang sudah selesai?</h2>
                </div>
                <button type="button" class="icon-button dialog-close" data-close-ai-assistant aria-label="Tutup AI Assistant">×</button>
            </div>
            <p class="dialog-desc">Contoh: <em>“Pembelian cincin sudah selesai”</em> atau <em>“Bayar DP cincin Rp1 juta”</em></p>
            <div class="ai-assistant-messages" data-ai-assistant-messages>
                <div class="ai-assistant-message is-assistant">Saya dapat membantu menandai timeline dan mencatat pembayaran. Perubahan selalu menunggu konfirmasi.</div>
            </div>
            <form class="ai-assistant-form" data-ai-assistant-form data-native-navigation>
                <label class="ai-assistant-input">
                    <span class="sr-only">Perintah untuk AI Assistant</span>
                    <textarea name="message" rows="2" maxlength="500" required placeholder="Tulis update persiapan..."></textarea>
                </label>
                <button type="submit" class="button button-primary" data-ai-assistant-submit>Pratinjau</button>
            </form>
            <div class="ai-assistant-preview" data-ai-assistant-preview hidden></div>
            <form method="POST" action="{{ route('planner.agent.execute') }}" data-ai-assistant-execute data-native-navigation hidden>
                @csrf
                <input type="hidden" name="message">
                <input type="hidden" name="idempotency_key">
                <input type="hidden" name="timeline_task_id">
                <input type="hidden" name="timeline_status">
                <input type="hidden" name="budget_item_id">
                <input type="hidden" name="payment_amount">
                <input type="hidden" name="payment_type">
                <input type="hidden" name="paid_at">
                <button type="submit" class="button button-primary ai-assistant-confirm">Konfirmasi &amp; terapkan</button>
            </form>
        </div>
    </dialog>
    @endif

    <script src="{{ asset('js/rupiah-input.js') }}?v={{ filemtime(public_path('js/rupiah-input.js')) }}"></script>
    <script src="{{ asset('js/toast-alerts.js') }}?v={{ filemtime(public_path('js/toast-alerts.js')) }}"></script>
    <script src="{{ asset('js/purchase-links-editor.js') }}?v={{ filemtime(public_path('js/purchase-links-editor.js')) }}"></script>
    <script src="{{ asset('js/table-search.js') }}?v={{ filemtime(public_path('js/table-search.js')) }}"></script>
    <script src="{{ asset('js/ai-assistant.js') }}?v={{ filemtime(public_path('js/ai-assistant.js')) }}"></script>
    <script id="planner-async-navigation">
        (() => {
            const loader = document.getElementById('page-transition-loader');
            const loaderMessage = document.getElementById('page-transition-message');
            const deleteDialog = document.getElementById('delete-confirm-dialog');
            const donationPromptStorageKey = 'bismillah-dashboard-donation-prompt-shown-at';
            let requestInProgress = false;
            let loaderTimeout;
            let pendingDeleteForm = null;

            deleteDialog.addEventListener('close', () => {
                pendingDeleteForm = null;
            });

            const canHandleUrl = (url) => url.origin === window.location.origin && !url.pathname.startsWith('/api/');

            const showLoader = (message) => {
                window.clearTimeout(loaderTimeout);
                loader.removeAttribute('data-error');
                loader.setAttribute('role', 'status');
                loaderMessage.textContent = message;
                loader.hidden = false;
            };

            const showError = () => {
                loader.dataset.error = 'true';
                loader.setAttribute('role', 'alert');
                loaderMessage.textContent = 'Proses gagal. Periksa koneksi lalu coba lagi.';
                loader.hidden = false;
                loaderTimeout = window.setTimeout(() => {
                    loader.hidden = true;
                }, 5000);
            };

            const showDashboardDonationPrompt = () => {
                const donationPrompt = document.getElementById('dashboard-donation-prompt');
                if (!(donationPrompt instanceof HTMLDialogElement) || donationPrompt.open) {
                    return;
                }

                const shownAt = Number(localStorage.getItem(donationPromptStorageKey));
                const now = Date.now();
                const oneDayInMilliseconds = 24 * 60 * 60 * 1000;

                if (Number.isFinite(shownAt) && shownAt > 0 && now - shownAt < oneDayInMilliseconds) {
                    return;
                }

                localStorage.setItem(donationPromptStorageKey, String(now));
                donationPrompt.addEventListener('close', () => {
                    localStorage.setItem(donationPromptStorageKey, String(Date.now()));
                }, { once: true });
                donationPrompt.querySelector('[data-dismiss-donation]').addEventListener('click', () => {
                    donationPrompt.close();
                }, { once: true });
                donationPrompt.showModal();
            };

            showDashboardDonationPrompt();

            const searchYoutubeSongs = async (button) => {
                const form = button.closest('[data-playlist-search-form]');
                const query = form.querySelector('[data-youtube-query]').value.trim();
                const status = form.querySelector('[data-youtube-search-status]');
                const results = form.querySelector('[data-youtube-search-results]');
                const saveButton = form.querySelector('[data-youtube-song-submit]');
                const titleField = form.querySelector('[data-youtube-song-title]');
                const artistField = form.querySelector('[data-youtube-song-artist]');
                const urlField = form.querySelector('[data-youtube-song-url]');
                const preview = form.querySelector('[data-youtube-selected-preview]');

                if (query.length < 2) {
                    status.dataset.error = 'true';
                    status.textContent = 'Masukkan minimal 2 karakter untuk mencari lagu.';
                    return;
                }

                results.replaceChildren();
                titleField.value = '';
                artistField.value = '';
                urlField.value = '';
                preview.hidden = true;
                preview.querySelector('[data-youtube-selected-thumbnail]').removeAttribute('src');
                saveButton.disabled = true;
                status.removeAttribute('data-error');
                status.textContent = 'Mencari lagu...';
                button.disabled = true;

                try {
                    const url = new URL(button.dataset.searchUrl, window.location.href);
                    url.searchParams.set('q', query);
                    const response = await fetch(url.href, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const payload = await response.json();

                    if (!response.ok) {
                        throw new Error(payload.message || 'Pencarian lagu gagal. Coba lagi.');
                    }
                    if (!Array.isArray(payload.data)) {
                        throw new Error('Respons pencarian lagu tidak valid. Coba lagi.');
                    }

                    const resultButtons = payload.data.map((song) => {
                        if (
                            typeof song.title !== 'string'
                            || typeof song.artist !== 'string'
                            || typeof song.url !== 'string'
                            || typeof song.thumbnail !== 'string'
                            || !song.url.startsWith('https://www.youtube.com/watch?v=')
                            || !song.thumbnail.startsWith('https://img.youtube.com/vi/')
                        ) {
                            return null;
                        }

                        const result = document.createElement('button');
                        result.type = 'button';
                        result.className = 'playlist-search-result';
                        result.dataset.youtubeResult = '';
                        result.dataset.title = song.title;
                        result.dataset.artist = song.artist;
                        result.dataset.url = song.url;
                        result.dataset.thumbnail = song.thumbnail;

                        const thumbnail = document.createElement('img');
                        thumbnail.className = 'playlist-result-thumbnail';
                        thumbnail.src = song.thumbnail;
                        thumbnail.alt = '';
                        thumbnail.loading = 'lazy';

                        const copy = document.createElement('span');
                        copy.className = 'playlist-search-result-copy';
                        const title = document.createElement('strong');
                        title.textContent = song.title;
                        const artist = document.createElement('small');
                        artist.textContent = song.artist;
                        copy.append(title, artist);

                        const action = document.createElement('span');
                        action.className = 'playlist-search-result-action';
                        action.textContent = 'Pilih';
                        result.append(thumbnail, copy, action);

                        return result;
                    }).filter(Boolean);

                    results.replaceChildren(...resultButtons);
                    status.textContent = resultButtons.length
                        ? 'Pilih lagu yang ingin ditambahkan.'
                        : 'Lagu tidak ditemukan. Coba kata kunci lain.';
                } catch (error) {
                    status.dataset.error = 'true';
                    status.textContent = error instanceof Error
                        ? error.message
                        : 'Pencarian lagu gagal. Periksa koneksi lalu coba lagi.';
                } finally {
                    button.disabled = false;
                }
            };

            const updateFeaturedCarousel = (track) => {
                const carousel = track.closest('[data-featured-carousel]');
                const cards = [...track.querySelectorAll('.vendor-featured-card')];
                const previous = carousel.querySelector('[data-featured-carousel-control="-1"]');
                const next = carousel.querySelector('[data-featured-carousel-control="1"]');
                const current = carousel.querySelector('[data-featured-carousel-current]');
                const progress = carousel.querySelector('[data-featured-carousel-progress]');
                const firstCard = cards[0];

                if (!firstCard || !current || !progress) {
                    return;
                }

                const gap = Number.parseFloat(getComputedStyle(track).columnGap) || 0;
                const step = firstCard.getBoundingClientRect().width + gap;
                const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
                const atEnd = track.scrollLeft >= maxScroll - 2;
                const index = maxScroll <= 2
                    ? 1
                    : atEnd
                        ? cards.length
                        : Math.min(cards.length, Math.floor(track.scrollLeft / step) + 1);

                current.textContent = String(index);
                progress.style.width = `${100 / cards.length}%`;
                progress.style.transform = `translateX(${(index - 1) * 100}%)`;
                if (previous) previous.disabled = track.scrollLeft <= 1;
                if (next) next.disabled = track.scrollLeft >= maxScroll - 1;
            };

            const updatePage = async (url, options = {}) => {
                if (requestInProgress) {
                    return;
                }

                requestInProgress = true;
                loader.hidden = true;
                window.clearTimeout(loaderTimeout);
                const delayedLoader = window.setTimeout(
                    () => showLoader(options.message || 'Memuat halaman...'),
                    250,
                );

                try {
                    const response = await fetch(url, {
                        method: options.method || 'GET',
                        body: options.body,
                        headers: { Accept: 'text/html' },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error(`Permintaan gagal dengan status ${response.status}`);
                    }

                    const responseUrl = new URL(response.url);
                    if (!canHandleUrl(responseUrl)) {
                        window.location.assign(responseUrl.href);
                        return;
                    }

                    const html = await response.text();
                    const nextDocument = new DOMParser().parseFromString(html, 'text/html');
                    const nextShell = nextDocument.getElementById('planner-shell');
                    const nextMobileNav = nextDocument.getElementById('planner-mobile-nav');

                    if (!nextShell || !nextMobileNav) {
                        window.location.assign(responseUrl.href);
                        return;
                    }

                    nextShell.querySelector('.page-content')?.classList.add('is-page-entering');
                    const currentShell = document.getElementById('planner-shell');
                    const currentMobileNav = document.getElementById('planner-mobile-nav');
                    currentShell.replaceWith(nextShell);
                    currentMobileNav.replaceWith(nextMobileNav);
                    nextShell.querySelectorAll('[data-featured-carousel-track]').forEach(updateFeaturedCarousel);
                    document.body.className = nextDocument.body.className;
                    document.title = nextDocument.title;
                    window.initializeToastAlerts(nextShell);
                    showDashboardDonationPrompt();

                    if (options.history === 'push') {
                        window.history.pushState({}, '', responseUrl.href);
                    } else if (options.history === 'replace') {
                        window.history.replaceState({}, '', responseUrl.href);
                    }

                    window.scrollTo(0, 0);
                    loader.hidden = true;
                } catch (error) {
                    console.error('Navigasi planner gagal:', error);
                    showError();
                } finally {
                    window.clearTimeout(delayedLoader);
                    if (
                        options.submitter instanceof HTMLButtonElement
                        && options.submitter.isConnected
                        && options.submitter.dataset.savingOriginalHtml !== undefined
                    ) {
                        options.submitter.innerHTML = options.submitter.dataset.savingOriginalHtml;
                        delete options.submitter.dataset.savingOriginalHtml;
                        options.submitter.disabled = false;
                        options.submitter.removeAttribute('aria-busy');
                    }
                    requestInProgress = false;
                }
            };

            document.querySelectorAll('[data-featured-carousel-track]').forEach(updateFeaturedCarousel);
            document.addEventListener('scroll', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }

                const track = event.target.closest('[data-featured-carousel-track]');
                if (track) updateFeaturedCarousel(track);
            }, true);
            window.addEventListener('resize', () => {
                document.querySelectorAll('[data-featured-carousel-track]').forEach(updateFeaturedCarousel);
            });

            document.addEventListener('click', (event) => {
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }

                const carouselControl = event.target.closest('[data-featured-carousel-control]');
                if (carouselControl) {
                    const carousel = carouselControl.closest('[data-featured-carousel]');
                    const track = carousel.querySelector('[data-featured-carousel-track]');
                    const firstCard = track.querySelector('.vendor-featured-card');
                    if (!firstCard) {
                        return;
                    }

                    const gap = Number.parseFloat(getComputedStyle(track).columnGap) || 0;
                    const distance = firstCard.getBoundingClientRect().width + gap;
                    track.scrollBy({
                        left: Number(carouselControl.dataset.featuredCarouselControl) * distance,
                        behavior: 'smooth',
                    });
                    return;
                }

                const cancelDeleteButton = event.target.closest('[data-cancel-delete]');
                if (cancelDeleteButton) {
                    pendingDeleteForm = null;
                    deleteDialog.close();
                    return;
                }

                const confirmDeleteButton = event.target.closest('[data-confirm-delete]');
                if (confirmDeleteButton && pendingDeleteForm) {
                    const form = pendingDeleteForm;
                    pendingDeleteForm = null;
                    form.dataset.deleteConfirmed = 'true';
                    deleteDialog.close();
                    form.requestSubmit();
                    return;
                }

                const printButton = event.target.closest('[data-print-page]');
                if (printButton) {
                    window.print();
                    return;
                }

                const cancelButton = event.target.closest('[data-cancel-details]');
                if (cancelButton) {
                    event.preventDefault();
                    const form = cancelButton.closest('form');
                    const details = cancelButton.closest('details');
                    const dialog = cancelButton.closest('dialog');
                    if (form) {
                        form.reset();
                        const citySearch = form.querySelector('[data-city-combobox-input]');
                        if (citySearch) {
                            citySearch.setCustomValidity('');
                            closeCityCombobox(citySearch);
                        }
                        if (form.matches('[data-playlist-search-form]')) {
                            form.querySelector('[data-youtube-search-results]').replaceChildren();
                            form.querySelector('[data-youtube-search-status]').textContent = '';
                            form.querySelector('[data-youtube-search-status]').removeAttribute('data-error');
                            form.querySelector('[data-youtube-search]').disabled = false;
                            form.querySelector('[data-youtube-song-submit]').disabled = true;
                            form.querySelector('[data-youtube-selected-preview]').hidden = true;
                            form.querySelector('[data-youtube-selected-thumbnail]').removeAttribute('src');
                        }
                    }
                    if (details) {
                        details.open = false;
                        const summary = details.querySelector('summary');
                        if (summary) {
                            summary.focus();
                        }
                    }
                    if (dialog) {
                        dialog.close();
                    }
                    return;
                }

                const dialogTrigger = event.target.closest('[data-open-dialog]');
                if (dialogTrigger) {
                    const dialog = document.getElementById(dialogTrigger.dataset.openDialog);
                    if (dialog instanceof HTMLDialogElement) {
                        dialog.showModal();
                        const citySearch = dialog.querySelector('[data-city-combobox-input]');
                        if (citySearch) {
                            citySearch.setCustomValidity('');
                            closeCityCombobox(citySearch);
                            if (dialog.dataset.cityComboboxCloseListener !== 'true') {
                                dialog.addEventListener('close', () => {
                                    citySearch.setCustomValidity('');
                                    closeCityCombobox(citySearch);
                                });
                                dialog.dataset.cityComboboxCloseListener = 'true';
                            }
                        }
                    }
                    return;
                }

                const searchButton = event.target.closest('[data-youtube-search]');
                if (searchButton) {
                    event.preventDefault();
                    searchYoutubeSongs(searchButton);
                    return;
                }

                const songResult = event.target.closest('[data-youtube-result]');
                if (songResult) {
                    event.preventDefault();
                    const form = songResult.closest('[data-playlist-search-form]');
                    form.querySelector('[data-youtube-song-title]').value = songResult.dataset.title;
                    form.querySelector('[data-youtube-song-artist]').value = songResult.dataset.artist;
                    form.querySelector('[data-youtube-song-url]').value = songResult.dataset.url;
                    form.querySelector('[data-youtube-selected-thumbnail]').src = songResult.dataset.thumbnail;
                    form.querySelector('[data-youtube-selected-title]').textContent = songResult.dataset.title;
                    form.querySelector('[data-youtube-selected-artist]').textContent = songResult.dataset.artist;
                    form.querySelector('[data-youtube-selected-preview]').hidden = false;
                    form.querySelector('[data-youtube-song-submit]').disabled = false;
                    form.querySelector('[data-youtube-search-status]').textContent = 'Lagu dipilih. Pilih momen lalu simpan.';
                    form.querySelectorAll('[data-youtube-result]').forEach((result) => {
                        result.setAttribute('aria-pressed', result === songResult ? 'true' : 'false');
                    });
                    return;
                }

                const link = event.target.closest('a');
                if (!link || link.hasAttribute('data-native-navigation') || link.hasAttribute('download') || (link.target && link.target !== '_self')) {
                    return;
                }

                const url = new URL(link.href, window.location.href);
                if (!canHandleUrl(url) || url.hash && url.pathname === window.location.pathname && url.search === window.location.search) {
                    return;
                }

                event.preventDefault();
                updatePage(url.href, { history: 'push' });
            });

            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter' || !(event.target instanceof Element)) {
                    return;
                }

                const query = event.target.closest('[data-youtube-query]');
                if (!query) {
                    return;
                }

                event.preventDefault();
                searchYoutubeSongs(query.closest('form').querySelector('[data-youtube-search]'));
            });

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement)) {
                    return;
                }
                if (event.defaultPrevented) {
                    return;
                }

                if (form.hasAttribute('data-reset-donation-prompt')) {
                    localStorage.removeItem(donationPromptStorageKey);
                }

                if (form.hasAttribute('data-native-navigation') || (form.target && form.target !== '_self')) {
                    return;
                }

                if (form.matches('[data-playlist-search-form]') && form.querySelector('[data-youtube-song-submit]').disabled) {
                    event.preventDefault();
                    form.querySelector('[data-youtube-search-status]').textContent = 'Cari dan pilih lagu sebelum menyimpan.';

                    return;
                }

                if (form.matches('.inline-delete')) {
                    if (form.dataset.deleteConfirmed !== 'true') {
                        event.preventDefault();
                        pendingDeleteForm = form;
                        deleteDialog.showModal();
                        return;
                    }
                    delete form.dataset.deleteConfirmed;
                }

                const citySearch = form.querySelector('[data-city-combobox-input]');
                const cityValue = form.querySelector('[data-city-combobox-value]');
                if (citySearch && (!cityValue || !cityValue.value)) {
                    event.preventDefault();
                    citySearch.setCustomValidity('Pilih kota dari hasil pencarian.');
                    citySearch.reportValidity();
                    citySearch.focus();
                    return;
                }

                const url = new URL(form.action, window.location.href);
                if (!canHandleUrl(url)) {
                    return;
                }

                if (requestInProgress) {
                    event.preventDefault();
                    return;
                }

                event.preventDefault();
                const data = new FormData(form);
                form.querySelectorAll('[data-currency-input]').forEach((input) => {
                    data.set(input.name, input.value.replace(/\D/g, ''));
                });
                const submitter = event.submitter;
                if (submitter && submitter.name) {
                    data.append(submitter.name, submitter.value);
                }

                const method = form.method.toUpperCase();
                if (method === 'GET') {
                    url.search = new URLSearchParams(data).toString();
                    updatePage(url.href, { history: 'push', message: 'Memuat hasil...' });
                    return;
                }

                const methodOverride = form.querySelector('input[name="_method"]')?.value.toUpperCase();
                const loadingButton = method !== 'GET'
                    && methodOverride !== 'DELETE'
                    && !form.matches('.inline-delete')
                    && url.pathname !== '/logout'
                    ? (submitter instanceof HTMLButtonElement ? submitter : form.querySelector('button[type="submit"]:not(:disabled)'))
                    : null;

                if (loadingButton && !loadingButton.disabled) {
                    loadingButton.dataset.savingOriginalHtml = loadingButton.innerHTML;
                    loadingButton.disabled = true;
                    loadingButton.setAttribute('aria-busy', 'true');
                    loadingButton.innerHTML = '<span class="button-saving-state"><span class="button-saving-spinner" aria-hidden="true"></span><span>Menyimpan...</span></span>';
                }

                updatePage(url.href, {
                    method,
                    body: data,
                    history: 'replace',
                    message: 'Menyimpan perubahan...',
                    submitter: loadingButton,
                });
            });

            window.addEventListener('popstate', () => {
                updatePage(window.location.href);
            });

            const updateCityCombobox = (input, open = true) => {
                const combobox = input.closest('[data-city-combobox]');
                const list = combobox.querySelector('[data-city-combobox-options]');
                const selectedValue = combobox.querySelector('[data-city-combobox-value]');
                const options = [...list.querySelectorAll('[data-city-combobox-option]')];
                const query = input.value.trim().toLocaleLowerCase();
                const canSearch = query.length >= 1;
                let visibleOptions = 0;

                options.forEach((option) => {
                    const matches = canSearch && option.dataset.label.toLocaleLowerCase().includes(query);
                    option.hidden = !matches;
                    option.setAttribute('aria-selected', String(option.dataset.value === selectedValue.value));
                    if (matches) visibleOptions += 1;
                });

                list.hidden = !open;
                input.setAttribute('aria-expanded', String(open));
                list.querySelector('[data-city-combobox-prompt]').hidden = !open || canSearch;
                list.querySelector('[data-city-combobox-empty]').hidden = !open || !canSearch || visibleOptions > 0;
            };

            const closeCityCombobox = (input) => {
                const combobox = input.closest('[data-city-combobox]');
                combobox.querySelector('[data-city-combobox-options]').hidden = true;
                input.setAttribute('aria-expanded', 'false');
            };

            const selectCityComboboxOption = (input, option) => {
                const combobox = input.closest('[data-city-combobox]');
                const selectedValue = combobox.querySelector('[data-city-combobox-value]');

                input.value = option.dataset.label;
                selectedValue.value = option.dataset.value;
                input.setCustomValidity('');
                input.dataset.skipCityComboboxOpen = 'true';
                updateCityCombobox(input, false);
                input.focus();
            };

            document.addEventListener('input', (event) => {
                const citySearch = event.target.closest('[data-city-combobox-input]');
                if (citySearch) {
                    citySearch.closest('[data-city-combobox]').querySelector('[data-city-combobox-value]').value = '';
                    citySearch.setCustomValidity('');
                    updateCityCombobox(citySearch);
                    return;
                }

                const search = event.target.closest('[data-city-list-search]');
                if (!search) {
                    return;
                }

                const list = search.parentElement.querySelector('.vendor-city-options');
                const options = [...list.querySelectorAll('[data-city-option]')];
                const query = search.value.trim().toLocaleLowerCase();
                let visibleOptions = 0;

                options.forEach((option) => {
                    const matches = option.textContent.toLocaleLowerCase().includes(query);
                    option.hidden = !matches;
                    if (matches) visibleOptions += 1;
                });

                list.hidden = query.length === 0;
                search.setAttribute('aria-expanded', String(query.length > 0));
                list.querySelector('[data-city-list-empty]').hidden = query.length === 0 || visibleOptions > 0;
            });

            document.addEventListener('keydown', (event) => {
                const citySearch = event.target.closest('[data-city-combobox-input]');
                if (citySearch) {
                    const list = citySearch.closest('[data-city-combobox]').querySelector('[data-city-combobox-options]');
                    const options = [...list.querySelectorAll('[data-city-combobox-option]:not([hidden])')];

                    if (event.key === 'Escape' && !list.hidden) {
                        event.preventDefault();
                        closeCityCombobox(citySearch);
                    } else if (event.key === 'ArrowDown' && !list.hidden && options.length > 0) {
                        event.preventDefault();
                        options[0].focus();
                    } else if (event.key === 'Enter' && !list.hidden && options.length > 0) {
                        event.preventDefault();
                        selectCityComboboxOption(citySearch, options[0]);
                    }

                    return;
                }

                const cityOption = event.target.closest('[data-city-combobox-option]');
                if (cityOption && (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Escape')) {
                    const combobox = cityOption.closest('[data-city-combobox]');
                    const input = combobox.querySelector('[data-city-combobox-input]');
                    const options = [...combobox.querySelectorAll('[data-city-combobox-option]:not([hidden])')];
                    const index = options.indexOf(cityOption);

                    event.preventDefault();
                    if (event.key === 'Escape') {
                        closeCityCombobox(input);
                        input.dataset.skipCityComboboxOpen = 'true';
                        input.focus();
                    } else {
                        const nextOption = options[index + (event.key === 'ArrowDown' ? 1 : -1)];
                        if (nextOption) {
                            nextOption.focus();
                        } else if (event.key === 'ArrowUp') {
                            input.dataset.skipCityComboboxOpen = 'true';
                            input.focus();
                        }
                    }

                    return;
                }

                const search = event.target.closest('[data-city-list-search]');
                if (!search || event.key !== 'Escape') {
                    return;
                }

                const list = search.parentElement.querySelector('.vendor-city-options');
                list.hidden = true;
                search.setAttribute('aria-expanded', 'false');
            });

            document.addEventListener('focusin', (event) => {
                const citySearch = event.target.closest('[data-city-combobox-input]');
                if (citySearch) {
                    if (citySearch.dataset.skipCityComboboxOpen === 'true') {
                        delete citySearch.dataset.skipCityComboboxOpen;
                        return;
                    }

                    citySearch.select();
                    updateCityCombobox(citySearch);
                    return;
                }

                const search = event.target.closest('[data-city-list-search]');
                if (!search) {
                    return;
                }

                const list = search.parentElement.querySelector('.vendor-city-options');
                const isOpen = search.value.trim().length > 0;
                list.hidden = !isOpen;
                search.setAttribute('aria-expanded', String(isOpen));
            });

            document.addEventListener('click', (event) => {
                const cityOption = event.target.closest('[data-city-combobox-option]');
                if (cityOption) {
                    const combobox = cityOption.closest('[data-city-combobox]');
                    selectCityComboboxOption(combobox.querySelector('[data-city-combobox-input]'), cityOption);
                    return;
                }

                const cityCombobox = event.target.closest('[data-city-combobox]');
                if (!cityCombobox) {
                    document.querySelectorAll('[data-city-combobox]').forEach((combobox) => {
                        const input = combobox.querySelector('[data-city-combobox-input]');
                        closeCityCombobox(input);
                    });
                }

                const picker = event.target.closest('.vendor-city-picker');
                if (picker) {
                    return;
                }

                const search = document.querySelector('[data-city-list-search]');
                const list = document.querySelector('.vendor-city-options');
                if (search && list) {
                    list.hidden = true;
                    search.setAttribute('aria-expanded', 'false');
                }
            });
        })();
    </script>
    @yield('page-scripts')
    @include('components.ad-tracking', ['trackPageView' => false])
</body>
</html>

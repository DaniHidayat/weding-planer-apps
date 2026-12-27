<!doctype html>
<html lang="id" data-app-theme="{{ \App\Support\AppTheme::currentKey() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Rencanakan hari istimewamu dengan tenang bersama Bismillah Nikah.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <title>{{ $pageTitle }} — Bismillah Nikah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/wedding-planner.css') }}?v={{ filemtime(public_path('css/wedding-planner.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/toast-alerts.css') }}?v={{ filemtime(public_path('css/toast-alerts.css')) }}">
    <script>
        try {
            if (window.localStorage.getItem('bismillah-sidebar-collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (error) {
            // Storage may be unavailable; the toggle still works for this page.
        }
    </script>
    @include('components.ad-tracking-head')
    @include('components.app-theme')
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
    @php
        $organizerContact = \App\Support\WeddingOrganizerContact::current();
        $businessHelpEmail = $organizerContact['ready']
            ? $organizerContact['email']
            : (string) config('mail.from.address', '');
        $businessHelpSubject = rawurlencode('Bantuan Bisnis - Bismillah Nikah');
    @endphp
    <div class="app-shell" id="planner-shell">
        <aside class="sidebar" id="planner-sidebar">
            <button type="button" class="sidebar-close" data-sidebar-close aria-label="Tutup menu navigasi">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" focusable="false" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
            </button>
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
                    <a class="nav-link {{ $page === $item['page'] ? 'active' : '' }}" href="{{ $item['page'] === 'dashboard' ? route('dashboard') : route('planner.'.$item['page']) }}" @if ($item['page'] === 'timeline') data-native-navigation @endif>
                        <span class="nav-icon">{{ $item['icon'] }}</span>{{ $item['name'] }}
                        @if ($item['page'] === 'timeline')
                            <span class="nav-count">{{ $metrics['tasks_total'] - $metrics['tasks_done'] }}</span>
                        @endif
                    </a>
                @endforeach
                <p class="nav-caption nav-caption-spaced">BANTUAN</p>
                @if ($businessHelpEmail !== '')
                    <a class="nav-link" href="mailto:{{ $businessHelpEmail }}?subject={{ $businessHelpSubject }}">
                        <span class="nav-icon">?</span>Bantuan Bisnis
                    </a>
                @else
                    <a class="nav-link" href="{{ route('home') }}">
                        <span class="nav-icon">?</span>Bantuan Bisnis
                    </a>
                @endif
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
        <div class="sidebar-backdrop" data-sidebar-close aria-hidden="true"></div>

        <main class="main-area">
            <header class="topbar">
                <button
                    type="button"
                    class="sidebar-toggle icon-button"
                    data-sidebar-toggle
                    aria-controls="planner-sidebar"
                    aria-expanded="true"
                    aria-label="Tutup menu navigasi"
                >
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" focusable="false" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16"></path>
                    </svg>
                </button>
                <div class="breadcrumb"><span>Workspace</span><span class="crumb-separator">/</span><strong>{{ $pageTitle }}</strong></div>
                <div class="topbar-actions">
                    <span class="today-label">{{ now()->translatedFormat('j M Y') }}</span>
                    @include('components.notification-bell')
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
        @foreach (['dashboard' => 'Beranda', 'timeline' => 'Timeline', 'budget' => 'Anggaran'] as $mobilePage => $mobileLabel)
            <a class="mobile-nav-link {{ $page === $mobilePage ? 'active' : '' }}" href="{{ $mobilePage === 'dashboard' ? route('dashboard') : route('planner.'.$mobilePage) }}" @if ($mobilePage === 'timeline') data-native-navigation @endif>
                <span class="mobile-nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" focusable="false">
                        @if ($mobilePage === 'dashboard')
                            <path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9"></path><path d="M9 21v-6h6v6"></path>
                        @elseif ($mobilePage === 'timeline')
                            <circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>
                        @else
                            <rect x="4" y="4" width="16" height="16" rx="2"></rect><path d="M8 9h8M8 13h8M8 17h8"></path>
                        @endif
                    </svg>
                </span>{{ $mobileLabel }}
            </a>
        @endforeach
        <details class="mobile-more">
            <summary class="mobile-nav-link {{ in_array($page, $mobileMorePages, true) ? 'active' : '' }}">
                <span class="mobile-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><circle cx="5" cy="12" r="1.5"></circle><circle cx="12" cy="12" r="1.5"></circle><circle cx="19" cy="12" r="1.5"></circle></svg></span>Lainnya
            </summary>
            <div class="mobile-more-panel">
                @foreach ($mobileMorePages as $mobilePage)
                    <a class="{{ $page === $mobilePage ? 'active' : '' }}" href="{{ route('planner.'.$mobilePage) }}">{{ $navigation[array_search($mobilePage, array_column($navigation, 'page'))]['name'] }}</a>
                @endforeach
                @if ($businessHelpEmail !== '')
                    <a href="mailto:{{ $businessHelpEmail }}?subject={{ $businessHelpSubject }}">Bantuan Bisnis</a>
                @else
                    <a href="{{ route('home') }}">Bantuan Bisnis</a>
                @endif
                <form class="mobile-logout-form" method="POST" action="{{ route('logout') }}" data-native-navigation data-reset-donation-prompt>
                    @csrf
                    <button type="submit" aria-label="Logout dari akun">Logout</button>
                </form>
            </div>
        </details>
    </nav>

    <div class="pull-refresh-indicator" id="pull-refresh-indicator" role="status" aria-live="polite" aria-hidden="true">
        <span class="pull-refresh-dots" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="pull-refresh-label" id="pull-refresh-label">Tarik untuk memperbarui</span>
    </div>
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
            const pendingInfiniteLoads = new WeakMap();
            const infiniteObservers = new WeakMap();
            const pageCache = new Map();
            const maxCachedPages = 10;

            deleteDialog.addEventListener('close', () => {
                pendingDeleteForm = null;
            });

            const canHandleUrl = (url) => url.origin === window.location.origin && !url.pathname.startsWith('/api/');

            const showError = () => {
                window.clearTimeout(loaderTimeout);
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

            const getInfiniteList = (container) => container.matches('[data-infinite-list]')
                ? container
                : container.querySelector('[data-infinite-list]');

            const loadNextInfinitePage = (container) => {
                if (pendingInfiniteLoads.has(container)) {
                    return pendingInfiniteLoads.get(container);
                }

                const list = getInfiniteList(container);
                const nextPage = list?.dataset.nextPage;
                if (!list || !nextPage) {
                    return Promise.resolve(false);
                }

                const promise = (async () => {
                    container.dataset.infiniteLoading = 'true';
                    container.setAttribute('aria-busy', 'true');
                    const status = container.querySelector('[data-infinite-status]');
                    if (status) status.textContent = 'Memuat data...';

                    try {
                        const response = await fetch(nextPage, {
                            headers: { Accept: 'text/html' },
                            credentials: 'same-origin',
                        });
                        if (!response.ok) {
                            throw new Error(`Permintaan data gagal dengan status ${response.status}`);
                        }

                        const html = await response.text();
                        const nextDocument = new DOMParser().parseFromString(html, 'text/html');
                        const nextContainer = nextDocument.querySelector('[data-infinite-scroll]');
                        const nextList = nextContainer && getInfiniteList(nextContainer);
                        if (!nextList) {
                            throw new Error('Daftar data berikutnya tidak ditemukan pada respons.');
                        }

                        const incomingItems = [...nextList.querySelectorAll('[data-infinite-item]')];
                        if (incomingItems.length === 0) {
                            throw new Error('Respons halaman berikutnya tidak berisi data.');
                        }

                        incomingItems.forEach((item) => {
                            const group = item.closest('[data-infinite-group]')?.dataset.infiniteGroup;
                            const target = group
                                ? [...list.querySelectorAll('[data-infinite-group]')].find((candidate) => candidate.dataset.infiniteGroup === group)
                                : list;
                            if (!target) {
                                throw new Error(`Kelompok daftar "${group}" tidak ditemukan.`);
                            }
                            target.appendChild(document.importNode(item, true));

                            const section = target.closest('[data-playlist-moment]');
                            if (section) {
                                section.hidden = false;
                                delete section.dataset.emptyMoment;
                                const emptyDrop = target.querySelector('[data-playlist-empty-drop]');
                                if (emptyDrop) emptyDrop.hidden = true;
                                const songRows = [...target.querySelectorAll('[data-song-number]')];
                                songRows.forEach((number, index) => {
                                    number.textContent = String(index + 1).padStart(2, '0');
                                });
                                const count = section.querySelector('[data-moment-count]');
                                if (count) count.textContent = `${songRows.length} lagu`;
                            }
                        });

                        list.dataset.nextPage = nextList.dataset.nextPage || '';
                        const sentinel = container.querySelector('[data-infinite-sentinel]');
                        if (list.dataset.nextPage) {
                            if (status) status.textContent = 'Gulir ke bawah untuk memuat 10 data berikutnya';
                        } else {
                            if (sentinel) sentinel.hidden = true;
                        }
                        document.dispatchEvent(new CustomEvent('planner:infinite-list-loaded', { detail: { container } }));
                        return true;
                    } catch (error) {
                        console.error('Gagal memuat data berikutnya:', error);
                        if (status) status.textContent = 'Data gagal dimuat. Gulir kembali untuk mencoba lagi.';
                        throw error;
                    } finally {
                        delete container.dataset.infiniteLoading;
                        container.removeAttribute('aria-busy');
                    }
                })();

                pendingInfiniteLoads.set(container, promise);
                promise.finally(() => pendingInfiniteLoads.delete(container)).catch(() => {});
                return promise;
            };

            window.loadAllInfiniteItems = async (container) => {
                let list = getInfiniteList(container);
                while (list?.dataset.nextPage) {
                    await loadNextInfinitePage(container);
                    list = getInfiniteList(container);
                }
            };

            window.initializeInfiniteScroll = (scope = document) => {
                scope.querySelectorAll('[data-infinite-scroll]').forEach((container) => {
                    const list = getInfiniteList(container);
                    const sentinel = container.querySelector('[data-infinite-sentinel]');
                    if (!list?.dataset.nextPage || !sentinel || infiniteObservers.has(container)) {
                        return;
                    }

                    if ('IntersectionObserver' in window) {
                        const observer = new IntersectionObserver((entries) => {
                            if (entries.some((entry) => entry.isIntersecting)) {
                                loadNextInfinitePage(container).catch(() => {});
                            }
                        }, { rootMargin: '0px 0px 180px 0px' });
                        observer.observe(sentinel);
                        infiniteObservers.set(container, observer);
                    }
                });
            };

            const pageCacheKey = (url) => {
                const pageUrl = new URL(url, window.location.href);
                pageUrl.searchParams.delete('page');
                pageUrl.searchParams.sort();
                return `${pageUrl.pathname}${pageUrl.search}`;
            };

            const cacheCurrentPage = (url) => {
                const shell = document.getElementById('planner-shell');
                const mobileNav = document.getElementById('planner-mobile-nav');
                const content = shell?.querySelector('.page-content');
                if (!shell || !mobileNav || !content) {
                    return;
                }

                const key = pageCacheKey(url);
                pageCache.delete(key);
                pageCache.set(key, {
                    content: content.cloneNode(true),
                    title: document.title,
                    bodyClass: document.body.className,
                    breadcrumb: shell.querySelector('.breadcrumb strong')?.textContent ?? null,
                    navCount: shell.querySelector('.nav-count')?.textContent ?? null,
                    navActive: [...shell.querySelectorAll('.nav-link')].map((link) => link.classList.contains('active')),
                    mobileNavActive: [...mobileNav.querySelectorAll('.mobile-nav-link')].map((link) => link.classList.contains('active')),
                });

                while (pageCache.size > maxCachedPages) {
                    pageCache.delete(pageCache.keys().next().value);
                }
            };

            const getCachedPage = (url) => {
                const key = pageCacheKey(url);
                const cachedPage = pageCache.get(key);
                if (!cachedPage) {
                    return null;
                }

                pageCache.delete(key);
                pageCache.set(key, cachedPage);

                return cachedPage;
            };

            const restoreCachedPage = (cachedPage) => {
                const shell = document.getElementById('planner-shell');
                const mobileNav = document.getElementById('planner-mobile-nav');
                const content = shell?.querySelector('.page-content');
                if (!shell || !mobileNav || !content) {
                    return false;
                }

                content.replaceWith(cachedPage.content.cloneNode(true));
                const breadcrumb = shell.querySelector('.breadcrumb strong');
                const navCount = shell.querySelector('.nav-count');
                if (breadcrumb && cachedPage.breadcrumb !== null) {
                    breadcrumb.textContent = cachedPage.breadcrumb;
                }
                if (navCount && cachedPage.navCount !== null) {
                    navCount.textContent = cachedPage.navCount;
                }
                shell.querySelectorAll('.nav-link').forEach((link, index) => {
                    link.classList.toggle('active', cachedPage.navActive[index] ?? false);
                });
                mobileNav.querySelectorAll('.mobile-nav-link').forEach((link, index) => {
                    link.classList.toggle('active', cachedPage.mobileNavActive[index] ?? false);
                });
                shell.querySelector('[data-toast-region]')?.remove();
                document.body.className = cachedPage.bodyClass;
                document.title = cachedPage.title;
                window.initializeToastAlerts(shell);
                window.initializeInfiniteScroll(shell);
                shell.querySelectorAll('[data-featured-carousel-track]').forEach(updateFeaturedCarousel);
                showDashboardDonationPrompt();
                window.scrollTo(0, 0);

                return true;
            };

            cacheCurrentPage(window.location.href);
            window.initializeInfiniteScroll();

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
                let originalPageContent = null;
                let loadingPageContent = null;

                try {
                    const isGetRequest = (options.method || 'GET').toUpperCase() === 'GET';
                    if (isGetRequest) {
                        cacheCurrentPage(window.location.href);
                        const cachedPage = options.forceRefresh ? null : getCachedPage(url);
                        if (cachedPage && restoreCachedPage(cachedPage)) {
                            const cachedUrl = new URL(url, window.location.href);
                            if (options.history === 'push') {
                                window.history.pushState({}, '', cachedUrl.href);
                            } else if (options.history === 'replace') {
                                window.history.replaceState({}, '', cachedUrl.href);
                            }
                            loader.hidden = true;
                            window.scrollTo(0, 0);

                            return;
                        }

                        const currentPageContent = document.querySelector('#planner-shell .page-content');
                        if (currentPageContent) {
                            originalPageContent = currentPageContent;
                            loadingPageContent = currentPageContent.cloneNode(false);
                            loadingPageContent.setAttribute('aria-busy', 'true');
                            loadingPageContent.innerHTML = `
                                <div class="page-skeleton" role="status" aria-label="Memuat halaman">
                                    <span class="page-skeleton-status">Memuat halaman...</span>
                                    <div class="page-skeleton-visuals" aria-hidden="true">
                                        <div class="page-skeleton-heading">
                                            <span class="page-skeleton-line page-skeleton-heading-line"></span>
                                            <span class="page-skeleton-line page-skeleton-subheading-line"></span>
                                        </div>
                                        <div class="page-skeleton-stats">
                                            <div class="page-skeleton-card"><span class="page-skeleton-line page-skeleton-short-line"></span><span class="page-skeleton-line page-skeleton-value-line"></span><span class="page-skeleton-line page-skeleton-medium-line"></span></div>
                                            <div class="page-skeleton-card"><span class="page-skeleton-line page-skeleton-short-line"></span><span class="page-skeleton-line page-skeleton-value-line"></span><span class="page-skeleton-line page-skeleton-medium-line"></span></div>
                                            <div class="page-skeleton-card"><span class="page-skeleton-line page-skeleton-short-line"></span><span class="page-skeleton-line page-skeleton-value-line"></span><span class="page-skeleton-line page-skeleton-medium-line"></span></div>
                                        </div>
                                        <div class="page-skeleton-columns">
                                            <div class="page-skeleton-card page-skeleton-list">
                                                <span class="page-skeleton-line page-skeleton-medium-line"></span>
                                                <span class="page-skeleton-line"></span>
                                                <span class="page-skeleton-line"></span>
                                                <span class="page-skeleton-line page-skeleton-long-line"></span>
                                            </div>
                                            <div class="page-skeleton-card page-skeleton-list">
                                                <span class="page-skeleton-line page-skeleton-medium-line"></span>
                                                <span class="page-skeleton-line"></span>
                                                <span class="page-skeleton-line page-skeleton-long-line"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>`;
                            currentPageContent.replaceWith(loadingPageContent);
                        }
                    }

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
                    const nextPageContent = nextShell?.querySelector('.page-content');
                    const currentShell = document.getElementById('planner-shell');
                    const currentPageContent = currentShell?.querySelector('.page-content');
                    const currentMobileNav = document.getElementById('planner-mobile-nav');

                    if (!nextShell || !nextMobileNav || !nextPageContent || !currentShell || !currentPageContent || !currentMobileNav) {
                        window.location.assign(responseUrl.href);
                        return;
                    }

                    const syncActiveLinks = (currentRoot, nextRoot, selector) => {
                        const currentLinks = [...currentRoot.querySelectorAll(selector)];
                        const nextLinks = [...nextRoot.querySelectorAll(selector)];

                        currentLinks.forEach((link, index) => {
                            link.classList.toggle('active', nextLinks[index]?.classList.contains('active') ?? false);
                        });
                    };
                    const currentToast = currentShell.querySelector('[data-toast-region]');
                    const nextToast = nextShell.querySelector('[data-toast-region]');
                    const currentBreadcrumb = currentShell.querySelector('.breadcrumb strong');
                    const nextBreadcrumb = nextShell.querySelector('.breadcrumb strong');
                    const currentNavCount = currentShell.querySelector('.nav-count');
                    const nextNavCount = nextShell.querySelector('.nav-count');

                    currentPageContent.replaceWith(nextPageContent);
                    if (currentToast && nextToast) {
                        currentToast.replaceWith(nextToast);
                    } else if (currentToast) {
                        currentToast.remove();
                    } else if (nextToast) {
                        currentShell.querySelector('.page-content').before(nextToast);
                    }

                    if (currentBreadcrumb && nextBreadcrumb) {
                        currentBreadcrumb.textContent = nextBreadcrumb.textContent;
                    }
                    if (currentNavCount && nextNavCount) {
                        currentNavCount.textContent = nextNavCount.textContent;
                    }

                    syncActiveLinks(currentShell, nextShell, '.nav-link');
                    syncActiveLinks(currentMobileNav, nextMobileNav, '.mobile-nav-link');
                    currentShell.querySelectorAll('[data-featured-carousel-track]').forEach(updateFeaturedCarousel);
                    document.body.className = nextDocument.body.className;
                    document.title = nextDocument.title;
                    window.initializeToastAlerts(currentShell);
                    if (!isGetRequest || options.forceRefresh) {
                        pageCache.clear();
                    }
                    window.initializeInfiniteScroll(currentShell);
                    showDashboardDonationPrompt();

                    if (options.history === 'push') {
                        window.history.pushState({}, '', responseUrl.href);
                    } else if (options.history === 'replace') {
                        window.history.replaceState({}, '', responseUrl.href);
                    }

                    if (!options.preserveScroll) {
                        window.scrollTo(0, 0);
                    }
                    cacheCurrentPage(responseUrl);
                    loader.hidden = true;
                } catch (error) {
                    console.error('Navigasi planner gagal:', error);
                    if (loadingPageContent?.isConnected && originalPageContent) {
                        loadingPageContent.replaceWith(originalPageContent);
                    }
                    showError();
                } finally {
                    if (
                        options.submitter instanceof HTMLButtonElement
                        && options.submitter.isConnected
                        && options.submitter.dataset.savingOriginalHtml !== undefined
                    ) {
                        options.submitter.innerHTML = options.submitter.dataset.savingOriginalHtml;
                        delete options.submitter.dataset.savingOriginalHtml;
                        if (options.submitter.dataset.savingOriginalLabel !== undefined) {
                            options.submitter.setAttribute('aria-label', options.submitter.dataset.savingOriginalLabel);
                            delete options.submitter.dataset.savingOriginalLabel;
                        }
                        options.submitter.disabled = false;
                        options.submitter.removeAttribute('aria-busy');
                    }
                    requestInProgress = false;
                }
            };

            const pullRefreshIndicator = document.getElementById('pull-refresh-indicator');
            const pullRefreshLabel = document.getElementById('pull-refresh-label');
            const pullRefreshThreshold = 72;
            let pullStartX = null;
            let pullStartY = null;
            let pullDistance = 0;
            let pullRefreshing = false;

            const hidePullRefreshIndicator = () => {
                pullRefreshIndicator.removeAttribute('data-visible');
                pullRefreshIndicator.removeAttribute('data-ready');
                pullRefreshIndicator.removeAttribute('data-loading');
                pullRefreshIndicator.setAttribute('aria-hidden', 'true');
                pullRefreshIndicator.style.removeProperty('--pull-offset');
                pullRefreshLabel.textContent = 'Tarik untuk memperbarui';
            };

            document.addEventListener('touchstart', (event) => {
                if (
                    !window.matchMedia('(max-width: 760px)').matches
                    || window.scrollY > 0
                    || requestInProgress
                    || pullRefreshing
                    || event.touches.length !== 1
                    || document.querySelector('dialog[open]')
                ) {
                    return;
                }

                const target = event.target instanceof Element ? event.target : null;
                if (!target || target.closest('input, textarea, select, button, a, [contenteditable="true"], .mobile-nav, .mobile-more-panel, .form-popover, .table-wrap, .gantt-table-scroll, [data-featured-carousel-track]')) {
                    return;
                }

                pullStartX = event.touches[0].clientX;
                pullStartY = event.touches[0].clientY;
                pullDistance = 0;
            }, { passive: true });

            document.addEventListener('touchmove', (event) => {
                if (pullStartY === null || pullStartX === null || event.touches.length !== 1) {
                    return;
                }

                const deltaX = event.touches[0].clientX - pullStartX;
                const deltaY = event.touches[0].clientY - pullStartY;
                if (deltaY <= 0 || Math.abs(deltaX) > Math.abs(deltaY) || window.scrollY > 0) {
                    hidePullRefreshIndicator();
                    pullStartX = null;
                    pullStartY = null;
                    pullDistance = 0;
                    return;
                }

                if (event.cancelable) {
                    event.preventDefault();
                }
                pullDistance = Math.min(deltaY * 0.85, 110);
                pullRefreshIndicator.style.setProperty('--pull-offset', `${pullDistance}px`);
                pullRefreshIndicator.setAttribute('data-visible', '');
                pullRefreshIndicator.setAttribute('aria-hidden', 'false');

                if (pullDistance >= pullRefreshThreshold) {
                    pullRefreshIndicator.setAttribute('data-ready', '');
                    pullRefreshLabel.textContent = 'Lepas untuk memuat ulang';
                } else {
                    pullRefreshIndicator.removeAttribute('data-ready');
                    pullRefreshLabel.textContent = 'Tarik untuk memperbarui';
                }
            }, { passive: false });

            const finishPullToRefresh = async () => {
                pullStartX = null;
                pullStartY = null;
                if (pullDistance < pullRefreshThreshold || requestInProgress || pullRefreshing) {
                    pullDistance = 0;
                    hidePullRefreshIndicator();
                    return;
                }

                pullDistance = 0;
                pullRefreshing = true;
                pullRefreshIndicator.setAttribute('data-loading', '');
                pullRefreshIndicator.style.setProperty('--pull-offset', `${pullRefreshThreshold}px`);
                pullRefreshLabel.textContent = 'Memuat data terbaru...';

                try {
                    await updatePage(window.location.href, { history: 'replace', forceRefresh: true });
                } finally {
                    pullRefreshing = false;
                    hidePullRefreshIndicator();
                }
            };

            document.addEventListener('touchend', () => {
                finishPullToRefresh();
            }, { passive: true });
            document.addEventListener('touchcancel', () => {
                pullStartX = null;
                pullStartY = null;
                pullDistance = 0;
                hidePullRefreshIndicator();
            }, { passive: true });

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
                    const infiniteContainers = [...document.querySelectorAll('[data-infinite-scroll]')]
                        .filter((container) => getInfiniteList(container)?.dataset.nextPage);
                    Promise.all(infiniteContainers.map((container) => window.loadAllInfiniteItems(container)))
                        .then(() => window.print())
                        .catch((error) => {
                            console.error('Gagal memuat seluruh daftar untuk dicetak:', error);
                            showError();
                        });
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

                const mobileMoreMenu = link.closest('.mobile-more');
                if (mobileMoreMenu) {
                    mobileMoreMenu.open = false;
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
                    if (form.matches('.timeline-completion-form')) {
                        loadingButton.dataset.savingOriginalLabel = loadingButton.getAttribute('aria-label') || '';
                        loadingButton.setAttribute('aria-label', 'Menyimpan status tugas...');
                        loadingButton.innerHTML = '<span class="timeline-checkbox-spinner" aria-hidden="true"></span>';
                    } else {
                        loadingButton.innerHTML = '<span class="button-saving-state"><span class="button-saving-spinner" aria-hidden="true"></span><span>Menyimpan...</span></span>';
                    }
                }

                updatePage(url.href, {
                    method,
                    body: data,
                    history: 'replace',
                    message: 'Menyimpan perubahan...',
                    submitter: loadingButton,
                    preserveScroll: form.matches('.timeline-completion-form'),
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
            // Sidebar open/collapse toggle (works on desktop and mobile).
            const sidebarStorageKey = 'bismillah-sidebar-collapsed';
            const sidebarMobileQuery = window.matchMedia('(max-width: 760px)');
            const rootElement = document.documentElement;

            const syncSidebarToggle = () => {
                const isOpen = sidebarMobileQuery.matches
                    ? rootElement.classList.contains('sidebar-open')
                    : !rootElement.classList.contains('sidebar-collapsed');

                document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
                    button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    button.setAttribute('aria-label', isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
                });
            };

            try {
                if (window.localStorage.getItem(sidebarStorageKey) === '1') {
                    rootElement.classList.add('sidebar-collapsed');
                }
            } catch {
                // Storage may be unavailable; the toggle still works for this page.
            }

            document.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }

                if (event.target.closest('[data-sidebar-toggle]')) {
                    if (sidebarMobileQuery.matches) {
                        rootElement.classList.toggle('sidebar-open');
                    } else {
                        rootElement.classList.toggle('sidebar-collapsed');
                        try {
                            window.localStorage.setItem(sidebarStorageKey, rootElement.classList.contains('sidebar-collapsed') ? '1' : '0');
                        } catch {
                            // Ignore unavailable storage.
                        }
                    }
                    syncSidebarToggle();
                    return;
                }

                if (event.target.closest('[data-sidebar-close]')) {
                    rootElement.classList.remove('sidebar-open');
                    syncSidebarToggle();
                    return;
                }

                if (sidebarMobileQuery.matches && event.target.closest('#planner-sidebar a')) {
                    rootElement.classList.remove('sidebar-open');
                    syncSidebarToggle();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && rootElement.classList.contains('sidebar-open')) {
                    rootElement.classList.remove('sidebar-open');
                    syncSidebarToggle();
                }
            });

            sidebarMobileQuery.addEventListener('change', () => {
                rootElement.classList.remove('sidebar-open');
                syncSidebarToggle();
            });

            syncSidebarToggle();
        })();
    </script>
    @include('components.notification-permission-modal')
    <script src="{{ asset('js/firebase-push.js') }}?v={{ filemtime(public_path('js/firebase-push.js')) }}" defer></script>
    <script src="{{ asset('js/notification-bell.js') }}?v={{ filemtime(public_path('js/notification-bell.js')) }}" defer></script>
    <script src="{{ asset('js/notification-permission.js') }}?v={{ filemtime(public_path('js/notification-permission.js')) }}" defer></script>
    @yield('page-scripts')
    @include('components.ad-tracking', ['trackPageView' => false, 'hasAdSensePlacement' => false])
</body>
</html>

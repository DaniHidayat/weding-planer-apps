<!doctype html>
<html lang="id" data-app-theme="{{ \App\Support\AppTheme::currentKey() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <title>{{ $pageTitle }} — Admin Bismillah Nikah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/wedding-planner.css') }}?v={{ filemtime(public_path('css/wedding-planner.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/toast-alerts.css') }}?v={{ filemtime(public_path('css/toast-alerts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/app-theme-admin.css') }}?v={{ filemtime(public_path('css/app-theme-admin.css')) }}">
    @include('components.app-theme')
</head>
<body>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a class="brand" href="{{ route('admin.dashboard') }}">
                <span class="brand-mark">bn</span>
                <span class="brand-copy"><strong>Bismillah</strong><small>ADMIN PANEL</small></span>
            </a>
            <nav class="admin-nav" aria-label="Navigasi admin">
                <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Ringkasan</a>
                <p>PEMANTAUAN</p>
                <a class="{{ request()->routeIs('admin.monitoring.*') ? 'active' : '' }}" href="{{ route('admin.monitoring.index') }}">Monitoring pasangan</a>
                <a class="{{ request()->routeIs('admin.user-monitoring.*') ? 'active' : '' }}" href="{{ route('admin.user-monitoring.index') }}">Monitoring user</a>
                <p>KOMUNIKASI</p>
                <a class="{{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}" href="{{ route('admin.notifications.index') }}">Push notification</a>
                <p>MASTER DATA</p>
                @foreach ([
                    'cities' => 'Kota venue',
                    'vendor-categories' => 'Kategori vendor',
                    'vendors' => 'Katalog vendor',
                    'gift-templates' => 'Template seserahan',
                    'budget-scenarios' => 'Skenario anggaran',
                ] as $key => $label)
                    <a class="{{ request()->route('section') === $key ? 'active' : '' }}" href="{{ route('admin.master-data.index', $key) }}">{{ $label }}</a>
                @endforeach
                <p>PROSPEK</p>
                <a class="{{ request()->routeIs('admin.wedding-organizer-inquiries.*') ? 'active' : '' }}" href="{{ route('admin.wedding-organizer-inquiries.index') }}">Prospek Wedding Organizer</a>
                <p>AKUN</p>
                <a class="{{ request()->routeIs('admin.weddings.*') ? 'active' : '' }}" href="{{ route('admin.weddings.index') }}">Status Premium</a>
                <a class="{{ request()->routeIs('admin.pro-orders.*') ? 'active' : '' }}" href="{{ route('admin.pro-orders.index') }}">Order Premium</a>
                <a class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">Manajemen user</a>
                <a class="{{ request()->routeIs('admin.settings*') ? 'active' : '' }}" href="{{ route('admin.settings') }}">Pengaturan situs</a>
            </nav>
            <div class="admin-sidebar-bottom">
                <div><strong>{{ auth()->user()->name }}</strong><small>Administrator</small></div>
                <a href="{{ route('account.password.edit') }}">Ubah kata sandi</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Logout</button></form>
            </div>
        </aside>
        <main class="admin-main">
            <header class="admin-topbar"><div><span>Admin</span><strong>{{ $pageTitle }}</strong></div><a class="button button-quiet button-small" href="{{ route('account.password.edit') }}">Ubah kata sandi</a></header>
            @include('components.toast-alerts')
            <section class="admin-content">@yield('content')</section>
        </main>
    </div>
    <dialog id="delete-confirm-dialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-confirm-title" aria-describedby="delete-confirm-message">
        <div class="delete-confirm-body">
            <span class="delete-confirm-icon" aria-hidden="true">!</span>
            <p id="delete-confirm-eyebrow" class="dialog-eyebrow">KONFIRMASI HAPUS</p>
            <h2 id="delete-confirm-title" class="dialog-title">Hapus data ini?</h2>
            <p id="delete-confirm-message" class="delete-confirm-message">Data yang dihapus tidak dapat dipulihkan. Pastikan Anda ingin melanjutkan.</p>
            <div class="dialog-actions delete-confirm-actions">
                <button class="button button-quiet" type="button" data-cancel-delete>Batal</button>
                <button id="delete-confirm-button" class="button button-delete-confirm" type="button" data-confirm-delete>Ya, hapus</button>
            </div>
        </div>
    </dialog>
    <script src="{{ asset('js/rupiah-input.js') }}?v={{ filemtime(public_path('js/rupiah-input.js')) }}"></script>
    <script src="{{ asset('js/toast-alerts.js') }}?v={{ filemtime(public_path('js/toast-alerts.js')) }}"></script>
    <script src="{{ asset('js/purchase-links-editor.js') }}?v={{ filemtime(public_path('js/purchase-links-editor.js')) }}"></script>
    <script src="{{ asset('js/table-search.js') }}?v={{ filemtime(public_path('js/table-search.js')) }}"></script>
    <script>
        const deleteDialog = document.getElementById('delete-confirm-dialog');
        let pendingDeleteForm = null;
        const deleteDialogCopy = {
            eyebrow: document.getElementById('delete-confirm-eyebrow'),
            title: document.getElementById('delete-confirm-title'),
            message: document.getElementById('delete-confirm-message'),
            confirm: document.getElementById('delete-confirm-button'),
        };
        const defaultDeleteDialogCopy = Object.fromEntries(
            Object.entries(deleteDialogCopy).map(([key, element]) => [key, element.textContent])
        );

        function applyDeleteDialogCopy(form) {
            Object.entries(deleteDialogCopy).forEach(([key, element]) => {
                const datasetKey = `confirm${key.charAt(0).toUpperCase()}${key.slice(1)}`;
                element.textContent = form.dataset[datasetKey] || defaultDeleteDialogCopy[key];
            });
        }

        document.addEventListener('change', (event) => {
            const input = event.target.closest('[data-image-preview-input]');
            if (!input) return;

            const previewContainer = input.closest('[data-image-preview]');
            const previewImage = previewContainer.querySelector('[data-image-preview-output]');
            const previewPlaceholder = previewContainer.querySelector('[data-image-preview-placeholder]');
            const file = input.files[0];
            const previousUrl = input.dataset.previewUrl;

            if (previousUrl) {
                URL.revokeObjectURL(previousUrl);
                delete input.dataset.previewUrl;
            }

            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                previewImage.hidden = true;
                previewPlaceholder.textContent = 'Pilih file JPG, PNG, atau WebP untuk pratinjau.';
                previewPlaceholder.hidden = false;
                return;
            }

            const previewUrl = URL.createObjectURL(file);
            input.dataset.previewUrl = previewUrl;
            previewImage.src = previewUrl;
            previewImage.alt = `Pratinjau gambar ${file.name}`;
            previewImage.hidden = false;
            previewPlaceholder.hidden = true;
        });

        deleteDialog.addEventListener('close', () => {
            pendingDeleteForm = null;
        });

        document.addEventListener('click', (event) => {
            const dialogTrigger = event.target.closest('[data-open-dialog]');
            if (dialogTrigger) {
                document.getElementById(dialogTrigger.dataset.openDialog)?.showModal();
                return;
            }

            const closeDialogButton = event.target.closest('[data-close-dialog]');
            if (closeDialogButton) {
                closeDialogButton.closest('dialog')?.close();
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

            const button = event.target.closest('[data-cancel-details]');
            if (!button) return;
            event.preventDefault();
            button.closest('form')?.reset();
            const details = button.closest('details');
            if (details) {
                details.open = false;
                details.querySelector('summary')?.focus();
            }
        });
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!form.matches('.inline-delete')) return;

            if (form.dataset.deleteConfirmed !== 'true') {
                event.preventDefault();
                pendingDeleteForm = form;
                applyDeleteDialogCopy(form);
                deleteDialog.showModal();
                return;
            }

            delete form.dataset.deleteConfirmed;
        });
    </script>
</body>
</html>

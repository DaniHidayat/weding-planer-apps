<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';

type AdminSection = {
    key: string;
    label: string;
    url: string;
};

const props = withDefaults(defineProps<{
    sections: AdminSection[];
    urls: {
        dashboard: string;
        monitoring?: string;
        userMonitoring?: string;
        notifications?: string;
        users: string;
        weddings?: string;
        proOrders?: string;
        weddingOrganizerInquiries?: string;
        banners?: string;
        settings: string;
        password: string;
        logout: string;
    };
    userName: string;
    activePage?: string;
    pageTitle?: string;
}>(), {
    activePage: '',
    pageTitle: '',
});

const page = usePage<{
    flash: {
        status: string | null;
    };
}>();

const csrfToken = typeof document === 'undefined'
    ? ''
    : document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

// Halaman admin yang sudah memakai Inertia. Sisanya masih Blade,
// jadi harus tetap memakai <a> agar tidak kena error "valid Inertia response".
const inertiaPages = new Set(['dashboard', 'cities', 'vendors', 'budget-scenarios']);

function usesInertia(key: string): boolean {
    return inertiaPages.has(key);
}
</script>

<template>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <Link class="brand" :href="props.urls.dashboard">
                <span class="brand-mark">bn</span>
                <span class="brand-copy"><strong>Bismillah</strong><small>ADMIN PANEL</small></span>
            </Link>
            <nav class="admin-nav" aria-label="Navigasi admin">
                <Link
                    :class="{ active: props.activePage === 'dashboard' }"
                    :href="props.urls.dashboard"
                    :aria-current="props.activePage === 'dashboard' ? 'page' : undefined"
                >Ringkasan</Link>
                <p>PEMANTAUAN</p>
                <Link
                    v-if="props.urls.monitoring"
                    :class="{ active: props.activePage === 'monitoring' }"
                    :href="props.urls.monitoring"
                    :aria-current="props.activePage === 'monitoring' ? 'page' : undefined"
                >Monitoring pasangan</Link>
                <Link
                    v-if="props.urls.userMonitoring"
                    :class="{ active: props.activePage === 'user-monitoring' }"
                    :href="props.urls.userMonitoring"
                    :aria-current="props.activePage === 'user-monitoring' ? 'page' : undefined"
                >Monitoring user</Link>
                <p>MASTER DATA</p>
                <template v-for="section in props.sections" :key="section.key">
                    <Link
                        v-if="usesInertia(section.key)"
                        :class="{ active: props.activePage === section.key }"
                        :href="section.url"
                        :aria-current="props.activePage === section.key ? 'page' : undefined"
                    >{{ section.label }}</Link>
                    <a
                        v-else
                        :class="{ active: props.activePage === section.key }"
                        :href="section.url"
                        :aria-current="props.activePage === section.key ? 'page' : undefined"
                    >{{ section.label }}</a>
                </template>
                <p>KONTEN</p>
                <Link
                    v-if="props.urls.banners"
                    :class="{ active: props.activePage === 'banners' }"
                    :href="props.urls.banners"
                    :aria-current="props.activePage === 'banners' ? 'page' : undefined"
                >Banner slider</Link>
                <p>KOMUNIKASI</p>
                <Link
                    v-if="props.urls.notifications"
                    :class="{ active: props.activePage === 'notifications' }"
                    :href="props.urls.notifications"
                    :aria-current="props.activePage === 'notifications' ? 'page' : undefined"
                >Push notification</Link>
                <p>PROSPEK</p>
                <Link
                    v-if="props.urls.weddingOrganizerInquiries"
                    :class="{ active: props.activePage === 'organizer-inquiries' }"
                    :href="props.urls.weddingOrganizerInquiries"
                    :aria-current="props.activePage === 'organizer-inquiries' ? 'page' : undefined"
                >Prospek Wedding Organizer</Link>
                <p>AKUN</p>
                <a
                    v-if="props.urls.weddings"
                    :class="{ active: props.activePage === 'weddings' }"
                    :href="props.urls.weddings"
                    :aria-current="props.activePage === 'weddings' ? 'page' : undefined"
                >Status Premium</a>
                <a
                    v-if="props.urls.proOrders"
                    :class="{ active: props.activePage === 'pro-orders' }"
                    :href="props.urls.proOrders"
                    :aria-current="props.activePage === 'pro-orders' ? 'page' : undefined"
                >Order Premium</a>
                <a
                    :class="{ active: props.activePage === 'users' }"
                    :href="props.urls.users"
                    :aria-current="props.activePage === 'users' ? 'page' : undefined"
                >Manajemen user</a>
                <a
                    :class="{ active: props.activePage === 'settings' }"
                    :href="props.urls.settings"
                    :aria-current="props.activePage === 'settings' ? 'page' : undefined"
                >Pengaturan situs</a>
            </nav>
            <div class="admin-sidebar-bottom">
                <div><strong>{{ props.userName }}</strong><small>Administrator</small></div>
                <a :href="props.urls.password">Ubah kata sandi</a>
                <form method="POST" :action="props.urls.logout">
                    <input type="hidden" name="_token" :value="csrfToken">
                    <button type="submit">Logout</button>
                </form>
            </div>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <div><span>Admin</span><strong>{{ props.pageTitle }}</strong></div>
                <a class="button button-quiet button-small" :href="props.urls.password">Ubah kata sandi</a>
            </header>
            <div v-if="page.props.flash.status" class="toast-region" aria-live="polite">
                <div class="toast toast-success" role="status">
                    <span class="toast-mark" aria-hidden="true">✓</span>
                    <span class="toast-copy">{{ page.props.flash.status }}</span>
                </div>
            </div>
            <section class="admin-content">
                <slot />
            </section>
        </main>
    </div>
</template>

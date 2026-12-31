<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import NotificationBell from '../Components/NotificationBell.vue';
import AdSenseUnit from '../Components/AdSenseUnit.vue';
import { clearInertiaPageCache } from '../inertiaPageCache';

type SharedProps = {
    auth: {
        user: { name: string } | null;
    };
    flash: {
        status: string | null;
    };
    organizerContact: {
        ready: boolean;
        email: string;
        whatsappUrl: string;
    };
    adsense?: {
        enabled: boolean;
        publisher_id: string;
        slot_id: string;
    };
    subscription?: {
        isPremium: boolean;
    };
};

const props = withDefaults(defineProps<{
    activePage?: 'dashboard' | 'timeline' | 'scenarios' | 'budget' | 'savings' | 'gifts' | 'documents' | 'vendors' | 'guests' | 'rundown' | 'playlist' | 'partner' | 'report' | 'pro';
    wedding: {
        bride_name: string;
        groom_name: string;
    };
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
}>(), {
    activePage: 'timeline',
});

const page = usePage<SharedProps>();
const isPremium = computed(() => Boolean(page.props.subscription?.isPremium));
const businessHelpHref = computed(() => {
    const email = page.props.organizerContact.email.trim();
    return email
        ? `mailto:${email}?subject=${encodeURIComponent('Bantuan Bisnis - Bismillah Nikah')}`
        : '/';
});
const csrfToken = typeof document === 'undefined'
    ? ''
    : document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
const donationPromptStorageKey = 'bismillah-dashboard-donation-prompt-shown-at';
const navigationGroups: Array<{
    name: string;
    items: Array<{
        name: string;
        href: string;
        icon: string;
        tone: 'green' | 'gold' | 'blue' | 'purple' | 'peach' | 'rose';
        badge?: string;
        page?: 'dashboard' | 'timeline' | 'scenarios' | 'budget' | 'savings' | 'gifts' | 'documents' | 'vendors' | 'guests' | 'rundown' | 'playlist' | 'partner' | 'report';
    }>;
}> = [
    {
        name: 'WORKSPACE',
        items: [
            { name: 'Dashboard', href: '/dashboard', icon: '⌂', tone: 'green', page: 'dashboard' },
            { name: 'Timeline', href: '/timeline', icon: '◷', tone: 'blue', page: 'timeline' },
        ],
    },
    {
        name: 'KEUANGAN',
        items: [
            { name: 'Skenario budget', href: '/scenarios', icon: '◈', tone: 'purple', page: 'scenarios' },
            { name: 'Anggaran', href: '/budget', icon: '▤', tone: 'gold', page: 'budget' },
            { name: 'Target tabungan', href: '/savings', icon: '◉', tone: 'gold', page: 'savings' },
        ],
    },
    {
        name: 'PERSIAPAN',
        items: [
            { name: 'Seserahan', href: '/gifts', icon: '♧', tone: 'green', page: 'gifts' },
            { name: 'Administrasi', href: '/documents', icon: '▧', tone: 'blue', page: 'documents' },
            { name: 'Vendor', href: '/vendors', icon: '✳', tone: 'peach', page: 'vendors' },
        ],
    },
    {
        name: 'HARI-H',
        items: [
            { name: 'Daftar tamu', href: '/guests', icon: '♙', tone: 'rose', page: 'guests' },
            { name: 'Rundown acara', href: '/rundown', icon: '☷', tone: 'blue', page: 'rundown' },
            { name: 'Playlist', href: '/playlist', icon: '♫', tone: 'purple', page: 'playlist' },
        ],
    },
    {
        name: 'KOLABORASI',
        items: [
            { name: 'Ajak Pasangan', href: '/account/partner', icon: '♡', tone: 'rose', badge: 'NEW', page: 'partner' },
        ],
    },
    {
        name: 'LAPORAN',
        items: [
            { name: 'Laporan', href: '/report', icon: '▦', tone: 'purple', badge: 'PREMIUM', page: 'report' },
        ],
    },
];

function resetDonationPrompt(): void {
    window.localStorage.removeItem(donationPromptStorageKey);
}

function handleLogoutSubmit(): void {
    clearInertiaPageCache();
    resetDonationPrompt();
}

const morePages: Array<{ name: string; href: string; page?: 'scenarios' | 'savings' | 'gifts' | 'documents' | 'vendors' | 'guests' | 'rundown' | 'playlist' | 'report' }> = [
    { name: 'Skenario budget', href: '/scenarios', page: 'scenarios' },
    { name: 'Target tabungan', href: '/savings', page: 'savings' },
    { name: 'Seserahan', href: '/gifts', page: 'gifts' },
    { name: 'Administrasi', href: '/documents', page: 'documents' },
    { name: 'Vendor', href: '/vendors', page: 'vendors' },
    { name: 'Daftar tamu', href: '/guests', page: 'guests' },
    { name: 'Rundown acara', href: '/rundown', page: 'rundown' },
    { name: 'Playlist', href: '/playlist', page: 'playlist' },
    { name: 'Laporan', href: '/report', page: 'report' },
];

const sidebarStorageKey = 'bismillah-sidebar-collapsed';
const sidebarCollapsed = ref(false);
const sidebarOpen = ref(false);
const sidebarIsMobile = ref(false);
let sidebarMediaQuery: MediaQueryList | null = null;

const sidebarExpanded = computed(() => sidebarIsMobile.value ? sidebarOpen.value : !sidebarCollapsed.value);

function applySidebarState(): void {
    const root = document.documentElement;
    root.classList.toggle('sidebar-collapsed', !sidebarIsMobile.value && sidebarCollapsed.value);
    root.classList.toggle('sidebar-open', sidebarIsMobile.value && sidebarOpen.value);
}

function toggleSidebar(): void {
    if (sidebarIsMobile.value) {
        sidebarOpen.value = !sidebarOpen.value;
    } else {
        sidebarCollapsed.value = !sidebarCollapsed.value;
        try {
            window.localStorage.setItem(sidebarStorageKey, sidebarCollapsed.value ? '1' : '0');
        } catch {
            // Storage may be unavailable; the toggle still works for this page.
        }
    }

    applySidebarState();
}

function closeSidebar(): void {
    sidebarOpen.value = false;
    applySidebarState();
}

function handleSidebarMediaChange(event: MediaQueryListEvent): void {
    sidebarIsMobile.value = event.matches;
    sidebarOpen.value = false;
    applySidebarState();
}

function handleSidebarKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && sidebarOpen.value) {
        closeSidebar();
    }
}

function handleSidebarNavClick(event: MouseEvent): void {
    if (!sidebarIsMobile.value) {
        return;
    }

    if (event.target instanceof Element && event.target.closest('a')) {
        closeSidebar();
    }
}

onMounted(() => {
    sidebarMediaQuery = window.matchMedia('(max-width: 760px)');
    sidebarIsMobile.value = sidebarMediaQuery.matches;

    try {
        sidebarCollapsed.value = window.localStorage.getItem(sidebarStorageKey) === '1';
    } catch {
        sidebarCollapsed.value = false;
    }

    sidebarMediaQuery.addEventListener('change', handleSidebarMediaChange);
    window.addEventListener('keydown', handleSidebarKeydown);
    applySidebarState();
});

onBeforeUnmount(() => {
    sidebarMediaQuery?.removeEventListener('change', handleSidebarMediaChange);
    window.removeEventListener('keydown', handleSidebarKeydown);
    document.documentElement.classList.remove('sidebar-collapsed', 'sidebar-open');
});
</script>

<template>
    <div class="app-shell" id="planner-shell">
        <aside id="planner-sidebar" class="sidebar" @click="handleSidebarNavClick">
            <button type="button" class="sidebar-close" aria-label="Tutup menu navigasi" @click="closeSidebar">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" focusable="false" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
            </button>
            <Link class="brand" href="/dashboard" aria-label="Bismillah Nikah, beranda">
                <span class="brand-mark">bn</span>
                <span class="brand-copy"><strong>Bismillah</strong><small>WEDDING PLANNER</small></span>
            </Link>
            <div class="wedding-switcher">
                <div class="couple-avatar">
                    {{ wedding.bride_name.slice(0, 1) }}<span>&</span>{{ wedding.groom_name.slice(0, 1) }}
                </div>
                <div class="switcher-copy">
                    <strong>{{ wedding.bride_name }} &amp; {{ wedding.groom_name }}</strong>
                    <span class="switcher-meta">
                        <small>Rencana pernikahan</small>
                        <span v-if="isPremium" class="plan-badge is-premium">Premium</span>
                        <Link v-else class="plan-badge is-upgrade" href="/paket-berbayar">Upgrade Premium</Link>
                    </span>
                </div>
            </div>
            <nav class="side-nav" aria-label="Navigasi utama">
                <template v-for="group in navigationGroups" :key="group.name">
                    <p class="nav-caption" :class="{ 'nav-caption-spaced': group.name !== 'WORKSPACE' }">{{ group.name }}</p>
                    <template v-for="item in group.items" :key="item.href">
                        <Link
                            v-if="item.page"
                            class="nav-link"
                            :class="{ active: props.activePage === item.page }"
                            :href="item.href"
                            :aria-current="props.activePage === item.page ? 'page' : undefined"
                        >
                            <span class="nav-icon" :class="`tone-${item.tone}`" aria-hidden="true">{{ item.icon }}</span>{{ item.name }}
                            <span v-if="item.badge" class="nav-badge">{{ item.badge }}</span>
                            <span v-if="item.page === 'timeline'" class="nav-count">{{ navigation.remaining_tasks }}</span>
                        </Link>
                        <a v-else class="nav-link" :href="item.href">
                            <span class="nav-icon" :class="`tone-${item.tone}`" aria-hidden="true">{{ item.icon }}</span>{{ item.name }}
                        </a>
                    </template>
                </template>
                <p class="nav-caption nav-caption-spaced">BANTUAN</p>
                <a class="nav-link" :href="businessHelpHref">
                    <span class="nav-icon tone-blue" aria-hidden="true">?</span>Bantuan Bisnis
                </a>
            </nav>
            <div class="sidebar-bottom">
                <div class="profile-button">
                    <span class="profile-avatar">{{ navigation.user_name.slice(0, 1) }}</span>
                    <span><strong>{{ navigation.user_name }}</strong><small>Pemilik rencana</small></span>
                </div>
                <div class="account-links">
                    <a href="/account/partner">Ajak Pasangan</a>
                    <a href="/account/devices">Perangkat yang login</a>
                    <form method="POST" action="/logout" @submit="handleLogoutSubmit">
                        <input type="hidden" name="_token" :value="csrfToken">
                        <button type="submit" aria-label="Logout dari akun">Logout</button>
                    </form>
                </div>
            </div>
        </aside>
        <div class="sidebar-backdrop" aria-hidden="true" @click="closeSidebar"></div>

        <main class="main-area">
            <header class="topbar">
                <button
                    type="button"
                    class="sidebar-toggle icon-button"
                    aria-controls="planner-sidebar"
                    :aria-expanded="sidebarExpanded ? 'true' : 'false'"
                    :aria-label="sidebarExpanded ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                    @click="toggleSidebar"
                >
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" focusable="false" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16"></path>
                    </svg>
                </button>
                <div class="breadcrumb"><span>Workspace</span><span class="crumb-separator">/</span><strong>{{ props.activePage === 'dashboard' ? 'Dashboard' : props.activePage === 'budget' ? 'Anggaran' : props.activePage === 'scenarios' ? 'Skenario budget' : props.activePage === 'savings' ? 'Target tabungan' : props.activePage === 'gifts' ? 'Seserahan' : props.activePage === 'documents' ? 'Administrasi' : props.activePage === 'vendors' ? 'Vendor' : props.activePage === 'guests' ? 'Daftar tamu' : props.activePage === 'rundown' ? 'Rundown acara' : props.activePage === 'playlist' ? 'Playlist' : props.activePage === 'partner' ? 'Ajak Pasangan' : props.activePage === 'report' ? 'Laporan' : props.activePage === 'pro' ? 'Paket Berbayar' : 'Timeline' }}</strong></div>
                <div class="topbar-actions">
                    <span class="today-label">{{ navigation.today }}</span>
                    <Link class="topbar-pro-link" href="/paket-berbayar" aria-label="Paket Berbayar - buka halaman Paket Berbayar">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" focusable="false" aria-hidden="true">
                            <path d="M6 3h12l4 6-10 12L2 9l4-6z"></path>
                            <path d="M2 9h20M9 3 7 9l5 12M15 3l2 6-5 12"></path>
                        </svg>
                        <span>Paket Berbayar</span>
                    </Link>
                    <NotificationBell />
                    <a class="top-avatar" href="/account/devices" aria-label="Perangkat login">
                        {{ navigation.user_name.slice(0, 1) }}
                    </a>
                </div>
            </header>
            <div v-if="page.props.flash.status" class="toast-region" data-toast-region aria-live="polite">
                <div class="toast toast-success" role="status">
                    <span class="toast-mark" aria-hidden="true">✓</span>
                    <span class="toast-copy">{{ page.props.flash.status }}</span>
                </div>
            </div>
            <section class="page-content">
                <slot />
            </section>
            <AdSenseUnit :adsense="page.props.adsense" />
            <footer class="app-footer">
                <span>Direncanakan dengan hati <span class="heart">♥</span></span>
                <span>Data tersimpan di akunmu</span>
            </footer>
        </main>
    </div>

    <nav class="mobile-nav" id="planner-mobile-nav" aria-label="Navigasi mobile">
        <Link class="mobile-nav-link" :class="{ active: props.activePage === 'dashboard' }" href="/dashboard" :aria-current="props.activePage === 'dashboard' ? 'page' : undefined">
            <span class="mobile-nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9"></path><path d="M9 21v-6h6v6"></path></svg>
            </span>
            Beranda
        </Link>
        <Link class="mobile-nav-link" :class="{ active: props.activePage === 'timeline' }" href="/timeline" :aria-current="props.activePage === 'timeline' ? 'page' : undefined">
            <span class="mobile-nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
            </span>
            Timeline
        </Link>
        <Link class="mobile-nav-link" :class="{ active: props.activePage === 'budget' }" href="/budget" :aria-current="props.activePage === 'budget' ? 'page' : undefined">
            <span class="mobile-nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false"><rect x="4" y="4" width="16" height="16" rx="2"></rect><path d="M8 9h8M8 13h8M8 17h8"></path></svg>
            </span>
            Anggaran
        </Link>
        <details class="mobile-more">
            <summary class="mobile-nav-link">
                <span class="mobile-nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" focusable="false"><circle cx="5" cy="12" r="1.5"></circle><circle cx="12" cy="12" r="1.5"></circle><circle cx="19" cy="12" r="1.5"></circle></svg>
                </span>
                Lainnya
            </summary>
            <div class="mobile-more-panel">
                <template v-for="item in morePages" :key="item.href">
                    <Link
                        v-if="item.page"
                        :href="item.href"
                        :aria-current="props.activePage === item.page ? 'page' : undefined"
                    >{{ item.name }}</Link>
                    <a v-else :href="item.href">{{ item.name }}</a>
                </template>
                <a
                    href="/account/partner"
                    :class="{ active: props.activePage === 'partner' }"
                    :aria-current="props.activePage === 'partner' ? 'page' : undefined"
                >
                    Ajak Pasangan <span class="nav-badge">NEW</span>
                </a>
                <a :href="businessHelpHref">Bantuan Bisnis</a>
                <form method="POST" action="/logout" @submit="handleLogoutSubmit">
                    <input type="hidden" name="_token" :value="csrfToken">
                    <button type="submit" aria-label="Logout dari akun">Logout</button>
                </form>
            </div>
        </details>
    </nav>
</template>

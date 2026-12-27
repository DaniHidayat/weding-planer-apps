<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

type NotificationItem = {
    id: string;
    title: string;
    body: string;
    created_at_label: string;
    created_at_iso: string;
    read: boolean;
};

const open = ref(false);
const loading = ref(false);
const error = ref('');
const notifications = ref<NotificationItem[]>([]);
const unreadCount = ref(0);
const centerRef = ref<HTMLElement | null>(null);
const firebaseAvailable = ref(false);
const enablingPush = ref(false);
const enableMessage = ref('');
const pushPermission = ref<'default' | 'granted' | 'denied' | 'unsupported'>(readPushPermission());

let pollTimer: number | null = null;

function readPushPermission(): 'default' | 'granted' | 'denied' | 'unsupported' {
    if (typeof window === 'undefined' || !('Notification' in window)) {
        return 'unsupported';
    }

    return Notification.permission as 'default' | 'granted' | 'denied';
}

const showPermissionCta = computed(() => firebaseAvailable.value
    && (pushPermission.value === 'default' || pushPermission.value === 'denied' || enableMessage.value !== ''));

async function enablePush(): Promise<void> {
    if (enablingPush.value) {
        return;
    }

    const bnPush = (window as any).BnPush;
    if (!bnPush) {
        enableMessage.value = 'Fitur notifikasi belum siap. Muat ulang halaman.';
        return;
    }

    enablingPush.value = true;
    enableMessage.value = '';
    try {
        const result = await bnPush.enable();
        pushPermission.value = readPushPermission();
        enableMessage.value = typeof result?.message === 'string'
            ? result.message
            : (result?.ok ? 'Notifikasi browser aktif di perangkat ini.' : 'Gagal mengaktifkan notifikasi.');
        if (result?.ok) {
            try {
                window.localStorage.removeItem('bn-notification-prompt-dismissed-at');
            } catch {
                // Storage may be unavailable.
            }
        }
    } catch {
        pushPermission.value = readPushPermission();
        enableMessage.value = 'Gagal mengaktifkan notifikasi.';
    } finally {
        enablingPush.value = false;
    }
}

const csrfToken = typeof document === 'undefined'
    ? ''
    : document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

async function load(): Promise<void> {
    try {
        const response = await fetch('/notifications', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) {
            throw new Error('failed');
        }
        const data = await response.json();
        notifications.value = data.notifications ?? [];
        unreadCount.value = Number(data.unread_count ?? 0);
        if (data.firebase) {
            (window as any).__BN_FIREBASE__ = data.firebase;
            firebaseAvailable.value = true;
            window.dispatchEvent(new CustomEvent('bn-firebase-config', { detail: data.firebase }));
        } else {
            firebaseAvailable.value = false;
        }
        error.value = '';
    } catch {
        error.value = 'Gagal memuat notifikasi.';
    }
}

async function markRead(item: NotificationItem): Promise<void> {
    if (item.read) {
        return;
    }
    item.read = true;
    unreadCount.value = Math.max(0, unreadCount.value - 1);
    try {
        await fetch(`/notifications/${item.id}/read`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
        });
    } catch {
        // Keep local read state; next refresh syncs.
    }
}

async function markAllRead(): Promise<void> {
    if (unreadCount.value === 0) {
        return;
    }
    notifications.value = notifications.value.map((item) => ({ ...item, read: true }));
    unreadCount.value = 0;
    try {
        await fetch('/notifications/read-all', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
        });
    } catch {
        // Next refresh syncs.
    }
}

function toggle(): void {
    open.value = !open.value;
    if (open.value) {
        pushPermission.value = readPushPermission();
        enableMessage.value = '';
        loading.value = notifications.value.length === 0;
        load().finally(() => {
            loading.value = false;
        });
    }
}

function handleOutsideClick(event: MouseEvent): void {
    if (centerRef.value && !centerRef.value.contains(event.target as Node)) {
        open.value = false;
    }
}

function handleNotificationReceived(): void {
    load();
}

onMounted(() => {
    load();
    document.addEventListener('click', handleOutsideClick);
    window.addEventListener('bn-notification-received', handleNotificationReceived);
    pollTimer = window.setInterval(() => {
        if (!document.hidden) {
            load();
        }
    }, 60000);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleOutsideClick);
    window.removeEventListener('bn-notification-received', handleNotificationReceived);
    if (pollTimer !== null) {
        window.clearInterval(pollTimer);
    }
});
</script>

<template>
    <div ref="centerRef" class="notification-center">
        <button
            type="button"
            class="icon-button notification-button"
            aria-label="Notifikasi"
            :aria-expanded="open ? 'true' : 'false'"
            title="Notifikasi"
            @click.stop="toggle"
        >
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            <span v-if="unreadCount > 0" class="notification-badge">{{ unreadCount > 99 ? '99+' : unreadCount }}</span>
        </button>
        <div v-if="open" class="notification-panel">
            <div class="notification-panel-head">
                <strong>Notifikasi</strong>
                <button type="button" @click="markAllRead">Tandai semua dibaca</button>
            </div>
            <div class="notification-list">
                <p v-if="loading" class="notification-empty">Memuat notifikasi...</p>
                <p v-else-if="error" class="notification-empty">{{ error }}</p>
                <p v-else-if="notifications.length === 0" class="notification-empty">Belum ada notifikasi.</p>
                <template v-else>
                    <button
                        v-for="item in notifications"
                        :key="item.id"
                        type="button"
                        class="notification-item"
                        :class="{ 'is-unread': !item.read }"
                        @click="markRead(item)"
                    >
                        <strong>{{ item.title }}</strong>
                        <p>{{ item.body }}</p>
                        <small>{{ item.created_at_label }}</small>
                    </button>
                </template>
            </div>
            <div v-if="showPermissionCta" class="notification-permission-cta" :class="{ 'is-blocked': pushPermission === 'denied' && enableMessage === '' }">
                <template v-if="pushPermission === 'default'">
                    <p>Agar pengingat dan info penting masuk ke perangkat ini, aktifkan notifikasi.</p>
                    <button
                        type="button"
                        class="button button-primary button-small"
                        :disabled="enablingPush"
                        @click="enablePush"
                    >{{ enablingPush ? 'Mengaktifkan...' : 'Aktifkan notifikasi' }}</button>
                </template>
                <p v-else-if="pushPermission === 'denied' && enableMessage === ''">Notifikasi diblokir browser. Buka pengaturan situs di browser, izinkan notifikasi, lalu muat ulang halaman.</p>
                <small v-if="enableMessage !== ''" role="status" aria-live="polite">{{ enableMessage }}</small>
            </div>
        </div>
    </div>
</template>

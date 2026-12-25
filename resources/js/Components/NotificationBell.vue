<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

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
const hasFirebase = ref(false);
const pushStatus = ref('');
const pushEnabling = ref(false);
const pushEnabled = ref(false);
const centerRef = ref<HTMLElement | null>(null);

let pollTimer: number | null = null;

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
        hasFirebase.value = Boolean(data.firebase);
        if (data.firebase) {
            (window as any).__BN_FIREBASE__ = data.firebase;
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
        loading.value = notifications.value.length === 0;
        load().finally(() => {
            loading.value = false;
        });
    }
}

async function enablePush(): Promise<void> {
    const push = (window as any).BnPush;
    if (!push) {
        pushStatus.value = 'Skrip push belum dimuat.';
        return;
    }
    pushEnabling.value = true;
    pushStatus.value = 'Meminta izin notifikasi...';
    const result = await push.enable();
    pushEnabling.value = false;
    pushStatus.value = result.message;
    if (result.ok) {
        pushEnabled.value = true;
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
            <div class="notification-panel-foot">
                <button
                    v-if="hasFirebase && !pushEnabled"
                    type="button"
                    class="button button-quiet button-small"
                    :disabled="pushEnabling"
                    @click="enablePush"
                >Aktifkan notifikasi browser</button>
                <small v-if="pushStatus">{{ pushStatus }}</small>
            </div>
        </div>
    </div>
</template>

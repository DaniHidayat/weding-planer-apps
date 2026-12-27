<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminLayout from '../../../Layouts/AdminLayout.vue';

type AdminSection = {
    key: string;
    label: string;
    url: string;
};

type Customer = {
    id: string;
    name: string;
    email: string;
};

type City = {
    id: string;
    name: string;
    wedding_count: number;
};

type HistoryItem = {
    id: string;
    title: string;
    body: string;
    target_type: 'all' | 'user' | 'city';
    target_label: string;
    recipients_count: number;
    sent_count: number;
    failed_count: number;
    sender_name: string;
    created_at_label: string;
};

type NotificationStats = {
    total_customers: number;
    allowed_users: number;
    disallowed_users: number;
    allowed_percent: number;
    disallowed_percent: number;
    registered_devices: number;
};

type Subscriber = {
    id: string;
    name: string;
    email: string | null;
    devices_count: number;
    device_labels: string[];
    last_used_at_label: string | null;
    registered_at_label: string | null;
};

const props = defineProps<{
    sections: AdminSection[];
    customers: Customer[];
    cities: City[];
    history: HistoryItem[];
    subscribers: Subscriber[];
    notificationStats: NotificationStats;
    firebaseConfigured: boolean;
    filters: { q: string };
    urls: {
        dashboard: string;
        monitoring?: string;
        userMonitoring?: string;
        notifications?: string;
        users: string;
        settings: string;
        password: string;
        logout: string;
    };
    userName: string;
}>();

const form = useForm({
    title: '',
    body: '',
    target_type: 'all' as 'all' | 'user' | 'city',
    target_user_id: '',
    target_city_id: '',
});

const targetSummary = computed(() => {
    if (form.target_type === 'all') {
        return 'Dikirim ke semua customer terdaftar.';
    }
    if (form.target_type === 'user') {
        const user = props.customers.find((item) => item.id === form.target_user_id);
        return user ? `Dikirim hanya ke ${user.name}.` : 'Pilih satu customer tujuan.';
    }
    const city = props.cities.find((item) => item.id === form.target_city_id);
    return city
        ? `Dikirim ke customer yang venue pernikahannya di ${city.name} (${city.wedding_count} pasangan).`
        : 'Pilih wilayah/kota tujuan.';
});

function submit(): void {
    form.post(`${props.urls.notifications}/send`, {
        preserveScroll: true,
        onSuccess: () => form.reset('title', 'body'),
    });
}
</script>

<template>
    <Head title="Push Notification — Admin Bismillah Nikah" />
    <AdminLayout
        :sections="props.sections"
        :user-name="props.userName"
        :urls="props.urls"
        active-page="notifications"
        page-title="Push Notification"
    >
        <section class="dash-hero">
            <div class="dash-hero-copy">
                <p class="dash-eyebrow">KIRIM PESAN</p>
                <h1>Push notification</h1>
                <p class="dash-subtitle">Kirim pesan ke semua customer, customer tertentu, atau customer di wilayah/kota tertentu. Semua pesan juga tersimpan di riwayat ikon lonceng masing-masing user.</p>
            </div>
        </section>

        <section class="admin-stat-grid" aria-label="Status izin notifikasi customer">
            <article class="card card-pad admin-stat-card">
                <div class="admin-stat-heading">
                    <span class="admin-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                    </span>
                    <small>Mengizinkan notifikasi</small>
                </div>
                <strong>{{ props.notificationStats.allowed_users }} user</strong>
                <span>{{ props.notificationStats.allowed_percent }}% dari {{ props.notificationStats.total_customers }} customer</span>
            </article>
            <article class="card card-pad admin-stat-card">
                <div class="admin-stat-heading">
                    <span class="admin-stat-icon rose" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            <path d="M3 3l18 18"></path>
                        </svg>
                    </span>
                    <small>Belum mengizinkan</small>
                </div>
                <strong>{{ props.notificationStats.disallowed_users }} user</strong>
                <span>{{ props.notificationStats.disallowed_percent }}% customer belum aktifkan notifikasi</span>
            </article>
            <article class="card card-pad admin-stat-card">
                <div class="admin-stat-heading">
                    <span class="admin-stat-icon gold" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <rect x="7" y="2" width="10" height="20" rx="2"></rect>
                            <path d="M11 18h2"></path>
                        </svg>
                    </span>
                    <small>Perangkat terdaftar</small>
                </div>
                <strong>{{ props.notificationStats.registered_devices }} perangkat</strong>
                <span>Total token push customer yang tersimpan</span>
            </article>
        </section>

        <div v-if="!props.firebaseConfigured" class="card card-pad admin-notice" style="margin-bottom: 16px">
            <div>
                <strong>Firebase belum dikonfigurasi</strong>
                <p>Notifikasi tetap tersimpan di riwayat lonceng user, tetapi belum dikirim sebagai push ke perangkat. Atur Service Account JSON / Server Key di halaman pengaturan.</p>
            </div>
            <a class="button button-quiet button-small" :href="props.urls.settings">Buka pengaturan</a>
        </div>

        <section class="card card-pad" style="margin-bottom: 18px">
            <h2 class="dash-section-title" style="margin-bottom: 12px">Tulis pesan</h2>
            <form class="notification-compose-form" @submit.prevent="submit">
                <label>Judul
                    <input v-model="form.title" type="text" maxlength="120" required placeholder="Contoh: Jangan lupa lengkapi timeline">
                    <small v-if="form.errors.title" class="error" role="alert">{{ form.errors.title }}</small>
                </label>
                <label>Isi pesan
                    <textarea v-model="form.body" rows="4" maxlength="1000" required placeholder="Tulis pesan singkat untuk customer..."></textarea>
                    <small v-if="form.errors.body" class="error" role="alert">{{ form.errors.body }}</small>
                </label>
                <fieldset class="notification-target-options">
                    <legend>Target penerima</legend>
                    <label class="notification-radio">
                        <input v-model="form.target_type" type="radio" value="all">
                        <span>Semua user</span>
                    </label>
                    <label class="notification-radio">
                        <input v-model="form.target_type" type="radio" value="user">
                        <span>User tertentu</span>
                    </label>
                    <label class="notification-radio">
                        <input v-model="form.target_type" type="radio" value="city">
                        <span>Wilayah / kota tertentu</span>
                    </label>
                </fieldset>
                <label v-if="form.target_type === 'user'">Pilih user
                    <select v-model="form.target_user_id" required>
                        <option value="" disabled>Pilih customer...</option>
                        <option v-for="customer in props.customers" :key="customer.id" :value="customer.id">
                            {{ customer.name }} — {{ customer.email }}
                        </option>
                    </select>
                    <small v-if="form.errors.target_user_id" class="error" role="alert">{{ form.errors.target_user_id }}</small>
                    <small v-if="props.customers.length === 0" class="muted">Belum ada customer.</small>
                </label>
                <label v-if="form.target_type === 'city'">Pilih wilayah / kota venue
                    <select v-model="form.target_city_id" required>
                        <option value="" disabled>Pilih kota...</option>
                        <option v-for="city in props.cities" :key="city.id" :value="city.id" :disabled="city.wedding_count === 0">
                            {{ city.name }} ({{ city.wedding_count }} pasangan)
                        </option>
                    </select>
                    <small v-if="form.errors.target_city_id" class="error" role="alert">{{ form.errors.target_city_id }}</small>
                </label>
                <p class="muted" style="font-size: 11px">{{ targetSummary }}</p>
                <small v-if="form.errors.target_type" class="error" role="alert">{{ form.errors.target_type }}</small>
                <div>
                    <button class="button button-primary" type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Mengirim...' : 'Kirim notifikasi' }}
                    </button>
                </div>
            </form>
        </section>

        <section class="dash-section" aria-labelledby="notification-subscribers-title" style="margin-top: 8px">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title" id="notification-subscribers-title">User yang mengaktifkan notifikasi</h2>
                    <p>Customer yang sudah mengizinkan notifikasi di perangkatnya (maksimal 200 teratas).</p>
                </div>
            </div>
            <div class="card data-list">
                <div class="table-wrap">
                    <table class="responsive-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Perangkat</th>
                                <th>Terakhir aktif</th>
                                <th>Terdaftar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="subscriber in props.subscribers" :key="subscriber.id">
                                <td data-label="User">
                                    <strong>{{ subscriber.name }}</strong>
                                    <small class="block muted">{{ subscriber.email || '—' }}</small>
                                </td>
                                <td data-label="Perangkat">
                                    {{ subscriber.devices_count }} perangkat
                                    <small v-if="subscriber.device_labels.length" class="block muted">{{ subscriber.device_labels.join(', ') }}</small>
                                </td>
                                <td data-label="Terakhir aktif">{{ subscriber.last_used_at_label || '—' }}</td>
                                <td data-label="Terdaftar">{{ subscriber.registered_at_label || '—' }}</td>
                            </tr>
                            <tr v-if="props.subscribers.length === 0">
                                <td colspan="4" class="table-empty-cell">
                                    <div class="empty-state table-empty-state" role="status" aria-live="polite">
                                        <strong>Belum ada user yang mengaktifkan notifikasi</strong>
                                        <p>Customer yang mengizinkan notifikasi di perangkatnya akan tampil di sini.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="dash-section" aria-labelledby="notification-history-title" style="margin-top: 8px">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title" id="notification-history-title">Riwayat pengiriman</h2>
                    <p>50 notifikasi terakhir yang dikirim admin.</p>
                </div>
            </div>
            <div class="card data-list">
                <div class="table-wrap">
                    <table class="responsive-table">
                        <thead>
                            <tr>
                                <th>Pesan</th>
                                <th>Target</th>
                                <th>Penerima</th>
                                <th>Terkirim push</th>
                                <th>Dikirim oleh</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in props.history" :key="item.id">
                                <td data-label="Pesan">
                                    <strong>{{ item.title }}</strong>
                                    <small class="block muted">{{ item.body }}</small>
                                </td>
                                <td data-label="Target">{{ item.target_label }}</td>
                                <td data-label="Penerima">{{ item.recipients_count }} user</td>
                                <td data-label="Terkirim push">
                                    {{ item.sent_count }} terkirim<span v-if="item.failed_count > 0"> · {{ item.failed_count }} gagal</span>
                                </td>
                                <td data-label="Dikirim oleh">{{ item.sender_name }}</td>
                                <td data-label="Waktu">{{ item.created_at_label }}</td>
                            </tr>
                            <tr v-if="props.history.length === 0">
                                <td colspan="6" class="table-empty-cell">
                                    <div class="empty-state table-empty-state" role="status" aria-live="polite">
                                        <strong>Belum ada notifikasi terkirim</strong>
                                        <p>Notifikasi yang dikirim admin akan tampil di sini.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </AdminLayout>
</template>

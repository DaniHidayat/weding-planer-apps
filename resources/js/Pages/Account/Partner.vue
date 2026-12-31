<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';

type Invitation = {
    id: string;
    status: string;
    status_label: string;
    is_active: boolean;
    expires_at: string | null;
    expires_at_label: string;
    created_at_label: string;
};

type SharedProps = {
    errors?: {
        invitation?: string;
        partner?: string;
    };
};

const props = defineProps<{
    activePage: 'partner';
    wedding: {
        bride_name: string;
        groom_name: string;
    };
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
    isOwner: boolean;
    partner: {
        name: string;
        joined_at_label: string | null;
    } | null;
    canCreateInvitation: boolean;
    invitations: Invitation[];
    newInvitationUrl: string | null;
    urls: {
        store: string;
        destroy: string;
        removeMember: string;
        dashboard: string;
    };
}>();

const page = usePage<SharedProps>();
const createForm = useForm({});
const revokeForm = useForm({});
const removeForm = useForm({});
const removeDialog = ref<HTMLDialogElement | null>(null);
const copied = ref(false);
const copyFailed = ref(false);
const revokingId = ref<string | null>(null);

watch(() => props.newInvitationUrl, () => {
    copied.value = false;
    copyFailed.value = false;
});

const whatsappUrl = computed(() => {
    if (!props.newInvitationUrl) {
        return '#';
    }

    const message = `Assalamualaikum, aku mengundangmu untuk bersama mengelola rencana pernikahan kita di Bismillah Wedding Planner. Buka tautan ini untuk bergabung: ${props.newInvitationUrl}`;

    return `https://wa.me/?text=${encodeURIComponent(message)}`;
});

function createInvitation(): void {
    createForm.post(props.urls.store, {
        preserveScroll: true,
    });
}

async function copyLink(): Promise<void> {
    if (!props.newInvitationUrl) {
        return;
    }

    try {
        await navigator.clipboard.writeText(props.newInvitationUrl);
        copied.value = true;
        copyFailed.value = false;
    } catch {
        copied.value = false;
        copyFailed.value = true;
    }
}

function revokeInvitation(invitation: Invitation): void {
    if (!window.confirm(`Cabut tautan undangan yang berlaku sampai ${invitation.expires_at_label}?`)) {
        return;
    }

    revokingId.value = invitation.id;
    revokeForm.delete(`${props.urls.destroy}/${encodeURIComponent(invitation.id)}`, {
        preserveScroll: true,
        onFinish: () => {
            revokingId.value = null;
        },
    });
}

function openRemoveDialog(): void {
    void nextTick(() => removeDialog.value?.showModal());
}

function closeRemoveDialog(): void {
    if (!removeForm.processing) {
        removeDialog.value?.close();
    }
}

function removePartner(): void {
    removeForm.delete(props.urls.removeMember, {
        preserveScroll: true,
        onSuccess: () => removeDialog.value?.close(),
        onError: () => removeDialog.value?.close(),
    });
}
</script>

<template>
    <Head title="Ajak Pasangan — Bismillah Nikah" />

    <AppLayout
        :active-page="activePage"
        :wedding="wedding"
        :navigation="navigation"
    >
        <div class="partner-page">
            <header class="partner-header">
                <div>
                    <p class="eyebrow">KOLABORASI PASANGAN</p>
                    <h1 class="section-title">Ajak Pasangan</h1>
                    <p class="partner-intro">
                        Undang satu pasangan untuk bersama-sama mengelola timeline, anggaran, tamu, dan seluruh rencana
                        pernikahan. Kalian akan melihat data yang sama.
                    </p>
                </div>
                <span class="status-badge" :class="partner ? 'done' : 'todo'">
                    {{ partner ? 'Pasangan terhubung' : 'Belum ada pasangan' }}
                </span>
            </header>

            <div v-if="page.props.errors?.invitation" class="partner-alert" role="alert">
                {{ page.props.errors.invitation }}
            </div>
            <div v-if="page.props.errors?.partner" class="partner-alert" role="alert">
                {{ page.props.errors.partner }}
            </div>

            <section v-if="props.newInvitationUrl" class="card card-pad partner-share-card">
                <div class="section-head">
                    <h2 class="section-title">Tautan undangan siap dikirim</h2>
                    <span class="status-badge done">Baru dibuat</span>
                </div>
                <p class="partner-hint">
                    Salin atau kirim tautan ini sekarang. Demi keamanan, tautan asli hanya ditampilkan sekali dan tidak
                    dapat dilihat lagi setelah halaman ditutup.
                </p>
                <div class="partner-link-row">
                    <input
                        class="partner-link-input"
                        type="text"
                        :value="props.newInvitationUrl"
                        readonly
                        aria-label="Tautan undangan pasangan"
                        @focus="($event.target as HTMLInputElement).select()"
                    >
                    <button class="button button-primary" type="button" @click="copyLink">
                        {{ copied ? 'Tersalin' : 'Salin tautan' }}
                    </button>
                    <a
                        class="button button-quiet partner-wa-button"
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Kirim via WhatsApp
                    </a>
                </div>
                <p v-if="copyFailed" class="form-field-error" role="alert">
                    Gagal menyalin otomatis. Pilih tautan di atas lalu salin secara manual.
                </p>
            </section>

            <section v-if="partner" class="card card-pad partner-status-card">
                <div class="section-head">
                    <h2 class="section-title">Pasangan sudah terhubung</h2>
                    <button
                        v-if="props.isOwner"
                        class="button button-danger"
                        type="button"
                        @click="openRemoveDialog"
                    >
                        Keluarkan pasangan
                    </button>
                </div>
                <p class="partner-hint">
                    <strong>{{ partner.name }}</strong> sudah bergabung dan dapat mengakses seluruh data pernikahan
                    kalian.
                    <template v-if="partner.joined_at_label">Bergabung sejak {{ partner.joined_at_label }}.</template>
                </p>
            </section>

            <template v-if="props.isOwner">
                <section v-if="!partner" class="card card-pad partner-invite-card">
                    <h2 class="section-title">Buat tautan undangan</h2>
                    <p class="partner-hint">
                        Tautan berlaku selama 7 hari dan hanya dapat digunakan satu kali. Membuat tautan baru otomatis
                        mencabut tautan lama yang masih aktif.
                    </p>
                    <button
                        class="button button-primary"
                        type="button"
                        :disabled="!props.canCreateInvitation || createForm.processing"
                        @click="createInvitation"
                    >
                        {{ createForm.processing ? 'Membuat tautan...' : 'Buat tautan undangan' }}
                    </button>
                </section>

                <section class="card card-pad partner-list-card">
                    <div class="section-head">
                        <h2 class="section-title">Status undangan</h2>
                    </div>
                    <div v-if="props.invitations.length === 0" class="empty-state partner-empty">
                        <strong>Belum ada undangan aktif</strong>
                        <p>Buat tautan undangan untuk mengajak pasangan bergabung.</p>
                    </div>
                    <ul v-else class="partner-invitation-list">
                        <li v-for="invitation in props.invitations" :key="invitation.id" class="partner-invitation-item">
                            <div class="partner-invitation-copy">
                                <span class="status-badge" :class="invitation.is_active ? 'in_progress' : 'overdue'">
                                    {{ invitation.status_label }}
                                </span>
                                <strong>Berlaku sampai {{ invitation.expires_at_label }}</strong>
                                <small>Dibuat {{ invitation.created_at_label }}</small>
                            </div>
                            <button
                                v-if="invitation.is_active"
                                class="button button-danger button-small"
                                type="button"
                                :disabled="revokingId === invitation.id && revokeForm.processing"
                                @click="revokeInvitation(invitation)"
                            >
                                {{ revokingId === invitation.id && revokeForm.processing ? 'Mencabut...' : 'Cabut' }}
                            </button>
                        </li>
                    </ul>
                </section>
            </template>

            <section v-else class="card card-pad partner-status-card">
                <h2 class="section-title">Kamu terhubung sebagai pasangan</h2>
                <p class="partner-hint">
                    Akunmu sudah menjadi bagian dari rencana pernikahan ini. Hanya pemilik rencana yang dapat mengatur
                    undangan pasangan.
                </p>
                <a class="button button-quiet" :href="props.urls.dashboard">Kembali ke dashboard</a>
            </section>

            <dialog
                ref="removeDialog"
                class="app-dialog delete-confirm-dialog"
                aria-labelledby="remove-partner-title"
                aria-describedby="remove-partner-message"
                @cancel.prevent="closeRemoveDialog"
            >
                <div class="delete-confirm-body">
                    <span class="delete-confirm-icon" aria-hidden="true">!</span>
                    <p class="dialog-eyebrow">KELUARKAN PASANGAN</p>
                    <h2 id="remove-partner-title" class="dialog-title">Keluarkan pasangan ini?</h2>
                    <p id="remove-partner-message" class="delete-confirm-message">
                        <strong>{{ partner?.name }}</strong> akan langsung kehilangan akses ke rencana pernikahan ini.
                        Seluruh data pernikahan tetap tersimpan dan hanya dapat dikelola oleh pemilik. Kamu dapat
                        mengundang pasangan lagi dengan tautan baru.
                    </p>
                    <div class="dialog-actions delete-confirm-actions">
                        <button
                            class="button button-quiet"
                            type="button"
                            :disabled="removeForm.processing"
                            @click="closeRemoveDialog"
                        >
                            Batal
                        </button>
                        <button
                            class="button button-danger"
                            type="button"
                            :disabled="removeForm.processing"
                            @click="removePartner"
                        >
                            {{ removeForm.processing ? 'Mengeluarkan...' : 'Keluarkan pasangan' }}
                        </button>
                    </div>
                </div>
            </dialog>
        </div>
    </AppLayout>
</template>

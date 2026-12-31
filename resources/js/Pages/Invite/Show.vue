<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthLayout from '../../Layouts/AuthLayout.vue';

type SharedProps = {
    errors?: {
        invitation?: string;
    };
};

const props = defineProps<{
    token: string;
    status: string;
    status_label: string;
    couple: {
        bride_name: string;
        groom_name: string;
    };
    inviterName: string;
    expiresAtLabel: string;
    authenticated: boolean;
    contactVerified: boolean;
    isMember: boolean;
    canAccept: boolean;
    urls: {
        home: string;
        login: string;
        register: string;
        verify: string;
        accept: string;
        dashboard: string;
    };
}>();

const page = usePage<SharedProps>();
const acceptForm = useForm({});

const coupleNames = computed(() => `${props.couple.groom_name} & ${props.couple.bride_name}`);
const heading = computed(() => {
    if (props.status !== 'active') {
        return 'Undangan tidak berlaku';
    }

    return coupleNames.value;
});
const description = computed(() => {
    if (props.status !== 'active') {
        return `${props.status_label}. Minta pemilik rencana pernikahan membuat tautan undangan baru bila kamu masih ingin bergabung.`;
    }

    return `${props.inviterName} mengundangmu untuk bersama-sama mengelola rencana pernikahan ini.`;
});

function acceptInvitation(): void {
    acceptForm.post(props.urls.accept);
}
</script>

<template>
    <AuthLayout
        :title="`${props.status === 'active' ? 'Undangan Pasangan' : props.status_label} — Bismillah Nikah`"
        eyebrow="UNDANGAN KOLABORASI"
        :heading="heading"
        :description="description"
        :home-url="props.urls.home"
    >
        <div class="invite-panel">
            <template v-if="props.status === 'active'">
                <dl class="invite-details">
                    <div>
                        <dt>Mempelai</dt>
                        <dd>{{ coupleNames }}</dd>
                    </div>
                    <div>
                        <dt>Diundang oleh</dt>
                        <dd>{{ props.inviterName || 'Pemilik rencana' }}</dd>
                    </div>
                    <div>
                        <dt>Berlaku sampai</dt>
                        <dd>{{ props.expiresAtLabel }}</dd>
                    </div>
                </dl>

                <p v-if="page.props.errors?.invitation" class="invite-error" role="alert">
                    {{ page.props.errors.invitation }}
                </p>

                <div v-if="props.isMember" class="invite-note">
                    <strong>Kamu sudah terhubung dengan rencana ini.</strong>
                    <p>Lanjutkan mengelola rencana pernikahan kalian dari dashboard.</p>
                    <Link class="auth-button" :href="props.urls.dashboard">Buka dashboard</Link>
                </div>

                <template v-else-if="!props.authenticated">
                    <p class="invite-hint">
                        Masuk atau daftar terlebih dahulu untuk menerima undangan ini. Kamu akan otomatis kembali ke
                        halaman undangan setelah masuk.
                    </p>
                    <div class="invite-actions">
                        <Link class="auth-button" :href="props.urls.login">Masuk untuk menerima</Link>
                        <Link class="auth-button secondary" :href="props.urls.register">Daftar akun baru</Link>
                    </div>
                </template>

                <div v-else-if="!props.contactVerified" class="invite-note">
                    <strong>Verifikasi kontak diperlukan</strong>
                    <p>Verifikasi email atau nomor HP terlebih dahulu sebelum menerima undangan ini.</p>
                    <Link class="auth-button" :href="props.urls.verify">Verifikasi kontak</Link>
                </div>

                <form v-else-if="props.canAccept" class="auth-form" @submit.prevent="acceptInvitation">
                    <p class="invite-hint">
                        Dengan menerima undangan, kamu dapat melihat dan mengubah seluruh data rencana pernikahan ini
                        bersama pemilik rencana.
                    </p>
                    <button class="auth-button" type="submit" :disabled="acceptForm.processing">
                        {{ acceptForm.processing ? 'Menerima undangan...' : 'Terima Undangan' }}
                    </button>
                </form>

                <div v-else class="invite-note">
                    <strong>Undangan belum dapat diterima</strong>
                    <p>Minta pemilik rencana menghubungi dukungan bila kendala berlanjut.</p>
                </div>
            </template>

            <div v-else class="invite-note">
                <strong>{{ props.status_label }}</strong>
                <p>
                    <template v-if="props.status === 'expired'">
                        Tautan undangan hanya berlaku selama 7 hari sejak dibuat.
                    </template>
                    <template v-else-if="props.status === 'revoked'">
                        Pemilik rencana sudah mencabut tautan undangan ini.
                    </template>
                    <template v-else-if="props.status === 'accepted'">
                        Tautan undangan ini sudah pernah digunakan.
                    </template>
                    <template v-else>
                        Tautan undangan ini tidak dapat digunakan lagi.
                    </template>
                </p>
                <Link v-if="props.authenticated" class="auth-button" :href="props.urls.dashboard">Buka dashboard</Link>
                <Link v-else class="auth-button secondary" :href="props.urls.home">Kembali ke beranda</Link>
            </div>
        </div>
    </AuthLayout>
</template>
